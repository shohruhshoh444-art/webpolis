<?php

use backend\modules\policy\models\Company;
use backend\modules\policy\models\CompanyPayment;
use yii\db\Migration;

/**
 * Class m251102_174658_add_new_company_item
 */
class m251102_174658_add_new_company_item extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {

        $this->batchInsert(Company::tableName(),
            ['name', 'logo', 'base_url_api', 'base_url', 'login', 'password', 'token', 'login_from', 'password_from', 'token_from', 'rate', 'osgo_limit', 'status', 'created_at', 'updated_at'],
            [
                ['EUROASIA Insurance', '/themes/v1/images/oson/partners/eai_logo.svg', 'https://erp.eai.uz/api/', 'https://eai.uz/oz/', null, null, 'P57xG7u4Ns53Mf7TKxSOKSVv0kiLsC', '', '', '', 27, 1, 0, _date_current(), _date_current()],
            ]
        );


        $this->batchInsert(CompanyPayment::tableName(),
            ['company_id', 'type', 'service_id', 'merchant_id', 'merchant_user_id', 'secret_key', 'key', 'status', 'created_at', 'updated_at'],
            [
                [8, 'click', '73438', '9395', NULL, NULL, NULL, 1, _date_current(), _date_current()],
                [8, 'payme', null, '682acc6c2c3dd8d80ba11ea6', NULL, NULL, '', 1, _date_current(), _date_current()],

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
            'base_url_api' => ['https://erp.eai.uz/api/',],
        ]);

        // Qo'shilgan menu itemlarni o'chirish
        $this->delete(CompanyPayment::tableName(), [
            'company_id' => Company::COMPANY_EUROASIA,
        ]);

    }

}
