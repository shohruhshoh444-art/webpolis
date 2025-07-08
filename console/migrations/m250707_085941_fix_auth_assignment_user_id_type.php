<?php

use yii\db\Migration;

class m250707_085941_fix_auth_assignment_user_id_type extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // user_id ni integer ga o'zgartirish
        $this->execute('ALTER TABLE auth_assignment ALTER COLUMN user_id TYPE integer USING user_id::integer');

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // VARCHAR(64) ga qaytarish
        $this->execute('ALTER TABLE auth_assignment ALTER COLUMN user_id TYPE varchar(64) USING user_id::varchar');

        return true;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250707_085941_fix_auth_assignment_user_id_type cannot be reverted.\n";

        return false;
    }
    */
}
