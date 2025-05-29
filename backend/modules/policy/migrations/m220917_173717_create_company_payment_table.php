<?php

namespace backend\modules\policy\migrations;

use yii\db\Migration;

/**
 * Handles the creation of table `{{%company_payment}}`.
 */
class m220917_173717_create_company_payment_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%company_payment}}', [
            'id' => $this->primaryKey(),
            'company_id' => $this->bigInteger(),
            'type' => $this->string(),
            'service_id' => $this->string(),
            'merchant_id' => $this->string(),
            'secret_key' => $this->string(),
            'merchant_user_id' => $this->string(),
            'key' => $this->string(),
            'status' => $this->integer()->defaultValue(0),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);

        // creates index for column `company_id`
        $this->createIndex(
            '{{%idx-company_payment-company_id}}',
            '{{%company_payment}}',
            'company_id'
        );

        // add foreign key for table `{{%company}}`
        $this->addForeignKey(
            '{{%fk-company_payment-company_id}}',
            '{{%company_payment}}',
            'company_id',
            '{{%company}}',
            'id',
            'CASCADE'
        );

        $this->batchInsert('{{%company_payment}}',
            ['company_id', 'type', 'service_id', 'merchant_id', 'merchant_user_id', 'secret_key', 'key', 'status', 'created_at', 'updated_at'],
            [
                [1, 'click', '21229', '8999', '24395', 'zGKbym182apdE', NULL, 1, _date_current(), _date_current()],
                [1, 'payme', null, '6242ced1257faf2854fd015c', NULL, NULL, 'Ehk4K0zpeOddofAZDBZ1W@ISzyhu4otc5IxS', 1, _date_current(), _date_current()],

                [2, 'click', '19667', '11623', '22507', 'vXsj86bxIlKr9f', NULL, 1, _date_current(), _date_current()],
                [2, 'payme', null, '624d763684f6e7534c9c46d0', NULL, NULL, 't7h5vRkBNq8?Br69cuRtmhZdzHEi0nRfr2gV', 1, _date_current(), _date_current()],

                [3, 'click', '21204', '8412', '22507', NULL, NULL, 1, _date_current(), _date_current()],
                [3, 'payme', null, '61263a070c26abd7a63a50fb', NULL, NULL, '', 1, _date_current(), _date_current()],

                [4, 'click', '73021', '39861', 'LX9xgL8gbYgaQC', 'vXsj86bxIlKr9f', NULL, 1, _date_current(), _date_current()],
                [4, 'payme', null, '61d52eff294a641eee22c627', NULL, NULL, NULL, 1, _date_current(), _date_current()],

                [5, 'click', '27456', '119', 'bwqHdRvE3zam', 'vXsj86bxIlKr9f', NULL, 1, _date_current(), _date_current()],
                [5, 'payme', null, '6218a7f8b7785447a0893d0d', NULL, NULL, NULL, 1, _date_current(), _date_current()],

            ]
        );

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%company_payment}}');
    }
}
