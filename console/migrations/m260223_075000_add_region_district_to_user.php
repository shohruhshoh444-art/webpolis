<?php

use yii\db\Migration;

/**
 * Adds region_id and district_id columns to the {{%user}} table.
 */
class m260223_075000_add_region_district_to_user extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%user}}', 'region_id', $this->integer()->null()->after('longitude')->comment('Region (HandbookFondRegion ins_id)'));
    }

    public function safeDown()
    {
        $this->dropColumn('{{%user}}', 'region_id');
    }
}
