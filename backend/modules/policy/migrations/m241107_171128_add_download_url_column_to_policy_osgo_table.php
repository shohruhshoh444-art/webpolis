<?php
namespace backend\modules\policy\migrations;

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%policy_osgo}}`.
 */
class m241107_171128_add_download_url_column_to_policy_osgo_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('policy_osgo', 'download_url', $this->string());
        $this->addColumn('policy_travel', 'download_url', $this->string());
//        $this->addColumn('policy_kasko', 'download_url', $this->string());
        $this->addColumn('policy_accident', 'download_url', $this->string());

        $this->addColumn('policy_osgo', 'license_seria', $this->string());
        $this->addColumn('policy_osgo', 'license_number', $this->string());
        $this->addColumn('policy_osgo', 'license_begindate', $this->string());
        $this->addColumn('policy_osgo', 'license_enddate', $this->string());
        $this->addColumn('policy_osgo', 'license_typecode', $this->string());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('policy_osgo', 'download_url');
        $this->dropColumn('policy_travel', 'download_url');
//        $this->dropColumn('policy_kasko', 'download_url');
        $this->dropColumn('policy_accident', 'download_url');

        $this->dropColumn('policy_osgo', 'license_seria');
        $this->dropColumn('policy_osgo', 'license_number');
        $this->dropColumn('policy_osgo', 'license_begindate');
        $this->dropColumn('policy_osgo', 'license_enddate');
        $this->dropColumn('policy_osgo', 'license_typecode');
    }
}
