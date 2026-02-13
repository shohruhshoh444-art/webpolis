<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%contact}}`.
 * Has foreign keys to the tables:
 *
 * - `{{%bot_user}}`
 * - `{{%contact}}`
 */
class m240327_071632_add_tg_user_id_column_to_contact_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {

        $this->addColumn('{{%contact}}', 'tg_bot_user_id', $this->bigInteger()->null());
        $this->addColumn('{{%contact}}', 'parent_id', $this->bigInteger()->null());
        $this->addColumn('{{%contact}}', 'message_reply_id', $this->bigInteger()->null());
        $this->addColumn('{{%contact}}', 'message_json', $this->text()->null());
        $this->addColumn('{{%contact}}', 'message_reply_json', $this->text()->null());

        // creates index for column `tg_bot_user_id`
        $this->createIndex(
            '{{%idx-contact-tg_bot_user_id}}',
            '{{%contact}}',
            'tg_bot_user_id'
        );

        // add foreign key for table `{{%bot_user}}`
        $this->addForeignKey(
            '{{%fk-contact-tg_bot_user_id}}',
            '{{%contact}}',
            'tg_bot_user_id',
            '{{%bot_user}}',
            'id',
            'CASCADE'
        );

        // creates index for column `parent_id`
        $this->createIndex(
            '{{%idx-contact-parent_id}}',
            '{{%contact}}',
            'parent_id'
        );

        // add foreign key for table `{{%contact}}`
        $this->addForeignKey(
            '{{%fk-contact-parent_id}}',
            '{{%contact}}',
            'parent_id',
            '{{%contact}}',
            'id',
            'CASCADE'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // drops foreign key for table `{{%bot_user}}`
        $this->dropForeignKey(
            '{{%fk-contact-tg_bot_user_id}}',
            '{{%contact}}'
        );

        // drops index for column `tg_bot_user_id`
        $this->dropIndex(
            '{{%idx-contact-tg_bot_user_id}}',
            '{{%contact}}'
        );

        // drops foreign key for table `{{%contact}}`
        $this->dropForeignKey(
            '{{%fk-contact-parent_id}}',
            '{{%contact}}'
        );

        // drops index for column `parent_id`
        $this->dropIndex(
            '{{%idx-contact-parent_id}}',
            '{{%contact}}'
        );

        $this->dropColumn('{{%contact}}', 'tg_bot_user_id');
        $this->dropColumn('{{%contact}}', 'parent_id');
        $this->dropColumn('{{%contact}}', 'message_json');
        $this->dropColumn('{{%contact}}', 'message_reply_json');
        $this->dropColumn('{{%contact}}', 'message_reply_id');

    }
}
