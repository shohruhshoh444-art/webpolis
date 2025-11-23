<?php

namespace common\tests\unit\jobs;

use Yii;
use yii\db\Query;
use common\jobs\SyncOsgoJob;

class SyncOsgoJobTest extends \Codeception\Test\Unit
{
    protected function _before()
    {
        Yii::$app->db->createCommand()->truncateTable('policy_osgo_driver')->execute();
        Yii::$app->db->createCommand()->truncateTable('policy_osgo')->execute();

        Yii::$app->db->createCommand()->truncateTable('data_policy_driver')->execute();
        Yii::$app->db->createCommand()->truncateTable('data_policy')->execute();
        Yii::$app->db->createCommand()->truncateTable('data_vehicle')->execute();
        Yii::$app->db->createCommand()->truncateTable('data_subject')->execute();
    }

    public function testSyncOsgoJobFullFlow()
    {
        /** ---------------------------------------
         * 1) SAMPLE OSAGO RECORD INSERT
         * ---------------------------------------*/
        Yii::$app->db->createCommand()->insert('policy_osgo', [
            'id' => 1,
            'policy_series' => 'EMIL',
            'policy_number' => '123456',

            // OWNER
            'owner_first_name' => 'Akmal',
            'owner_last_name'  => 'Tursunov',
            'owner_middle_name'=> 'Olimovich',
            'owner_pinfl' => '30504800000000',
            'owner_inn'   => null,

            'owner_pass_sery' => 'AA',
            'owner_pass_num'  => '1234567',
            'owner_pass_issued_by' => 'MXX',
            'owner_pass_issue_date' => '2020-01-01',

            // APPLICANT (farqli)
            'app_first_name' => 'Jasur',
            'app_last_name'  => 'Qodirov',
            'app_middle_name'=> 'Sirojiddinovich',
            'app_pinfl' => '30504800000011',
            'app_pass_sery' => 'AB',
            'app_pass_num'  => '7654321',
            'app_pass_issued_by' => 'IIB',
            'app_pass_issue_date' => '2021-01-01',
            'app_phone' => '+998900000000',

            // VEHICLE
            'vehicle_gov_number' => '10A123BC',
            'tech_pass_series' => 'AAF',
            'tech_pass_number' => '654321',
            'tech_pass_issue_date' => '2019-06-01',
            'vehicle_model_name' => 'Nexia',
            'vehicle_type_id' => 1,
            'vehicle_issue_year' => 2018,
            'vehicle_body_number' => 'XWB123456',
            'vehicle_engine_number' => 'ENG998877',

            'start_date' => '2024-01-01',
            'end_date'   => '2024-12-31',
            'drivers_count' => 1,
            'driver_limit_id' => 0,
            'region_id' => 10,
        ])->execute();


        /** ---------------------------------------
         * 2) DRIVER INSERT
         * ---------------------------------------*/
        Yii::$app->db->createCommand()->insert('policy_osgo_driver', [
            'policy_osgo_id' => 1,
            'first_name' => 'Sardor',
            'last_name'  => 'Aliyev',
            'middle_name'=> 'Boqiyevich',
            'birthday' => '1990-01-01',
            'pinfl' => '30504811112223',
            'pass_sery' => 'AD',
            'pass_num'  => '1111111',
            'license_series' => 'AB',
            'license_number' => '999999',
            'license_issue_date' => '2022-05-01',
        ])->execute();


        /** ---------------------------------------
         * 3) RUN JOB
         * ---------------------------------------*/
        $job = new SyncOsgoJob(['policyOsgoId' => 1]);
        $job->execute(null);


        /** ---------------------------------------
         * 4) ASSERT OWNER SUBJECT CREATED
         * ---------------------------------------*/
        $owner = (new Query())
            ->from('data_subject')
            ->where(['pinfl_inn' => '30504800000000'])
            ->one();

        $this->assertNotEmpty($owner);
        $this->assertEquals('Akmal', $owner['first_name']);
        $this->assertEquals('Tursunov', $owner['last_name']);


        /** ---------------------------------------
         * 5) ASSERT APPLICANT SUBJECT CREATED
         * ---------------------------------------*/
        $applicant = (new Query())
            ->from('data_subject')
            ->where(['pinfl_inn' => '30504800000011'])
            ->one();

        $this->assertNotEmpty($applicant);
        $this->assertEquals('Jasur', $applicant['first_name']);


        /** ---------------------------------------
         * 6) ASSERT VEHICLE CREATED
         * ---------------------------------------*/
        $vehicle = (new Query())
            ->from('data_vehicle')
            ->where(['vehicle_gov_number' => '10A123BC'])
            ->one();

        $this->assertNotEmpty($vehicle);
        $this->assertEquals('Nexia', $vehicle['vehicle_model_name']);
        $this->assertEquals('30504800000000', $vehicle['owner_pinfl_inn']);


        /** ---------------------------------------
         * 7) ASSERT POLICY CREATED
         * ---------------------------------------*/
        $policy = (new Query())
            ->from('data_policy')
            ->where([
                'policy_series' => 'EMIL',
                'policy_number' => '123456'
            ])
            ->one();

        $this->assertNotEmpty($policy);
        $this->assertEquals('10A123BC', $policy['vehicle_gov_number']);


        /** ---------------------------------------
         * 8) ASSERT DRIVER SUBJECT CREATED
         * ---------------------------------------*/
        $driver = (new Query())
            ->from('data_subject')
            ->where(['pinfl_inn' => '30504811112223'])
            ->one();

        $this->assertNotEmpty($driver);
        $this->assertEquals('Sardor', $driver['first_name']);


        /** ---------------------------------------
         * 9) ASSERT POLICY_DRIVER LINK CREATED
         * ---------------------------------------*/
        $policyDriver = (new Query())
            ->from('data_policy_driver')
            ->where([
                'policy_id' => $policy['id'],
                'subject_id' => '30504811112223'
            ])
            ->one();

        $this->assertNotEmpty($policyDriver);
    }
}
