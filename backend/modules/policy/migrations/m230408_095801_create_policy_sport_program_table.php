<?php

namespace backend\modules\policy\migrations;

use Yii;
use yii\db\Migration;

/**
 * Handles the creation of table `{{%policy_sport_program}}`.
 */
class m230408_095801_create_policy_sport_program_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%policy_sport_program}}', [
            'id' => $this->primaryKey(),
            'name_uz' => $this->string(),
            'name_ru' => $this->string(),
            'name_en' => $this->string(),
            'ins_id' => $this->integer()->null(),
            'weight' => $this->integer()->defaultValue(0),
            'status' => $this->integer()->defaultValue(1),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);

        // creates index for column `ins_id`
        $this->createIndex('{{%idx-policy_sport_program-ins_id}}', '{{%policy_sport_program}}', 'ins_id');
        $sql = file_get_contents(__DIR__ . '/seeder/policy_sport_program.sql');
        $command = Yii::$app->db->createCommand($sql);
        $command->execute();

        if ($this->db->driverName == 'pgsql') {
            $sqlSequence = "SELECT setval('public.policy_sport_program_id_seq', 3, false);";
            $commandSequence = Yii::$app->db->createCommand($sqlSequence);
            $commandSequence->execute();

        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // drops index for column `ins_id`
        $this->dropIndex('{{%idx-policy_sport_program-ins_id}}', '{{%policy_sport_program}}');

        $this->dropTable('{{%policy_sport_program}}');
    }
}
