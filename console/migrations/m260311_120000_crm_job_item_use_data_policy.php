<?php

use yii\db\Migration;

/**
 * Adds `policy_id` (FK → data_policy) to crm_job_item, keeping `order_id` for
 * backward compatibility.  A follow-up migration can drop `order_id` once the
 * team has confirmed old data is no longer needed.
 */
class m260311_120000_crm_job_item_use_data_policy extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%crm_job_item}}', 'policy_id', $this->bigInteger()->null()->after('order_id'));

        $this->createIndex('idx-crm_job_item-policy_id', '{{%crm_job_item}}', 'policy_id');

        if ($this->db->schema->getTableSchema('{{%data_policy}}', true)) {
            $this->addForeignKey(
                'fk-crm_job_item-policy_id',
                '{{%crm_job_item}}',
                'policy_id',
                '{{%data_policy}}',
                'id',
                'SET NULL',
                'NO ACTION'
            );
        }
    }

    public function safeDown()
    {
        if ($this->db->schema->getTableSchema('{{%data_policy}}', true)) {
            $this->dropForeignKey('fk-crm_job_item-policy_id', '{{%crm_job_item}}');
        }
        $this->dropIndex('idx-crm_job_item-policy_id', '{{%crm_job_item}}');
        $this->dropColumn('{{%crm_job_item}}', 'policy_id');
    }
}
