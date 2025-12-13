<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%policy_travel}}`.
 */
class m251213_014859_add_company_id_column_to_policy_travel_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%policy_travel}}', 'company_id', $this->integer()->null()->after('id'));

        $this->update('{{%policy_travel}}', ['company_id' => 1]);

        $this->alterColumn('{{%policy_travel}}', 'company_id', $this->integer()->notNull());

        $this->addForeignKey(
            'fk_policy_travel_company_id',
            '{{%policy_travel}}',
            'company_id',
            '{{%company}}',
            'id',
            'RESTRICT',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk_policy_travel_company_id', '{{%policy_travel}}');
        $this->dropColumn('{{%policy_travel}}', 'company_id');
    }

}
