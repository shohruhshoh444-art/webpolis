<?php

namespace backend\modules\policy\migrations;

use Yii;
use yii\db\Migration;

/**
 * Handles the creation of table `{{%policy_travel_multi_days}}`.
 * Has foreign keys to the tables:
 *
 * - `{{%travel_multi_days}}`
 */
class m240822_115615_create_policy_travel_multi_days_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%policy_travel_multi_days}}', [
            'id' => $this->primaryKey(),
            'name_ru' => $this->string(),
            'name_uz' => $this->string(),
            'name_en' => $this->string(),
            'ins_id' => $this->integer()->null(),
            'days' => $this->integer()->null(),
            'weight' => $this->integer()->defaultValue(0),
            'status' => $this->integer()->defaultValue(1),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);
//        $sql = file_get_contents(__DIR__ . '/seeder/handbook_country.sql');
//        $command = Yii::$app->db->createCommand($sql);
//        $command->execute();
//
//        if ($this->db->driverName == 'pgsql') {
//            $sqlSequence = "SELECT setval('public.handbook_country_id_seq', 233, true);";
//            $commandSequence = Yii::$app->db->createCommand($sqlSequence);
//            $commandSequence->execute();
//
//        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%policy_travel_multi_days}}');
    }
}
