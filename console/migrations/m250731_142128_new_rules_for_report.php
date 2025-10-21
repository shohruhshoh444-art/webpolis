<?php

use yii\db\Migration;

/**
 * Class m250731_142128_new_rules_for_report
 */
class m250731_142128_new_rules_for_report extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->batchInsert('{{%auth_item}}', ['name', 'type', 'description', 'created_at', 'updated_at'], [
            ['/policy/agent-performance/index', 2, 'Agent performance report', time(), time()],
            ['/policy/agent-performance', 2, 'Agent performance report', time(), time()],
        ]);

        $this->batchInsert('{{%auth_item_child}}', ['parent', 'child'], [
            ['accessAdmin', '/policy/agent-performance/index'],
            ['accessAdmin', '/policy/agent-performance'],
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->delete('{{%auth_item_child}}', ['parent' => 'accessAdmin', 'child' => '/policy/agent-performance/index']);
        $this->delete('{{%auth_item_child}}', ['parent' => 'accessAdmin', 'child' => '/policy/agent-performance']);

        $this->delete('{{%auth_item}}', ['name' => '/policy/agent-performance/index']);
    }
}
