<?php

namespace backend\modules\policy\migrations;

use backend\models\menu\MenuItems;
use backend\models\page\Pages;
use yii\db\Migration;

/**
 * Handles the creation of table `{{%policy_accident}}`.
 * Has foreign keys to the tables:
 *
 * - `{{%policy_accident_tariff}}`
 * - `{{%handbook_fond_region}}`
 * - `{{%handbook_fond_region}}`
 * - `{{%source_counter}}`
 * - `{{%bot_user}}`
 * - `{{%user}}`
 * - `{{%user}}`
 */
class m230215_132355_create_policy_accident_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%policy_accident}}', [
            'id' => $this->primaryKey(),
            'company_id' => $this->bigInteger(),
            'start_date' => $this->date(),
            'end_date' => $this->date(),
            'policy_series' => $this->string(),
            'policy_number' => $this->string(),
            'tariff_id' => $this->integer()->null(),
            'type' => $this->integer()->null(),
            'amount_uzs' => $this->double(),
            'amount_usd' => $this->double(),
            'amount_otv_uzs' => $this->double(),
            'amount_otv_usd' => $this->double(),
            'region_id' => $this->integer()->null(),
            'district_id' => $this->integer()->null(),
            'app_first_name' => $this->string(),
            'app_last_name' => $this->string(),
            'app_middle_name' => $this->string(),
            'app_birthday' => $this->date(),
            'app_pinfl' => $this->string(),
            'app_pass_sery' => $this->string()->null(),
            'app_pass_num' => $this->string(),
            'app_pass_issued_by' => $this->string(),
            'app_pass_issue_date' => $this->date(),
            'app_phone' => $this->string(),
            'app_email' => $this->string(),
            'app_address' => $this->string(),
            'app_gender' => $this->string(),
            'doc_type' => $this->string()->null(),
            'source' => $this->integer()->null(),
            'bot_user_id' => $this->bigInteger()->null(),
            'ins_agent_id' => $this->bigInteger()->null(),
            'ins_anketa_id' => $this->string()->null(),
            'ins_policy_id' => $this->string()->null(),
            'uuid_sys' => $this->string(),
            'osgo_id' => $this->bigInteger()->null(),
            'uuid_ins' => $this->string(),
            'ins_log' => $this->text(),
            'pay_link_payme' => $this->text(),
            'pay_link_click' => $this->text(),
            'pay_link_uzum' => $this->text(),
            'pay_link_paynet' => $this->text(),
            'ref_user_id' => $this->bigInteger()->null(),
            'status' => $this->integer()->defaultValue(0),
            'created_by' => $this->integer()->null(),
            'updated_by' => $this->integer()->null(),
            'deleted_by' => $this->integer()->null(),
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(),
            'deleted_at' => $this->datetime(),
        ]);

        $this->createIndex('{{%idx-policy_accident-ref_user_id}}', '{{%policy_accident}}', 'ref_user_id');

        // New accident insurer table

        $this->createTable('{{%policy_accident_insurer}}', [
            'id' => $this->primaryKey(),
            'policy_accident_id' => $this->integer()->null(),
            'first_name' => $this->string(),
            'last_name' => $this->string(),
            'middle_name' => $this->string(),
            'birthday' => $this->date(),
            'pass_sery' => $this->string()->null(),
            'pass_num' => $this->string(),
            'pass_issued_by' => $this->string(),
            'pass_issue_date' => $this->date(),
            'pinfl' => $this->string(),
            'phone' => $this->string(),
            'email' => $this->string(),
            'address' => $this->string(),
            'resident_id' => $this->integer(),
            'gender' => $this->string(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);

        // creates index for column `policy_accident_id`
        $this->createIndex(
            '{{%idx-policy_accident_insurer-policy_accident_id}}',
            '{{%policy_accident_insurer}}',
            'policy_accident_id'
        );

        // add foreign key for table `{{%policy_accident}}`
        $this->addForeignKey(
            '{{%fk-policy_accident_insurer-policy_accident_id}}',
            '{{%policy_accident_insurer}}',
            'policy_accident_id',
            '{{%policy_accident}}',
            'id',
            'RESTRICT'
        );



        // creates index for column `company_id`
        $this->createIndex(
            '{{%idx-policy_accident-company_id}}',
            '{{%policy_accident}}',
            'company_id'
        );

        // add foreign key for table `{{%company}}`
        $this->addForeignKey(
            '{{%fk-policy_accident-company_id}}',
            '{{%policy_accident}}',
            'company_id',
            '{{%company}}',
            'id',
            'CASCADE'
        );

        $this->createIndex('{{%idx-policy_accident-osgo_id}}', '{{%policy_accident}}', 'osgo_id');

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

        // creates index for column `region_id`
        $this->createIndex(
            '{{%idx-policy_accident-region_id}}',
            '{{%policy_accident}}',
            'region_id'
        );

        // creates index for column `district_id`
        $this->createIndex(
            '{{%idx-policy_accident-district_id}}',
            '{{%policy_accident}}',
            'district_id'
        );


        // creates index for column `source`
        $this->createIndex(
            '{{%idx-policy_accident-source}}',
            '{{%policy_accident}}',
            'source'
        );

        // add foreign key for table `{{%source_counter}}`
        $this->addForeignKey(
            '{{%fk-policy_accident-source}}',
            '{{%policy_accident}}',
            'source',
            '{{%source_counter}}',
            'id',
            'RESTRICT'
        );

        // creates index for column `bot_user_id`
        $this->createIndex(
            '{{%idx-policy_accident-bot_user_id}}',
            '{{%policy_accident}}',
            'bot_user_id'
        );

        // add foreign key for table `{{%bot_user}}`
        $this->addForeignKey(
            '{{%fk-policy_accident-bot_user_id}}',
            '{{%policy_accident}}',
            'bot_user_id',
            '{{%bot_user}}',
            'id',
            'RESTRICT'
        );

        // creates index for column `created_by`
        $this->createIndex(
            '{{%idx-policy_accident-created_by}}',
            '{{%policy_accident}}',
            'created_by'
        );

        // add foreign key for table `{{%user}}`
        $this->addForeignKey(
            '{{%fk-policy_accident-created_by}}',
            '{{%policy_accident}}',
            'created_by',
            '{{%user}}',
            'id',
            'RESTRICT'
        );

        // creates index for column `updated_by`
        $this->createIndex(
            '{{%idx-policy_accident-updated_by}}',
            '{{%policy_accident}}',
            'updated_by'
        );

        // add foreign key for table `{{%user}}`
        $this->addForeignKey(
            '{{%fk-policy_accident-updated_by}}',
            '{{%policy_accident}}',
            'updated_by',
            '{{%user}}',
            'id',
            'RESTRICT'
        );

        $this->insert(MenuItems::tableName(), [
            'menu_id' => 1,
            'parent_id' => null,
            'label' => 'Accident',
            'url' => '/policy/policy-accident/index',
            'class' => 'fa fa-circle-o',
            'icon' => '',
            'description' => '',
            'weight' => -56,
            'status' => MenuItems::STATUS_INACTIVE,
            'created_at' => time(),
            'updated_at' => time()
        ]);

        $this->batchInsert(Pages::tableName(),
            ['url', 'name', 'body', 'meta_title', 'status', 'created_at', 'updated_at', ],
            [
                ['accident_anketa', 'Онлайн оформление полиса от несчастных случаев', 'Онлайн оформление полиса от несчастных случаев', 'Онлайн оформление полиса от несчастных случаев', Pages::STATUS_ACTIVE, time(), time(),], // 17
                ['accident_approve', 'Онлайн оформление полиса от несчастных случаев', 'Онлайн оформление полиса от несчастных случаев', 'Онлайн оформление полиса от несчастных случаев', Pages::STATUS_ACTIVE, time(), time(),], //18
            ]
        );

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        //accident_insurer table

        // drops foreign key for table `{{%policy_accident}}`
        $this->dropForeignKey(
            '{{%fk-policy_accident_insurer-policy_accident_id}}',
            '{{%policy_accident_insurer}}'
        );

        // drops index for column `policy_accident_id`
        $this->dropIndex(
            '{{%idx-policy_accident_insurer-policy_accident_id}}',
            '{{%policy_accident_insurer}}'
        );

        $this->dropTable('{{%policy_accident_insurer}}');


        // drops foreign key for table `{{%company}}`
        $this->dropForeignKey(
            '{{%fk-policy_accident-company_id}}',
            '{{%policy_accident}}'
        );

        // drops index for column `company_id`
        $this->dropIndex(
            '{{%idx-policy_accident-company_id}}',
            '{{%policy_accident}}'
        );

        // drops index for column `tariff_id`
        $this->dropIndex(
            '{{%idx-handbook_fond_region-ins_id}}',
            '{{%handbook_fond_region}}'
        );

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

        // drops foreign key for table `{{%handbook_fond_region}}`
        $this->dropForeignKey(
            '{{%fk-policy_accident-region_id}}',
            '{{%policy_accident}}'
        );

        // drops index for column `region_id`
        $this->dropIndex(
            '{{%idx-policy_accident-region_id}}',
            '{{%policy_accident}}'
        );

        // drops foreign key for table `{{%handbook_fond_region}}`
        $this->dropForeignKey(
            '{{%fk-policy_accident-district_id}}',
            '{{%policy_accident}}'
        );

        // drops index for column `district_id`
        $this->dropIndex(
            '{{%idx-policy_accident-district_id}}',
            '{{%policy_accident}}'
        );

        // drops foreign key for table `{{%source_counter}}`
        $this->dropForeignKey(
            '{{%fk-policy_accident-source}}',
            '{{%policy_accident}}'
        );

        // drops index for column `source`
        $this->dropIndex(
            '{{%idx-policy_accident-source}}',
            '{{%policy_accident}}'
        );

        // drops foreign key for table `{{%bot_user}}`
        $this->dropForeignKey(
            '{{%fk-policy_accident-bot_user_id}}',
            '{{%policy_accident}}'
        );

        // drops index for column `bot_user_id`
        $this->dropIndex(
            '{{%idx-policy_accident-bot_user_id}}',
            '{{%policy_accident}}'
        );

        // drops foreign key for table `{{%user}}`
        $this->dropForeignKey(
            '{{%fk-policy_accident-created_by}}',
            '{{%policy_accident}}'
        );

        // drops index for column `created_by`
        $this->dropIndex(
            '{{%idx-policy_accident-created_by}}',
            '{{%policy_accident}}'
        );

        // drops foreign key for table `{{%user}}`
        $this->dropForeignKey(
            '{{%fk-policy_accident-updated_by}}',
            '{{%policy_accident}}'
        );

        // drops index for column `updated_by`
        $this->dropIndex(
            '{{%idx-policy_accident-updated_by}}',
            '{{%policy_accident}}'
        );

        $this->dropTable('{{%policy_accident}}');
    }
}
