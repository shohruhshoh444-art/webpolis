<?php

namespace backend\modules\policy\migrations;

use Yii;
use yii\db\Migration;

/**
 * Handles the creation of table `{{%policy_sport_rate}}`.
 * Has foreign keys to the tables:
 *
 * - `{{%policy_sport_program}}`
 */
class m230408_100316_create_policy_sport_rate_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%policy_sport_rate}}', [
            'id' => $this->primaryKey(),
            'ins_id' => $this->integer()->null(),
            'program_id' => $this->integer()->null(),
            'insurance_sum' => $this->float()->null(),
            'insurance_prem' => $this->float()->null(),
            'weight' => $this->integer()->null(),
            'status' => $this->integer()->defaultValue(1),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);

        // creates index for column `program_id`
        $this->createIndex(
            '{{%idx-policy_sport_rate-program_id}}',
            '{{%policy_sport_rate}}',
            'program_id'
        );

        // add foreign key for table `{{%policy_sport_program}}`
        $this->addForeignKey(
            '{{%fk-policy_sport_rate-program_id}}',
            '{{%policy_sport_rate}}',
            'program_id',
            '{{%policy_sport_program}}',
            'id',
            'CASCADE'
        );

        // creates index for column `ins_id`
        $this->createIndex('{{%idx-policy_sport_rate-ins_id}}', '{{%policy_sport_rate}}', 'ins_id');


        // drops foreign key for table `{{%policy_accident_tariff}}`
        $this->dropForeignKey(
            '{{%fk-policy_accident-tariff_id}}',
            '{{%policy_accident}}'
        );

        // drops index for column `tariff_id`
        $this->dropIndex(
            '{{%idx-policy_accident-tariff_id}}',
            '{{%policy_accident}}'
        );

        // creates index for column `ins_id`
        $this->createIndex('{{%idx-policy_accident-tariff_id}}', '{{%policy_accident}}', 'tariff_id');

        // add foreign key for table `{{%policy_accident_tariff}}`
        $this->addForeignKey(
            '{{%fk-policy_accident-tariff_id}}',
            '{{%policy_accident}}',
            'tariff_id',
            '{{%policy_sport_rate}}',
            'id',
            'RESTRICT'
        );
        $sql = file_get_contents(__DIR__ . '/seeder/policy_sport_rate.sql');
        $command = Yii::$app->db->createCommand($sql);
        $command->execute();

        if ($this->db->driverName == 'pgsql') {
            $sqlSequence = "SELECT setval('public.policy_sport_rate_id_seq', 22, true);";
            $commandSequence = Yii::$app->db->createCommand($sqlSequence);
            $commandSequence->execute();

        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {

        // drops foreign key for table `{{%policy_accident_tariff}}`
        $this->dropForeignKey(
            '{{%fk-policy_accident-tariff_id}}',
            '{{%policy_accident}}'
        );

        // drops index for column `tariff_id`
        $this->dropIndex(
            '{{%idx-policy_accident-tariff_id}}',
            '{{%policy_accident}}'
        );

        // creates index for column `tariff_id`
        $this->createIndex(
            '{{%idx-policy_accident-tariff_id}}',
            '{{%policy_accident}}',
            'tariff_id'
        );

        // add foreign key for table `{{%policy_accident_tariff}}`
        $this->addForeignKey(
            '{{%fk-policy_accident-tariff_id}}',
            '{{%policy_accident}}',
            'tariff_id',
            '{{%policy_accident_tariff}}',
            'id',
            'RESTRICT'
        );



        // drops index for column `ins_id`
        $this->dropIndex('{{%idx-policy_sport_rate-ins_id}}', '{{%policy_sport_rate}}');

        // drops foreign key for table `{{%policy_sport_program}}`
        $this->dropForeignKey(
            '{{%fk-policy_sport_rate-program_id}}',
            '{{%policy_sport_rate}}'
        );

        // drops index for column `program_id`
        $this->dropIndex(
            '{{%idx-policy_sport_rate-program_id}}',
            '{{%policy_sport_rate}}'
        );

        $this->dropTable('{{%policy_sport_rate}}');
    }
}
