<?php

use yii\db\Migration;

/**
 * Handles the creation of coin reward system for agents.
 * Creates agent_coin_transaction table, adds coin_amount to user_product, 
 * and adds coins_awarded flag to policy_order.
 */
class m251230_043941_create_coin_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // 1. Create agent_coin_transaction table (similar to agent_balance_transaction)
        $this->createTable('{{%agent_coin_transaction}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull()->comment('Agent user ID'),
            'order_id' => $this->integer()->null()->comment('Related policy_order id'),
            'transaction_type' => $this->string(20)->notNull()->comment('earning, spending, adjustment'),
            'amount' => $this->integer()->notNull()->comment('Coins earned/spent (positive for earning, negative for spending)'),
            'balance_before' => $this->integer()->notNull()->comment('Coin balance before transaction'),
            'balance_after' => $this->integer()->notNull()->comment('Coin balance after transaction'),
            'description' => $this->string(500)->null(),
            'created_by' => $this->integer()->null()->comment('Admin/curator who created adjustment'),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);

        // Add indexes for better query performance
        $this->createIndex(
            'idx-agent_coin_transaction-user_id',
            '{{%agent_coin_transaction}}',
            'user_id'
        );

        $this->createIndex(
            'idx-agent_coin_transaction-order_id',
            '{{%agent_coin_transaction}}',
            'order_id'
        );

        $this->createIndex(
            'idx-agent_coin_transaction-created_at',
            '{{%agent_coin_transaction}}',
            'created_at'
        );

        $this->createIndex(
            'idx-agent_coin_transaction-transaction_type',
            '{{%agent_coin_transaction}}',
            'transaction_type'
        );

        // Add foreign keys
        $this->addForeignKey(
            'fk-agent_coin_transaction-user_id',
            '{{%agent_coin_transaction}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-agent_coin_transaction-order_id',
            '{{%agent_coin_transaction}}',
            'order_id',
            '{{%policy_order}}',
            'id',
            'SET NULL',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-agent_coin_transaction-created_by',
            '{{%agent_coin_transaction}}',
            'created_by',
            '{{%user}}',
            'id',
            'SET NULL',
            'CASCADE'
        );

        // 2. Add coin_amount column to user_product table
        $this->addColumn(
            '{{%user_product}}',
            'coin_amount',
            $this->integer()->defaultValue(0)->comment('Coins awarded for this product sale')->after('agent_percent')
        );

        $this->createIndex(
            'idx-user_product-coin_amount',
            '{{%user_product}}',
            'coin_amount'
        );

        // 3. Add coins_awarded flag to policy_order table
        $this->addColumn(
            '{{%policy_order}}',
            'coins_awarded',
            $this->boolean()->notNull()->defaultValue(false)->comment('Whether coins have been awarded for this order')->after('paid_with_balance')
        );

        $this->createIndex(
            'idx-policy_order-coins_awarded',
            '{{%policy_order}}',
            'coins_awarded'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Drop in reverse order

        // 1. Remove coins_awarded from policy_order
        $this->dropIndex('idx-policy_order-coins_awarded', '{{%policy_order}}');
        $this->dropColumn('{{%policy_order}}', 'coins_awarded');

        // 2. Remove coin_amount from user_product
        $this->dropIndex('idx-user_product-coin_amount', '{{%user_product}}');
        $this->dropColumn('{{%user_product}}', 'coin_amount');

        // 3. Drop agent_coin_transaction table
        $this->dropForeignKey('fk-agent_coin_transaction-created_by', '{{%agent_coin_transaction}}');
        $this->dropForeignKey('fk-agent_coin_transaction-order_id', '{{%agent_coin_transaction}}');
        $this->dropForeignKey('fk-agent_coin_transaction-user_id', '{{%agent_coin_transaction}}');
        $this->dropIndex('idx-agent_coin_transaction-transaction_type', '{{%agent_coin_transaction}}');
        $this->dropIndex('idx-agent_coin_transaction-created_at', '{{%agent_coin_transaction}}');
        $this->dropIndex('idx-agent_coin_transaction-order_id', '{{%agent_coin_transaction}}');
        $this->dropIndex('idx-agent_coin_transaction-user_id', '{{%agent_coin_transaction}}');
        $this->dropTable('{{%agent_coin_transaction}}');

        return true;
    }
}
