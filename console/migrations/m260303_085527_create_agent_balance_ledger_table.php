<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%agent_balance_ledger}}`.
 */
class m260303_085527_create_agent_balance_ledger_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable("{{%agent_balance_ledger}}", [
            "id" => $this->primaryKey(),
            "user_id" => $this->integer()->notNull(),
            "order_id" => $this->integer()->null(),
            "transaction_type" => $this->string()->notNull(),
            "amount" => $this->decimal(15, 2)->notNull(),
            "balance_before" => $this->decimal(15, 2)->notNull(),
            "balance_after" => $this->decimal(15, 2)->notNull(),
            "description" => $this->string(500)->null(),
            "created_by" => $this->integer()->null(),
            "created_at" => $this->integer()->notNull(),
            "updated_at" => $this->integer()->notNull(),
        ]);
        $this->createIndex(
            "idx-ledger-user_id",
            "{{%agent_balance_ledger}}",
            "user_id",
        );
        $this->createIndex(
            "idx-ledger-order_id",
            "{{%agent_balance_ledger}}",
            "order_id",
        );
        $this->createIndex(
            "idx-ledger-created_at",
            "{{%agent_balance_ledger}}",
            "created_at",
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable("{{%agent_balance_ledger}}");
    }
}
