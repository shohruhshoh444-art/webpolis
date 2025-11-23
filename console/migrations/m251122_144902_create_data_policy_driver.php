<?php

use yii\db\Migration;

class m251122_144902_create_data_policy_driver extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%data_policy_driver}}', [
            'id' => $this->primaryKey(),
            'policy_id' => $this->bigInteger()->notNull(),
            'subject_id' => $this->bigInteger()->notNull(),  // haydovchi data_subject dagi ID
            'created_at' => $this->integer(),
        ]);

        $this->createIndex(
            'uq_policy_driver_policy_subject_unique',
            '{{%data_policy_driver}}',
            ['policy_id', 'subject_id'],
            true
        );

        $this->addForeignKey(
            'fk_ppd_policy',
            '{{%data_policy_driver}}',
            'policy_id',
            '{{%data_policy}}',
            'id',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk_ppd_subject',
            '{{%data_policy_driver}}',
            'subject_id',
            '{{%data_subject}}',
            'id',
            'CASCADE'
        );

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk_ppd_subject', '{{%data_policy_driver}}');
        $this->dropForeignKey('fk_ppd_policy', '{{%data_policy_driver}}');

        $this->execute('DROP INDEX IF EXISTS uq_policy_driver_policy_subject_unique');

        $this->dropTable('{{%data_policy_driver}}');
    }

}
