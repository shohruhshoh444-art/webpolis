<?php

use backend\modules\policy\models\Company;
use backend\modules\policy\models\CompanyPayment;
use yii\db\Migration;

/**
 * Class m250804_100415_add_new_company_item_semurg
 */
class m250804_100415_add_new_company_item_semurg extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {

        $this->batchInsert(Company::tableName(),
            ['name', 'logo', 'base_url_api', 'base_url', 'login', 'password', 'token', 'login_from', 'password_from', 'token_from', 'rate', 'osgo_limit', 'status', 'created_at', 'updated_at'],
            [
                ['SEMURG INSURANCE', '/themes/v1/images/oson/partners/logo-semurg.svg', 'https://semurgins.uz/', 'https://www.semurginsurance.uz/', 'WEBPOLIS', 'Xiuc074fC9Mc', '', '', '', '', 27, 0, 0, _date_current(), _date_current()],
            ]
        );


        $this->batchInsert(CompanyPayment::tableName(),
            ['company_id', 'type', 'service_id', 'merchant_id', 'merchant_user_id', 'secret_key', 'key', 'status', 'created_at', 'updated_at'],
            [
                [7, 'click', '25436', '13521', NULL, NULL, NULL, 1, _date_current(), _date_current()],
                [7, 'payme', null, '621ca91eb2aae40cc9d7969e', NULL, NULL, '', 1, _date_current(), _date_current()],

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
            'base_url_api' => ['https://semurgins.uz/',],
        ]);

        // Qo'shilgan menu itemlarni o'chirish
        $this->delete(CompanyPayment::tableName(), [
            'company_id' => Company::COMPANY_SEMURG,
        ]);

        return true;
    }

}
