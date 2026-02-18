<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%policy_travel_program}}`.
 */
class m260218_065543_add_liability_column_to_policy_travel_program_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn(
            '{{%policy_travel_program}}',
            'liability',
            $this->integer()
        );
    }

    public function safeDown()
    {
        $this->dropColumn('{{%policy_travel_program}}', 'liability');
    }
}
