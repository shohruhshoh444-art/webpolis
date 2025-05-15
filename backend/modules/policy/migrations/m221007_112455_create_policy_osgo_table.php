<?php

namespace backend\modules\policy\migrations;

use backend\models\menu\MenuItems;
use Yii;
use yii\db\Migration;
use yii\base\InvalidConfigException;
use yii\rbac\DbManager;

/**
 * Handles the creation of table `{{%policy_osgo}}`.
 * Has foreign keys to the tables:
 *
 * - `{{%user}}`
 * - `{{%user}}`
 */
class m221007_112455_create_policy_osgo_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%policy_osgo}}', [
            'id' => $this->primaryKey(),
            'company_id' => $this->bigInteger(),
            'start_date' => $this->date(),
            'end_date' => $this->date(),
            'policy_series' => $this->string(),
            'policy_number' => $this->string(),
            'amount_uzs' => $this->double(),
            'amount_usd' => $this->double(),
            'region_id' => $this->integer(),
            'period_id' => $this->integer()->defaultValue(2),
            'driver_limit_id' => $this->integer()->defaultValue(0),
            'discount_id' => $this->integer()->defaultValue(0),
            'citizenship_id' => $this->integer(),
            'owner_orgname' => $this->string(),
            'owner_oked' => $this->string(),
            'owner_first_name' => $this->string(),
            'owner_last_name' => $this->string(),
            'owner_middle_name' => $this->string(),
            'owner_birthday' => $this->date(),
            'owner_pinfl' => $this->string(),
            'owner_inn' => $this->string(),
            'owner_pass_sery' => $this->string()->null(),
            'owner_pass_num' => $this->string(),
            'owner_pass_issued_by' => $this->string(),
            'owner_pass_issue_date' => $this->date(),
            'owner_region' => $this->string(),
            'owner_district' => $this->string(),
            'owner_address' => $this->string(),
            'owner_is_driver' => $this->boolean(),
            'owner_is_applicant' => $this->boolean(),
            'owner_is_pensioner' => $this->smallInteger()->null(),
            'owner_fy' => $this->smallInteger()->null(),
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
            'app_region' => $this->string(),
            'app_district' => $this->string(),
            'app_address' => $this->string(),
            'app_gender' => $this->string(),
            'appl_oked' => $this->string(),
            'appl_orgname' => $this->string(),
            'appl_inn' => $this->string(),
            'legal_type' => $this->integer(),
            'vehicle_owner_type' => $this->integer(),
            'vehicle_gov_number' => $this->string(),
            'tech_pass_series' => $this->string(),
            'tech_pass_number' => $this->string(),
            'tech_pass_issue_date' => $this->date(),
            'vehicle_model_name' => $this->string(),
            'vehicle_marka_id' => $this->integer(),
            'vehicle_model_id' => $this->integer(),
            'vehicle_type_id' => $this->integer(),
            'vehicle_issue_year' => $this->integer(),
            'vehicle_body_number' => $this->string(),
            'vehicle_engine_number' => $this->string(),
            'vehicle_seats_count' => $this->integer()->null()->defaultValue(0),
            'product_type' => $this->string()->defaultValue('osgo'),
            'contract_number' => $this->string(),
            'contract_date' => $this->date(),
            'period' => $this->integer()->null(),
            'source' => $this->string(),
            'bot_user_id' => $this->bigInteger()->null(),
            'ins_agent_id' => $this->bigInteger()->null(),
            'is_document' => $this->integer()->null(),
            'accident_id' => $this->bigInteger()->null(),
            'ins_anketa_id' => $this->string()->null(),
            'ins_policy_id' => $this->string()->null(),
            'uuid_sys' => $this->string(),
            'uuid_fond' => $this->string(),
            'ins_log' => $this->text(),
            'pay_link_payme' => $this->text(),
            'pay_link_click' => $this->text(),
            'pay_link_uzum' => $this->text(),
            'pay_link_paynet' => $this->text(),
            'ref_user_id' => $this->bigInteger()->null(),
            'status' => $this->integer()->defaultValue(0),
            'created_by' => $this->integer()->null(),
            'updated_by' => $this->integer()->null(),
            'created_date' => $this->dateTime(),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        $this->createIndex('{{%idx-policy_osgo-ref_user_id}}', '{{%policy_osgo}}', 'ref_user_id');

        // creates index for column `accident_id`
        $this->createIndex(
            '{{%idx-policy_osgo-accident_id}}',
            '{{%policy_osgo}}',
            'accident_id'
        );

        $this->createIndex('{{%idx-policy_osgo-ins_agent_id}}', '{{%policy_osgo}}', 'ins_agent_id');

        // creates index for column `company_id`
        $this->createIndex(
            '{{%idx-policy_osgo-company_id}}',
            '{{%policy_osgo}}',
            'company_id'
        );

        // add foreign key for table `{{%company}}`
        $this->addForeignKey(
            '{{%fk-policy_osgo-company_id}}',
            '{{%policy_osgo}}',
            'company_id',
            '{{%company}}',
            'id',
            'CASCADE'
        );

        // creates index for column `bot_user_id`
        $this->createIndex(
            '{{%idx-policy_osgo-bot_user_id}}',
            '{{%policy_osgo}}',
            'bot_user_id'
        );

        // add foreign key for table `{{%bot_user}}`
        $this->addForeignKey(
            '{{%fk-policy_osgo-bot_user_id}}',
            '{{%policy_osgo}}',
            'bot_user_id',
            '{{%bot_user}}',
            'id',
            'RESTRICT'
        );

        // creates index for column `created_by`
        $this->createIndex(
            '{{%idx-policy_osgo-created_by}}',
            '{{%policy_osgo}}',
            'created_by'
        );

        // add foreign key for table `{{%user}}`
        $this->addForeignKey(
            '{{%fk-policy_osgo-created_by}}',
            '{{%policy_osgo}}',
            'created_by',
            '{{%user}}',
            'id',
            'CASCADE'
        );

        // creates index for column `updated_by`
        $this->createIndex(
            '{{%idx-policy_osgo-updated_by}}',
            '{{%policy_osgo}}',
            'updated_by'
        );

        // add foreign key for table `{{%user}}`
        $this->addForeignKey(
            '{{%fk-policy_osgo-updated_by}}',
            '{{%policy_osgo}}',
            'updated_by',
            '{{%user}}',
            'id',
            'CASCADE'
        );


        $this->insert(MenuItems::tableName(), [
            'menu_id' => 1,
            'parent_id' => null,
            'label' => 'E-Osgo',
            'url' => '/policy/policy-osgo',
            'class' => 'fa fa-book',
            'icon' => '',
            'description' => '',
            'weight' => -100,
            'status' => MenuItems::STATUS_ACTIVE,
            'created_at' => time(),
            'updated_at' => time()
        ]);

        $this->insert(MenuItems::tableName(), [
            'menu_id' => 1,
            'parent_id' => 120,
            'label' => 'Portfel',
            'url' => '/policy/policy-osgo/index',
            'class' => 'fa fa-circle-o',
            'icon' => '',
            'description' => '',
            'weight' => -100,
            'status' => MenuItems::STATUS_ACTIVE,
            'created_at' => time(),
            'updated_at' => time()
        ]);

        $this->insert(MenuItems::tableName(), [
            'menu_id' => 1,
            'parent_id' => 120,
            'label' => 'Rasmiylashtirish',
            'url' => '/policy/osgo/index',
            'class' => 'fa fa-circle-o',
            'icon' => '',
            'description' => '',
            'weight' => -90,
            'status' => MenuItems::STATUS_ACTIVE,
            'created_at' => time(),
            'updated_at' => time()
        ]);

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {

        // drops foreign key for table `{{%company}}`
        $this->dropForeignKey(
            '{{%fk-policy_osgo-company_id}}',
            '{{%policy_osgo}}'
        );

        // drops index for column `company_id`
        $this->dropIndex(
            '{{%idx-policy_osgo-company_id}}',
            '{{%policy_osgo}}'
        );

        // drops foreign key for table `{{%user}}`
        $this->dropForeignKey(
            '{{%fk-policy_osgo-created_by}}',
            '{{%policy_osgo}}'
        );

        // drops index for column `created_by`
        $this->dropIndex(
            '{{%idx-policy_osgo-created_by}}',
            '{{%policy_osgo}}'
        );

        // drops foreign key for table `{{%user}}`
        $this->dropForeignKey(
            '{{%fk-policy_osgo-updated_by}}',
            '{{%policy_osgo}}'
        );

        // drops index for column `updated_by`
        $this->dropIndex(
            '{{%idx-policy_osgo-updated_by}}',
            '{{%policy_osgo}}'
        );

        $this->dropTable('{{%policy_osgo}}');
    }
}
