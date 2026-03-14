<?php

namespace console\controllers;

use backend\modules\policy\models\PolicyOrder;
use common\library\payment\models\PaymentTransaction;
use common\models\User;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Console;

/**
 * Backfills the agent_balance_ledger table from historical policy_order data.
 *
 * The agent_balance_ledger table has the same structure as agent_balance_transaction
 * but is rebuilt cleanly from scratch. Run this AFTER the migration that creates
 * the agent_balance_ledger table.
 *
 * Usage examples:
 *   ./yii ledger-backfill/run --dryRun=1
 *   ./yii ledger-backfill/run --dryRun=1 --userId=42
 *   ./yii ledger-backfill/run --userId=42
 *   ./yii ledger-backfill/run --startDate=2024-12-01
 *   ./yii ledger-backfill/run --interactive=0
 */
class LedgerBackfillController extends Controller
{
    /** @var bool Dry-run: print what WOULD happen, write nothing to DB */
    public $dryRun = false;

    /** @var int|null Process only this agent user ID (0 = all agents) */
    public $userId = 0;

    /** @var string Start date for scanning orders (inclusive) */
    public $startDate = "2025-12-01 00:00:00";

    /** @var bool Whether to prompt for confirmation before writing */
    public $interactive = true;

    /**
     * Months to skip settlement for (YYYY-MM format).
     * Add months where agents have NOT yet been cashed out.
     * Example: --excludeMonths=2026-02 or --excludeMonths=2026-01,2026-02
     */
    public $excludeMonths = '2026-02';

    /** Table name — must match your migration */
    const LEDGER_TABLE = "agent_balance_ledger";

    public function options($actionID)
    {
        return ["dryRun", "userId", "startDate", "interactive", "excludeMonths"];
    }

    public function optionAliases()
    {
        return [
            "d" => "dryRun",
            "u" => "userId",
            "s" => "startDate",
            "n" => "interactive",
        ];
    }

