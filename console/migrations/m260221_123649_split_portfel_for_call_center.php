<?php

use yii\db\Migration;

class m260221_123649_split_portfel_for_call_center extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $tableOptions = null;
        if ($this->db->driverName === 'mysql') {
            $tableOptions = 'CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE=InnoDB';
        }

        // crm_status table
        $this->createTable('{{%crm_status}}', [
            'id' => $this->primaryKey(),
            'name' => $this->string()->notNull(),
            'type' => $this->smallInteger()->notNull()->comment('1=Active, 2=Passive'),
            'status' => $this->smallInteger()->defaultValue(1)->comment('1=Active, 0=Inactive'),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ], $tableOptions);

        // crm_job table
        $this->createTable('{{%crm_job}}', [
            'id' => $this->primaryKey(),
            'agent_id' => $this->integer()->notNull(),
            'status' => $this->smallInteger()->defaultValue(1)->comment('1=Active, 2=Closed'),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
            'closed_at' => $this->integer(),
        ], $tableOptions);

        $this->addForeignKey('fk_crm_job_agent_id', '{{%crm_job}}', 'agent_id', '{{%user}}', 'id', 'CASCADE', 'CASCADE');

        // crm_job_item table
        $this->createTable('{{%crm_job_item}}', [
            'id' => $this->primaryKey(),
            'job_id' => $this->integer()->notNull(),
            'order_id' => $this->integer()->notNull(),
            'crm_status_id' => $this->integer(),
            'comment' => $this->text(),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ], $tableOptions);

        $this->addForeignKey('fk_crm_job_item_job_id', '{{%crm_job_item}}', 'job_id', '{{%crm_job}}', 'id', 'CASCADE', 'CASCADE');
        $this->addForeignKey('fk_crm_job_item_order_id', '{{%crm_job_item}}', 'order_id', '{{%policy_order}}', 'id', 'CASCADE', 'CASCADE');
        $this->addForeignKey('fk_crm_job_item_crm_status_id', '{{%crm_job_item}}', 'crm_status_id', '{{%crm_status}}', 'id', 'SET NULL', 'CASCADE');

        // RBAC Role: crm_agent
        $auth = Yii::$app->authManager;
        if ($auth && !$auth->getRole('crm_agent')) {
            $role = $auth->createRole('crm_agent');
            $role->description = 'CRM Agent Call Center';
            $auth->add($role);
        }

        // Insert default configs into settings
        $this->insert('{{%settings}}', [
            'key' => 'crm_orders_per_job',
            'label' => 'Orders per CRM job',
            'value' => '10',
            'type' => 0, // TYPE_TEXT
            'required' => 1,
            'created_at' => time(),
            'updated_at' => time(),
        ]);
        
        $this->insert('{{%settings}}', [
            'key' => 'crm_max_unclosed_jobs',
            'label' => 'Max unclosed CRM jobs',
            'value' => '3',
            'type' => 0,
            'required' => 1,
            'created_at' => time(),
            'updated_at' => time(),
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->delete('{{%settings}}', ['key' => ['crm_orders_per_job', 'crm_max_unclosed_jobs']]);

        $auth = Yii::$app->authManager;
        if ($auth) {
            $role = $auth->getRole('crm_agent');
            if ($role) {
                $auth->remove($role);
            }
        }

        $this->dropForeignKey('fk_crm_job_item_crm_status_id', '{{%crm_job_item}}');
        $this->dropForeignKey('fk_crm_job_item_order_id', '{{%crm_job_item}}');
        $this->dropForeignKey('fk_crm_job_item_job_id', '{{%crm_job_item}}');
        $this->dropTable('{{%crm_job_item}}');

        $this->dropForeignKey('fk_crm_job_agent_id', '{{%crm_job}}');
        $this->dropTable('{{%crm_job}}');

        $this->dropTable('{{%crm_status}}');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260221_123649_split_portfel_for_call_center cannot be reverted.\n";

        return false;
    }
    */
}
