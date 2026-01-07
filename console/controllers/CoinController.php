<?php

namespace console\controllers;

use backend\modules\policy\models\PolicyOrder;
use common\library\payment\models\PaymentTransaction;
use yii\console\Controller;
use yii\helpers\Console;

class CoinController extends Controller
{
    /**
     * @var bool Whether to run in dry-run mode (no changes to DB)
     */
    public $dryRun = false;

    /**
     * @var int Limit the number of orders to process
     */
    public $limit = 0;

    public function options($actionID)
    {
        return ['dryRun', 'limit'];
    }

    public function optionAliases()
    {
        return [
            'd' => 'dryRun',
            'l' => 'limit',
        ];
    }

    /**
     * Retroactively award coins to orders created since a specific date
     * Usage: ./yii coin/retroactive-award 2026-01-01
     * 
     * @param string $startDate Start date in YYYY-MM-DD format (default: 2026-01-01)
     */
    public function actionRetroactiveAward($startDate = '2026-01-01')
    {
        $startTime = strtotime($startDate);
        if (!$startTime) {
            $this->stderr("Invalid start date: $startDate\n", Console::FG_RED);
            return;
        }

        $this->stdout("Starting retroactive coin award process...\n", Console::FG_YELLOW);
        $this->stdout("Start Date: " . date('Y-m-d H:i:s', $startTime) . "\n");
        $this->stdout("Dry Run: " . ($this->dryRun ? 'YES' : 'NO') . "\n");
        if ($this->limit > 0) {
            $this->stdout("Limit: " . $this->limit . "\n");
        }
        $this->stdout("----------------------------------------\n");

        $query = PolicyOrder::find()
            ->where(['>=', 'created_at', $startTime])
            ->andWhere(['payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID])
            ->andWhere(['or', ['coins_awarded' => 0], ['coins_awarded' => null]])
            ->andWhere(['not', ['user_id' => null]]);

        $count = $query->count();
        $this->stdout("Found $count eligible orders.\n", Console::FG_CYAN);

        if ($count == 0) {
            $this->stdout("No orders to process.\n", Console::FG_GREEN);
            return;
        }

        if (!$this->dryRun && !$this->confirm("Are you sure you want to process these $count orders?")) {
            return;
        }

        if ($this->limit > 0) {
            $query->limit($this->limit);
        }

        $processed = 0;
        $awarded = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($query->each(100) as $order) {
            /** @var PolicyOrder $order */
            $processed++;
            $this->stdout("Processing Order #{$order->id} (User: {$order->user_id})... ");

            if ($this->dryRun) {
                // In dry run, we just simulate the check
                // We can't easily simulate the exact return value of checkAndAwardCoins without modifying it to accept a dry-run flag
                // So we'll just check if it WOULD have been processed based on the query conditions
                $this->stdout("WOULD PROCESS\n", Console::FG_YELLOW);
                $awarded++; // Assume it would be awarded for the summary
            } else {
                try {
                    if ($order->checkAndAwardCoins()) {
                        $this->stdout("AWARDED\n", Console::FG_GREEN);
                        $awarded++;
                    } else {
                        $this->stdout("SKIPPED (No config/Zero amount)\n", Console::FG_GREY);
                        $skipped++;
                    }
                } catch (\Exception $e) {
                    $this->stdout("ERROR: " . $e->getMessage() . "\n", Console::FG_RED);
                    $errors++;
                }
            }
        }

        $this->stdout("----------------------------------------\n");
        $this->stdout("Process Complete.\n", Console::FG_GREEN);
        $this->stdout("Total Processed: $processed\n");
        $this->stdout("Awarded: $awarded\n");
        $this->stdout("Skipped: $skipped\n");
        $this->stdout("Errors: $errors\n");
    }
}
