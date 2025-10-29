<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%policy_osgo}}`.
 */
class m251028_063840_add_country_column_to_policy_osgo_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%policy_osgo}}', 'country', $this->string(200));
    }

    public function safeDown()
    {
        $this->dropColumn('{{%policy_osgo}}', 'country');
    }
}
