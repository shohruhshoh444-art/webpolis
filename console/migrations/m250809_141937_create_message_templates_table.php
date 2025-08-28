<?php

use common\models\Notification;
use yii\db\Migration;

/**
 * Handles the creation of table `{{%message_templates}}`.
 */
class m250809_141937_create_message_templates_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%message_templates}}', [
            'id' => $this->primaryKey(),
            'title' => $this->string(),
            'body' => $this->text()->notNull(),
            'key' => $this->string()->notNull()
        ]);

        $this->insert('{{%message_templates}}', [
            'title' => 'Tabriklaymiz siz {rank}chi o\'rinni egalladingiz',
            'body' => 'Xurmatli {first_name}. Tabriklaymiz siz {rank}chi o\'rinni egalladingiz',
            'key' => Notification::WINNER_TEMPLATE_KEY
        ]);

        $this->insert('{{%message_templates}}', [
            'body' => 'Xurmatli {first_name}. Tabriklaymiz siz {rank}chi o\'rinni egalladingiz',
            'key' => Notification::WINNER_TEMPLATE_KEY_SMS
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%message_templates}}');
    }
}
