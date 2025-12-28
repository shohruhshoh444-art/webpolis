<?php

use backend\modules\policy\models\Company;
use backend\modules\policy\models\CompanyPayment;
use yii\db\Migration;

class m251227_142204_add_new_company_item extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        if ($this->db->driverName == 'pgsql') {
            $count = 8;
            $sqlSequence = "SELECT setval('public.company_id_seq', {$count}, true);";
            $commandSequence = Yii::$app->db->createCommand($sqlSequence);
            $commandSequence->execute();
        }

        $this->batchInsert(Company::tableName(),
            ['name', 'logo', 'base_url_api', 'base_url', 'login', 'password', 'token', 'login_from', 'password_from', 'token_from', 'rate', 'osgo_limit', 'status', 'created_at', 'updated_at'],
            [
                ['GROSS', '/themes/v1/images/oson/partners/gross.svg', 'https://api-test.gross.uz/api/', 'https://gross.uz/ru/', '+998919424343', 'Nuttertools1122', null, '', '', '', 27, 1, -1, _date_current(), _date_current()],
            ]
        );


        $this->batchInsert(CompanyPayment::tableName(),
            ['company_id', 'type', 'service_id', 'merchant_id', 'merchant_user_id', 'secret_key', 'key', 'status', 'created_at', 'updated_at'],
            [
                [Company::COMPANY_GROSS, 'click', '24605', '7258', '27510', NULL, NULL, 1, _date_current(), _date_current()],
                [Company::COMPANY_GROSS, 'payme', null, '60f562e9d27f1c4a310a1d34', NULL, NULL, '', 1, _date_current(), _date_current()],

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
            'id' => [Company::COMPANY_GROSS,],
        ]);

        // Qo'shilgan menu itemlarni o'chirish
        $this->delete(CompanyPayment::tableName(), [
            'company_id' => Company::COMPANY_GROSS,
        ]);

    }

}
