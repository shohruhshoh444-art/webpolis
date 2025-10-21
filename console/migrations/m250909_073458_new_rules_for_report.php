<?php

use yii\db\Migration;

/**
 * Class m250909_073458_new_rules_for_report
 */
class m250909_073458_new_rules_for_report extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {

        $this->batchInsert('{{%auth_item_child}}', ['parent', 'child'], [
            ['accessCurator', '/policy/agent-performance/index'],
            ['accessCurator', '/policy/agent-performance'],
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->delete('{{%auth_item_child}}', ['parent' => 'accessCurator', 'child' => '/policy/agent-performance/index']);
        $this->delete('{{%auth_item_child}}', ['parent' => 'accessCurator', 'child' => '/policy/agent-performance']);
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250909_073458_new_rules_for_report cannot be reverted.\n";

        return false;
    }
    */
}
