<?php

use backend\modules\policy\models\Company;
use backend\modules\policy\models\CompanyPayment;
use yii\db\Migration;

/**
 * Class m250725_091858_add_new_company_item
 */
class m250725_091858_add_new_company_item extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {

        $this->batchInsert(Company::tableName(),
            ['name', 'logo', 'base_url_api', 'base_url', 'login', 'password', 'token', 'login_from', 'password_from', 'token_from', 'rate', 'osgo_limit', 'status', 'created_at', 'updated_at'],
            [
                ['Kafolat', '/themes/v1/images/oson/partners/kafolat.svg', 'https://online.kafolat.uz/', 'https://kafolat.uz/', 'WEBPOLIS', 'teCiAc3hjhwt', '', '', '', '', 27, 0, 1, _date_current(), _date_current()],
            ]
        );


        $this->batchInsert(CompanyPayment::tableName(),
            ['company_id', 'type', 'service_id', 'merchant_id', 'merchant_user_id', 'secret_key', 'key', 'status', 'created_at', 'updated_at'],
            [
                [6, 'click', '21204', '8412', '22507', NULL, NULL, 1, _date_current(), _date_current()],
                [6, 'payme', null, '61263a070c26abd7a63a50fb', NULL, NULL, '', 1, _date_current(), _date_current()],

            ]
        );

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Qo'shilgan menu itemlarni o'chirish
        $this->delete(Company::tableName(), [
            'base_url_api' => ['https://online.kafolat.uz/',],
        ]);

        // Qo'shilgan menu itemlarni o'chirish
        $this->delete(CompanyPayment::tableName(), [
            'company_id' => Company::COMPANY_KAFOLAT,
        ]);

        return true;
    }

}
