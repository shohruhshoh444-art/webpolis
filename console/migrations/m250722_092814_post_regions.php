<?php

use yii\db\Migration;

class m250722_092814_post_regions extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%post_regions}}', [
            'id' => $this->primaryKey(),
            'post_id' => $this->integer()->notNull(),
            'regions' => $this->integer()->notNull(),
        ]);

        $this->addForeignKey(
            'fk-post_regions-post_id',
            '{{%post_regions}}',
            'post_id',
            '{{%posts}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-post_regions-regions',
            '{{%post_regions}}',
            'regions',
            '{{%handbook_fond_region}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-post_regions-post_id', '{{%post_regions}}');
        $this->dropForeignKey('fk-post_regions-regions', '{{%post_regions}}');

        $this->dropTable('{{%post_regions}}');
    }

}
