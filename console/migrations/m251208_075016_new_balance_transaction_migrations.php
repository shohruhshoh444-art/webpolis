<?php

use yii\db\Migration;

class m251208_075016_new_balance_transaction_migrations extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // 1. Create agent_balance_transaction table
        $this->createTable('{{%agent_balance_transaction}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull()->comment('Agent user ID'),
            'order_id' => $this->integer()->null()->comment('Related policy_order id'),
            'transaction_type' => $this->string(20)->notNull(),
            'amount' => $this->decimal(12, 2)->notNull()->comment('Positive for earning, negative for spending'),
            'balance_before' => $this->decimal(12, 2)->notNull()->comment('Balance before transaction'),
            'balance_after' => $this->decimal(12, 2)->notNull()->comment('Balance after transaction'),
            'description' => $this->string(500)->null(),
            'created_by' => $this->integer()->null()->comment('Admin/curator who created adjustment'),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);

        // Add indexes for better query performance
        $this->createIndex(
            'idx-agent_balance_transaction-user_id',
            '{{%agent_balance_transaction}}',
            'user_id'
        );

        $this->createIndex(
            'idx-agent_balance_transaction-order_id',
            '{{%agent_balance_transaction}}',
            'order_id'
        );

        $this->createIndex(
            'idx-agent_balance_transaction-created_at',
            '{{%agent_balance_transaction}}',
            'created_at'
        );

        $this->createIndex(
            'idx-agent_balance_transaction-transaction_type',
            '{{%agent_balance_transaction}}',
            'transaction_type'
        );

        // Add foreign keys
        $this->addForeignKey(
            'fk-agent_balance_transaction-user_id',
            '{{%agent_balance_transaction}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-agent_balance_transaction-order_id',
            '{{%agent_balance_transaction}}',
            'order_id',
            '{{%policy_order}}',
            'id',
            'SET NULL',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-agent_balance_transaction-created_by',
            '{{%agent_balance_transaction}}',
            'created_by',
            '{{%user}}',
            'id',
            'SET NULL',
            'CASCADE'
        );

        // 2. Create company_product_payment table
        $this->createTable('{{%company_product_payment}}', [
            'id' => $this->primaryKey(),
            'company_id' => $this->integer()->notNull(),
            'product_id' => $this->integer()->null()->comment('NULL means all products for this company'),
            'user_id' => $this->integer()->null(),
            'supports_balance_payment' => $this->boolean()->notNull()->defaultValue(false),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex(
            '{{%idx-company_product_payment-user_id}}',
            '{{%company_product_payment}}',
            'user_id'
        );

        // add foreign key for table `{{%user}}`
        $this->addForeignKey(
            '{{%fk-company_product_payment-user_id}}',
            '{{%company_product_payment}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE'
        );


        // Add unique constraint for company+product combination
        $this->createIndex(
            'uk-company_product_payment-company_product',
            '{{%company_product_payment}}',
            ['company_id', 'product_id'],
            true // unique
        );

        $this->createIndex(
            'idx-company_product_payment-supports_balance',
            '{{%company_product_payment}}',
            'supports_balance_payment'
        );

        // Add foreign keys
        $this->addForeignKey(
            'fk-company_product_payment-company_id',
            '{{%company_product_payment}}',
            'company_id',
            '{{%company}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-company_product_payment-product_id',
            '{{%company_product_payment}}',
            'product_id',
            '{{%insurance_product}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        // 3. Add paid_with_balance column to policy_order table
        $this->addColumn(
            '{{%policy_order}}',
            'paid_with_balance',
            $this->boolean()->notNull()->defaultValue(false)->comment('Whether this order was paid using agent balance')->after('payment_status')
        );

        $this->createIndex(
            'idx-policy_order-paid_with_balance',
            '{{%policy_order}}',
            'paid_with_balance'
        );

        // 4. Modify company_payment.type to support 'balance' type
        // Note: In MySQL, modifying ENUM requires recreating the column
        // This is safe as we're just adding a new value
        $this->alterColumn('{{%company_payment}}', 'type', $this->string(255)->null());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Drop in reverse order

        // 1. Revert company_payment.type changes (if needed)
        // No action needed as we just changed to VARCHAR

        // 2. Drop policy_order.paid_with_balance column
        $this->dropIndex('idx-policy_order-paid_with_balance', '{{%policy_order}}');
        $this->dropColumn('{{%policy_order}}', 'paid_with_balance');

        // 3. Drop company_product_payment table
        $this->dropForeignKey('fk-company_product_payment-product_id', '{{%company_product_payment}}');
        $this->dropForeignKey('fk-company_product_payment-company_id', '{{%company_product_payment}}');
        $this->dropIndex('idx-company_product_payment-supports_balance', '{{%company_product_payment}}');
        $this->dropIndex('uk-company_product_payment-company_product', '{{%company_product_payment}}');
        $this->dropTable('{{%company_product_payment}}');

        // 4. Drop agent_balance_transaction table
        $this->dropForeignKey('fk-agent_balance_transaction-created_by', '{{%agent_balance_transaction}}');
        $this->dropForeignKey('fk-agent_balance_transaction-order_id', '{{%agent_balance_transaction}}');
        $this->dropForeignKey('fk-agent_balance_transaction-user_id', '{{%agent_balance_transaction}}');
        $this->dropIndex('idx-agent_balance_transaction-transaction_type', '{{%agent_balance_transaction}}');
        $this->dropIndex('idx-agent_balance_transaction-created_at', '{{%agent_balance_transaction}}');
        $this->dropIndex('idx-agent_balance_transaction-order_id', '{{%agent_balance_transaction}}');
        $this->dropIndex('idx-agent_balance_transaction-user_id', '{{%agent_balance_transaction}}');
        $this->dropTable('{{%agent_balance_transaction}}');

        return true;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m251208_075016_new_balance_transaction_migrations cannot be reverted.\n";

        return false;
    }
    */
}
