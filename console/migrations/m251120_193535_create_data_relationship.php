<?php

use yii\db\Migration;

class m251120_193535_create_data_relationship extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%data_relationship}}', [
            'id' => $this->primaryKey(),
            'name' => $this->string(200)->notNull()->comment('Relationship name'),
            'created_at' => $this->integer(),
        ]);
    }

    public function safeDown()
    {
        $this->dropTable('{{%data_relationship}}');
    }
}
