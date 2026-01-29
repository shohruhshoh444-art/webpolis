<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%policy_accident}}`.
 */
class m260122_105355_add_insured_columns_to_policy_accident_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%policy_accident}}', 'insured_is_applicant', $this->boolean()->defaultValue(true));
        $this->addColumn('{{%policy_accident}}', 'insured_pinfl', $this->string());
        $this->addColumn('{{%policy_accident}}', 'insured_pass_sery', $this->string());
        $this->addColumn('{{%policy_accident}}', 'insured_pass_num', $this->string());
        $this->addColumn('{{%policy_accident}}', 'insured_birthday', $this->date());
        $this->addColumn('{{%policy_accident}}', 'insured_last_name', $this->string());
        $this->addColumn('{{%policy_accident}}', 'insured_first_name', $this->string());
        $this->addColumn('{{%policy_accident}}', 'insured_middle_name', $this->string());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%policy_accident}}', 'insured_is_applicant');
        $this->dropColumn('{{%policy_accident}}', 'insured_pinfl');
        $this->dropColumn('{{%policy_accident}}', 'insured_pass_sery');
        $this->dropColumn('{{%policy_accident}}', 'insured_pass_num');
        $this->dropColumn('{{%policy_accident}}', 'insured_birthday');
        $this->dropColumn('{{%policy_accident}}', 'insured_last_name');
        $this->dropColumn('{{%policy_accident}}', 'insured_first_name');
        $this->dropColumn('{{%policy_accident}}', 'insured_middle_name');
    }
}