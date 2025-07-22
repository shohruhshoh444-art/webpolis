<?php

use yii\db\Migration;

/**
 * Class m250722_123151_add_new_trigger_on_company_table
 */
class m250722_123151_add_new_trigger_on_company_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->execute("
            CREATE OR REPLACE FUNCTION reset_user_company_on_status()
            RETURNS TRIGGER AS $$
            BEGIN
                -- checking if status changing from 0 to 1
                IF OLD.status = 0 AND NEW.status = 1 THEN
                    DELETE FROM user_company
                    WHERE company_id = OLD.id;
                END IF;

                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;
        ");
        $this->execute("
            CREATE TRIGGER trg_reset_user_company
            BEFORE UPDATE OF status ON company
            FOR EACH ROW
            EXECUTE FUNCTION reset_user_company_on_status();
        ");
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->execute("DROP TRIGGER IF EXISTS trg_reset_user_company ON company;");

        // function needs to be dropped explicitly as well
        $this->execute("DROP FUNCTION IF EXISTS reset_user_company_on_status();");
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250722_123151_add_new_trigger_on_company_table cannot be reverted.\n";

        return false;
    }
    */
}
