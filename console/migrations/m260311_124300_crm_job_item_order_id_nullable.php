<?php

use yii\db\Migration;

/**
 * Makes `crm_job_item.order_id` nullable so that items can reference
 * `data_policy` via `policy_id` without requiring a legacy `policy_order` row.
 */
class m260311_124300_crm_job_item_order_id_nullable extends Migration
{
    public function safeUp()
    {
        $this->alterColumn('{{%crm_job_item}}', 'order_id', $this->bigInteger()->null());
    }

    public function safeDown()
    {
        // Restore NOT NULL — only possible if no nulls exist in the column
        $this->alterColumn('{{%crm_job_item}}', 'order_id', $this->bigInteger()->notNull());
    }
}
