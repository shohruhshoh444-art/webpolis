<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%user}}`.
 */
class m260130_044121_add_balance_payment_available_column_to_user_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%user}}', 'balance_payment_available', $this->boolean()->defaultValue(false));

        // Migrate existing allowed phones
        $allowedPhones = [
            '998940481840',
            '998901804949',
            '998992261020'
        ];

        foreach ($allowedPhones as $phone) {
            $this->update('{{%user}}', ['balance_payment_available' => 1], ['phone' => $phone]);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%user}}', 'balance_payment_available');
    }
}
