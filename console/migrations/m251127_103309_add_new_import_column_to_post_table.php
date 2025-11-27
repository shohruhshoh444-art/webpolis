<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%post}}`.
 */
class m251127_103309_add_new_import_column_to_post_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%posts}}', 'import_status', $this->tinyInteger()->null()->defaultValue(0));
        $this->addColumn('{{%posts}}', 'import_count', $this->bigInteger()->null()->defaultValue(0));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%posts}}', 'import_status');
        $this->dropColumn('{{%posts}}', 'import_count');
    }
}
