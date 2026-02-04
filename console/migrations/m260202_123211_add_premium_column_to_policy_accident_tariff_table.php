<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%policy_accident_tariff}}`.
 */
class m260202_123211_add_premium_column_to_policy_accident_tariff_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%policy_accident_tariff}}', 'premium', $this->double());
        $this->addColumn('{{%company}}', 'status_acc', $this->integer()->defaultValue(0));
        
        $this->update('{{%company}}', ['status_acc' => 1], ['in', 'id', [1, 4]]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%company}}', 'status_acc');
        $this->dropColumn('{{%policy_accident_tariff}}', 'premium');
    }
}