    // ─────────────────────────────────────────────────────────────────────
    //  MAIN ACTION
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Backfill agent_balance_ledger from paid policy_orders.
     *
     * For every paid order (ordered by updated_at ASC so the chain is correct):
     *   - Normal payment  → INSERT credit row (agent's commission)
     *   - Balance payment → INSERT debit row (full premium) then credit row (agent's commission)
     *
     * The running balance per agent is tracked in-memory and written to
     * balance_before / balance_after on each row.
     */
    public function actionRun()
    {
        $startTs = strtotime($this->startDate);
        if (!$startTs) {
            $this->stderr(
                "Invalid --startDate: {$this->startDate}\n",
                Console::FG_RED,
            );
            return ExitCode::USAGE;
        }

        // ── Print config ──────────────────────────────────────────────────
        $this->stdout(
            "\n=== Agent Balance Ledger Backfill ===\n",
            Console::BOLD,
        );
        $this->stdout("Start date : " . date("Y-m-d", $startTs) . "\n");
        $this->stdout(
            "Dry run    : " .
            ($this->dryRun
                ? "YES (nothing will be written)"
                : "NO — will write to DB") .
            "\n",
            $this->dryRun ? Console::FG_YELLOW : Console::FG_RED,
        );
        $this->stdout(
            "Agent ID   : " .
            ($this->userId ? $this->userId : "ALL agents") .
            "\n",
        );
        $this->stdout("Table      : " . self::LEDGER_TABLE . "\n");
        $this->stdout("=====================================\n\n");

        // ── Safety check: ledger table must exist ─────────────────────────
        if (!$this->dryRun && !$this->tableExists(self::LEDGER_TABLE)) {
            $this->stderr(
                "ERROR: Table '" .
                self::LEDGER_TABLE .
                "' does not exist. Run the migration first.\n",
                Console::FG_RED,
            );
            return ExitCode::UNSPECIFIED_ERROR;
        }

        // ── Confirm before writing ────────────────────────────────────────
        if (!$this->dryRun && $this->interactive) {
            if (
                !$this->confirm(
                    "This will INSERT rows into '" .
                    self::LEDGER_TABLE .
                    "'. Continue?",
                )
            ) {
                $this->stdout("Aborted.\n", Console::FG_YELLOW);
                return ExitCode::OK;
            }
        }

        // ── Build query ───────────────────────────────────────────────────
        $query = PolicyOrder::find()
            ->where([
                "payment_status" => PaymentTransaction::STATUS_PAYMENT_PAID,
            ])
            ->andWhere([">=", "created_at", $startTs])
            ->andWhere(["not", ["user_id" => null]])
            ->andWhere([">", "user_id", 0])
            ->andWhere([">", "agent_percent", 0]) // must have a commission configured
            ->orderBy([
                "user_id" => SORT_ASC,
                "created_at" => SORT_ASC,
                "id" => SORT_ASC,
            ]);

        if ($this->userId > 0) {
            $query->andWhere(["user_id" => (int) $this->userId]);
        }

        $totalOrders = (int) $query->count();
        if ($totalOrders === 0) {
            $this->stdout(
                "No eligible paid orders found.\n",
                Console::FG_GREEN,
            );
            return ExitCode::OK;
        }

        $this->stdout(
            "Executed SQL query {$query->createCommand()->getRawSql()}\n\n",
            CONSOLE::FG_CYAN
        );

        $this->stdout(
            "Found {$totalOrders} eligible paid orders.\n\n",
            Console::FG_CYAN,
        );

        // ── State tracking ────────────────────────────────────────────────
        $balances = []; // [userId => currentBalance]
        $lastMonthPerUser = []; // [userId => 'YYYY-MM'] — last seen month per agent
        $rowsInserted = 0;
        $settlementsInserted = 0;
        $ordersOk = 0;
        $ordersSkipped = 0;
        $errors = [];
        $currentUserId = null;
        $currentMonth = date('Y-m'); // e.g. '2026-03'

        // ── Process orders ────────────────────────────────────────────────
        foreach ($query->each(200) as $order) {
            /** @var PolicyOrder $order */

            $userId = $order->user_id;
            $orderMonth = date('Y-m', $order->created_at);

            // Print agent separator when user changes
            if ($userId !== $currentUserId) {
                $currentUserId = $userId;
                $agent = User::findOne($currentUserId);
                $agentName = $agent
                    ? ($agent->getFullName() ?: $agent->username)
                    : "User #{$currentUserId}";
                $this->stdout(
                    "─── Agent: {$agentName} (ID: {$currentUserId}) ───\n",
                    Console::FG_PURPLE,
                );
            }

            // ── Month-end settlement when month changes for this user ──────
            if (
                isset($lastMonthPerUser[$userId]) &&
                $lastMonthPerUser[$userId] !== $orderMonth
            ) {
                $settled = $this->settlePastMonth(
                    $userId,
                    $lastMonthPerUser[$userId],
                    $balances,
                    $currentMonth,
                );
                $settlementsInserted += $settled;
                $rowsInserted += $settled;
            }
            $lastMonthPerUser[$userId] = $orderMonth;

            try {
                $inserted = $this->processOrder($order, $balances);
                $rowsInserted += $inserted;
                $ordersOk++;
            } catch (\Exception $e) {
                $msg = "Order #{$order->id}: " . $e->getMessage();
                $this->stdout("  ERROR: {$msg}\n", Console::FG_RED);
                $errors[] = $msg;
                $ordersSkipped++;
            }
        }

        // ── After loop: settle any remaining past-month balances ──────────
        // (agents whose last batch of orders ended in a completed past month)
        $this->stdout("\n── Post-loop settlements ──\n", Console::FG_YELLOW);
        foreach ($lastMonthPerUser as $uid => $lastMonth) {
            $settled = $this->settlePastMonth(
                $uid,
                $lastMonth,
                $balances,
                $currentMonth,
            );
            $settlementsInserted += $settled;
            $rowsInserted += $settled;
        }

        // ── Summary ───────────────────────────────────────────────────────
        $this->stdout("\n=== Done ===\n", Console::BOLD);
        $this->stdout("Orders processed     : {$ordersOk}\n");
        $this->stdout("Orders skipped       : {$ordersSkipped}\n");
        $this->stdout("Settlement rows      : {$settlementsInserted}\n", Console::FG_YELLOW);
        $this->stdout(
            "Ledger rows total " .
            ($this->dryRun ? "(preview)" : "(inserted)") .
            ": {$rowsInserted}\n",
            Console::FG_GREEN,
        );

        if (!empty($errors)) {
            $this->stdout(
                "Errors (" . count($errors) . "):\n",
                Console::FG_RED,
            );
            foreach ($errors as $err) {
                $this->stdout("  - {$err}\n", Console::FG_RED);
            }
        }

        if ($this->dryRun) {
            $this->stdout(
                "\n[DRY RUN] No changes were written to the database.\n",
                Console::FG_YELLOW,
            );
        }

        return ExitCode::OK;
    }

    // ─────────────────────────────────────────────────────────────────────
    //  PER-ORDER LOGIC
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Process a single order: computes what rows should go into the ledger
     * and either inserts them or just prints them (dry-run).
     *
     * Returns the number of rows inserted (or would-be inserted).
     */
    private function processOrder(PolicyOrder $order, array &$balances): int
    {
        $userId = $order->user_id;

        if (!isset($balances[$userId])) {
            $balances[$userId] = 0.0;
        }

        $commission = round(
            ($order->total_amount * $order->agent_percent) / 100,
            2,
        );
        $now = $order->updated_at; // timestamp when payment was confirmed

        $rowsCount = 0;

        // ── Balance payment: debit first, then credit ─────────────────────
        if ($order->paid_with_balance) {
            $debitAmount = -abs($order->total_amount); // always negative

            // Debit row
            $balanceBefore = $balances[$userId];
            $balanceAfter = round($balanceBefore + $debitAmount, 2);
            $this->printRow(
                $order->id,
                $userId,
                "spending",
                $debitAmount,
                $balanceBefore,
                $balanceAfter,
                "Balance payment for order #{$order->id}",
            );
            $this->insertRow(
                $userId,
                $order->id,
                "spending",
                $debitAmount,
                $balanceBefore,
                $balanceAfter,
                "Balance payment for order #{$order->id}",
                $now,
            );
            $balances[$userId] = $balanceAfter;
            $rowsCount++;

            // Credit row (commission earned despite paying via balance)
            $balanceBefore = $balances[$userId];
            $balanceAfter = round($balanceBefore + $commission, 2);
            $this->printRow(
                $order->id,
                $userId,
                "earning",
                $commission,
                $balanceBefore,
                $balanceAfter,
                "Commission (balance order) #{$order->id} ({$order->agent_percent}% of {$order->total_amount})",
            );
            $this->insertRow(
                $userId,
                $order->id,
                "earning",
                $commission,
                $balanceBefore,
                $balanceAfter,
                "Commission (balance order) #{$order->id} ({$order->agent_percent}% of {$order->total_amount})",
                $now,
            );
            $balances[$userId] = $balanceAfter;
            $rowsCount++;
        } else {
            // ── Normal payment: credit only ───────────────────────────────
            $balanceBefore = $balances[$userId];
            $balanceAfter = round($balanceBefore + $commission, 2);
            $this->printRow(
                $order->id,
                $userId,
                "earning",
                $commission,
                $balanceBefore,
                $balanceAfter,
                "Commission from order #{$order->id} ({$order->agent_percent}% of {$order->total_amount})",
            );
            $this->insertRow(
                $userId,
                $order->id,
                "earning",
                $commission,
                $balanceBefore,
                $balanceAfter,
                "Commission from order #{$order->id} ({$order->agent_percent}% of {$order->total_amount})",
                $now,
            );
            $balances[$userId] = $balanceAfter;
            $rowsCount++;
        }

        return $rowsCount;
    }

    // ─────────────────────────────────────────────────────────────────────
    //  SYNC MISSING ACTION
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Finds paid orders with agent_percent > 0 that are missing from agent_balance_ledger.
     * Optionally inserts them if --dryRun=0.
     * 
     * Usage:
     *   ./yii ledger-backfill/sync-missing --dryRun=1
     *   ./yii ledger-backfill/sync-missing --dryRun=1 --userId=42
     *   ./yii ledger-backfill/sync-missing --dryRun=0
     */
    public function actionSyncMissing()
    {
        $this->stdout("\n=== Missing Ledger Orders Sync ===\n", Console::BOLD);
        $this->stdout(
            "Dry run    : " . ($this->dryRun ? "YES (scan only)" : "NO (will insert)") . "\n",
            $this->dryRun ? Console::FG_YELLOW : Console::FG_RED
        );
        $this->stdout("Agent ID   : " . ($this->userId ? $this->userId : "ALL agents") . "\n");
        $this->stdout("Table      : " . self::LEDGER_TABLE . "\n");
        $this->stdout("==================================\n\n");

        if (!$this->dryRun && !$this->tableExists(self::LEDGER_TABLE)) {
            $this->stderr("ERROR: Table '" . self::LEDGER_TABLE . "' does not exist.\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $startTs = strtotime($this->startDate);
        if (!$startTs) {
            $this->stderr(
                "Invalid --startDate: {$this->startDate}\n",
                Console::FG_RED,
            );
            return ExitCode::USAGE;
        }

        // Subquery: all order IDs currently in the ledger
        $ledgerOrderIds = (new \yii\db\Query())
            ->select('order_id')
            ->from(self::LEDGER_TABLE)
            ->where(['not', ['order_id' => null]]);

        // Main query: pad orders missing from ledger
        $query = PolicyOrder::find()
            ->where(['payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID])
            ->andWhere(['not', ['user_id' => null]])
            ->andWhere(['>', 'user_id', 0])
            ->andWhere(['>', 'agent_percent', 0])
            ->andWhere([">=", "created_at", $startTs])
            ->andWhere(['not in', 'id', $ledgerOrderIds])
            ->orderBy(['user_id' => SORT_ASC, 'updated_at' => SORT_ASC, 'id' => SORT_ASC]);

        if ($this->userId > 0) {
            $query->andWhere(["user_id" => (int) $this->userId]);
        }

        $totalMissing = (int) $query->count();
        if ($totalMissing === 0) {
            $this->stdout("No missing orders found. Ledger is fully in sync.\n", Console::FG_GREEN);
            return ExitCode::OK;
        }

        $this->stdout("Found {$totalMissing} missing orders.\n\n", Console::FG_CYAN);

        if (!$this->dryRun && $this->interactive) {
            if (!$this->confirm("Are you sure you want to INSERT these missing orders into the ledger?")) {
                $this->stdout("Aborted.\n", Console::FG_YELLOW);
                return ExitCode::OK;
            }
        }

        $balances = []; // We need current balances for insertion
        $rowsInserted = 0;
        $ordersOk = 0;
        $ordersSkipped = 0;

        foreach ($query->batch(100) as $orders) {
            foreach ($orders as $order) {
                /** @var PolicyOrder $order */
                $userId = $order->user_id;

                // Pre-fetch the user's *actual* current balance from the ledger to append correctly
                if (!isset($balances[$userId])) {
                    if ($this->dryRun) {
                        $balances[$userId] = 0.0; // dummy for display
                    } else {
                        $lastTrx = (new \yii\db\Query())
                            ->select(['balance_after'])
                            ->from(self::LEDGER_TABLE)
                            ->where(['user_id' => $userId])
                            ->orderBy(['id' => SORT_DESC])
                            ->one();
                        $balances[$userId] = $lastTrx ? (float) $lastTrx['balance_after'] : 0.0;
                    }
                }

                $this->stdout("Missing Order #{$order->id} (User: {$userId}, Amount: {$order->total_amount}, Paid: " .
                    ($order->paid_with_balance ? 'Balance' : 'Normal') . ")\n", Console::FG_YELLOW);
                $this->stdout("  Reason: Order was paid but no ledger row was created (likely race condition or happened before backfill).\n", Console::FG_GREY);

                try {
                    $inserted = $this->processOrder($order, $balances);
                    $rowsInserted += $inserted;
                    $ordersOk++;
                } catch (\Exception $e) {
                    $this->stdout("  ERROR: " . $e->getMessage() . "\n", Console::FG_RED);
                    $ordersSkipped++;
                }
            }
        }

        $this->stdout("\n=== Missing Orders Sync Done ===\n", Console::BOLD);
        $this->stdout("Missing processed: {$ordersOk}\n");
        $this->stdout("Missing skipped  : {$ordersSkipped}\n");
        $this->stdout("Ledger rows " . ($this->dryRun ? "previewed" : "inserted") . ": {$rowsInserted}\n", Console::FG_GREEN);

        if ($this->dryRun) {
            $this->stdout("\n[DRY RUN] No changes were written.\n", Console::FG_YELLOW);
        }

        return ExitCode::OK;
    }

    // ─────────────────────────────────────────────────────────────────────
    //  HELPERS
    // ─────────────────────────────────────────────────────────────────────

    private function printRow(
        int $orderId,
        int $userId,
        string $type,
        float $amount,
        float $before,
        float $after,
        string $description
    ): void {
        $amountStr =
            ($amount >= 0 ? "+" : "") . number_format($amount, 2, ".", " ");
        $color = $amount >= 0 ? Console::FG_GREEN : Console::FG_RED;
        $typeLabel = str_pad(strtoupper($type), 10);
        $this->stdout(
            "  Order #{$orderId} | {$typeLabel} | {$amountStr}",
            $color,
        );
        $this->stdout(" | before=" . number_format($before, 2, ".", " "));
        $this->stdout(" → after=" . number_format($after, 2, ".", " ") . "\n");
        $this->stdout("             → {$description}\n", Console::FG_GREY);
    }

    private function insertRow(
        int $userId,
        ?int $orderId,
        string $type,
        float $amount,
        float $before,
        float $after,
        string $description,
        int $createdAt
    ): void {
        if ($this->dryRun) {
            return;
        }

        Yii::$app->db
            ->createCommand()
            ->insert(self::LEDGER_TABLE, [
                "user_id" => $userId,
                "order_id" => $orderId,
                "transaction_type" => $type,
                "amount" => $amount,
                "balance_before" => $before,
                "balance_after" => $after,
                "description" => $description,
                "created_by" => null, // system-generated backfill
                "created_at" => $createdAt,
                "updated_at" => $createdAt,
            ])
            ->execute();
    }

    /**
     * Insert a month-end settlement (debit adjustment) for a user if:
     *   1. The month is strictly in the past (< current calendar month)
     *   2. The agent's running balance is non-zero
     *
     * Sets balance to 0 after the settlement row.
     * Returns the number of rows inserted (0 or 1).
     */
    private function settlePastMonth(
        int $userId,
        string $month,       // 'YYYY-MM'
        array &$balances,
        string $currentMonth // 'YYYY-MM'
    ): int {
        // Only settle completed past months
        if ($month >= $currentMonth) {
            return 0;
        }

        // Skip months that have not been cashed out yet
        $excluded = array_filter(array_map('trim', explode(',', $this->excludeMonths)));
        if (in_array($month, $excluded)) {
            $balance = $balances[$userId] ?? 0.0;
            $this->stdout(
                "  [SKIPPED settlement] {$month} | User #{$userId} | balance " .
                number_format($balance, 2, '.', ' ') . " carried over (excluded month)\n",
                Console::FG_CYAN,
            );
            return 0;
        }

        $balance = $balances[$userId] ?? 0.0;

        // Nothing to settle
        if ($balance == 0.0) {
            return 0;
        }

        // Timestamp = last second of that month
        $endOfMonthTs = strtotime("last day of {$month} 23:59:59");

        $amount = -abs($balance); // always a debit
        $before = $balance;
        $after = 0.0;
        $desc = "Month-end settlement for {$month} (auto-backfill)";

        $this->stdout(
            "  [SETTLEMENT] {$month} | User #{$userId} | " .
            number_format($before, 2, '.', ' ') . " → 0.00\n",
            Console::FG_YELLOW,
        );

        $this->printRow(0, $userId, "adjustment", $amount, $before, $after, $desc);
        $this->insertRow($userId, null, "adjustment", $amount, $before, $after, $desc, $endOfMonthTs);

        $balances[$userId] = 0.0;
        return 1;
    }

    private function tableExists(string $table): bool
    {
        try {
            Yii::$app->db
                ->createCommand("SELECT 1 FROM {$table} LIMIT 1")
                ->execute();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}
