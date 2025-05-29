<?php

namespace backend\modules\policy\migrations;

use yii\db\Migration;

/**
 * Handles the creation of table `{{%company}}`.
 */
class m220917_173620_create_company_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%company}}', [
            'id' => $this->primaryKey(),
            'name' => $this->string(),
            'logo' => $this->string(),
            'base_url_api' => $this->string(),
            'base_url' => $this->string(),
            'rule_osgo' => $this->string(),
            'rule_travel' => $this->string(),
            'rule_kasko' => $this->string(),
            'login' => $this->string(),
            'password' => $this->string(),
            'token' => $this->string(),
            'login_from' => $this->string(),
            'password_from' => $this->string(),
            'token_from' => $this->string(),
            'rate' => $this->double()->defaultValue(0),
            'osgo_limit' => $this->double()->defaultValue(0),
            'weight' => $this->integer()->defaultValue(0),
            'status' => $this->integer()->defaultValue(0),
            'osgo_config' => $this->json()->null()->defaultValue('{"1": {"osgo_limit": false}, "2": {"osgo_limit": true}}'),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);

        // add foreign key for table `{{%company}}`
        $this->addForeignKey(
            '{{%fk-policy_order-company_id}}',
            '{{%policy_order}}',
            'company_id',
            '{{%company}}',
            'id',
            'CASCADE'
        );

        $this->batchInsert('{{%company}}',
            ['name', 'logo', 'base_url_api', 'base_url', 'login', 'password', 'token', 'login_from', 'password_from', 'token_from', 'rate', 'osgo_limit', 'status', 'created_at', 'updated_at'],
            [
                ['Kapital sug`urta', '/themes/v1/images/oson/partners/kapitalS.png', 'http://api.ksc.uz/', 'https://kapitalsugurta.uz/', 'DOIT10', '12345', '509fec060b07da178266ad5de962bfbc', 'KAPITAL_API', 'K@PIT@L#@PI_2023$', '16adcc517fcab01de8065167471d8f02', 66, 1, 0, _date_current(), _date_current()],
                ['NEO Insurance', '/themes/v1/images/oson/partners/neologo.svg', 'https://api.neoinsurance.uz/api/', 'https://neoinsurance.uz/', 'do-it', 'c87e3636670322417419468fc00aceb5', '', '', '', '', 27, 1, 0, _date_current(), _date_current()],
                ['Kafolat', '/themes/v1/images/oson/partners/kafolat.svg', 'https://online.kafolat.uz/', 'https://kafolat.uz/', 'webpolis_api', 'ep0l|$#@p|101%', '', '', '', '', 27, 0, 0, _date_current(), _date_current()],
                ['My Insurance', '/themes/v1/images/oson/partners/my_insurance_logo.png', 'https://e-mi.uz/', 'https://myinsurance.uz/', 'webpolis', 'dBv2jzChHq9F8%7sv', '', '', '', '', 66, 1, 1, _date_current(), _date_current()],
                ['ALSKOM', '/themes/v1/images/oson/partners/alskom_logo.svg', 'https://api-test-osgo.alskom.uz/api/', 'https://alskom.uz/', 'WEB_POLIS', 'WEB321', '', '', '', '', 66, 1, 1, _date_current(), _date_current()],
                ['Inson', '/themes/v1/images/oson/partners/inson.png', 'https://api.insonline.uz/', 'https://insuranceon.uz/', 'epolis_api', 'ep0l|$#@p|101%', '509fec060b07da178266ad5de962bfbc', '', '', '', 27, 0, 0, _date_current(), _date_current()],
            ]
        );

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // drops foreign key for table `{{%company}}`
        $this->dropForeignKey(
            '{{%fk-policy_order-company_id}}',
            '{{%policy_order}}'
        );

        $this->dropTable('{{%company}}');
    }
}
