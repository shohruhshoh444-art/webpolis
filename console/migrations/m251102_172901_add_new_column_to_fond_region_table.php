<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%fond_region}}`.
 */
class m251102_172901_add_new_column_to_fond_region_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%handbook_fond_region}}', 'eai_uuid', $this->string(64)->null());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%handbook_fond_region}}', 'eai_uuid');
    }
}
