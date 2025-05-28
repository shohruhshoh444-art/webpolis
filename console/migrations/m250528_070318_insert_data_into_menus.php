<?php

use backend\models\menu\Menus;
use yii\db\Migration;

class m250528_070318_insert_data_into_menus extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {

        $this->batchInsert(Menus::tableName(),
            [ 'key', 'name', 'description', 'status', 'created_at', 'updated_at', ],
            [
                ['agent_menu', 'Agent_menu', '', Menus::STATUS_ACTIVE, time(), time(),],
            ]
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable(Menus::tableName());
    }

}
