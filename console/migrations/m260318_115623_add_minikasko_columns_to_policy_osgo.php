<?php

use yii\db\Migration;

class m260318_115623_add_minikasko_columns_to_policy_osgo extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%policy_osgo}}', 'tariff_id', $this->integer()->after('company_id'));
        $this->addColumn('{{%policy_osgo}}', 'amount_uzs_otv', $this->double()->after('amount_uzs'));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%policy_osgo}}', 'amount_uzs_otv');
        $this->dropColumn('{{%policy_osgo}}', 'tariff_id');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260318_115623_add_minikasko_columns_to_policy_osgo cannot be reverted.\n";

        return false;
    }
    */
}
