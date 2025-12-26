<?php

namespace console\jobs;

use Yii;
use yii\base\BaseObject;
use yii\db\Expression;
use yii\queue\JobInterface;

class SyncOsgoJob extends BaseObject implements JobInterface
{
    public $policyOsgoId;

    public function execute($queue)
    {
        $db = Yii::$app->db;

        /** ============================
         *   1) OSAGO RECORD OLYAPMIZ
         *  ============================ */
        $null = new Expression('NULL');
        $osgo = (new \yii\db\Query())
            ->from('policy_osgo')
            ->where(['id' => $this->policyOsgoId])
            ->andWhere(['is not', 'vehicle_gov_number', $null])
            ->one();

        if (!$osgo) return;

        /** ============================
         *   2) OWNER SUBJECT UPSERT
         *  ============================ */

        $ownerPinfl = $this->cleanPinfl($osgo['owner_pinfl']);
        $ownerInn   = $this->cleanPinfl($osgo['owner_inn']);

        $ownerPinflInn = $this->selectPinflInn($ownerPinfl, $ownerInn);

        $fy = detectOwnerTypeSmart(
            $ownerPinfl,
            $ownerInn,
            $osgo['vehicle_gov_number']
        );

        $ownerFullName = $this->buildFullname(
            $osgo['owner_last_name'],
            $osgo['owner_first_name'],
            $osgo['owner_middle_name']
        );

        // Yuridik tashkilot (subject_type=1) uchun alohida logika
        if ($fy == 1) {
            // Yuridik uchun - faqat org_name, address kerak
            // first_name, last_name, middle_name, birthday, passport - NULL
            $orgName = trim($osgo['owner_orgname']);
            if (empty($orgName)) {
                $orgName = $ownerFullName; // Agar org_name bo'sh bo'lsa - ismlardan foydalanish
            }
            $insertData = [
                'pinfl_inn' => $ownerPinflInn,
                'subject_type' => 1,
                'first_name' => null,
                'last_name'  => null,
                'middle_name' => null,
                'birthday'  => null,
                'pass_sery' => null,
                'pass_num'  => null,
                'pass_issued_by' => null,
                'pass_issue_date' => null,
                'license_series' => null,
                'license_number' => null,
                'license_issue_date' => null,
                'address' => $osgo['owner_address'],
                'phone' => $osgo['app_phone'],
                'org_name' => $orgName,
                'updated_at' => time(),
                'created_at' => time(),
            ];
        } else {
            // Jismoniy shaxs (subject_type=0) uchun
            $insertData = [
                'pinfl_inn' => $ownerPinflInn,
                'subject_type' => 0,
                'first_name' => $osgo['owner_first_name'],
                'last_name'  => $osgo['owner_last_name'],
                'middle_name' => $osgo['owner_middle_name'],
                'birthday'  => $osgo['owner_birthday'],
                'pass_sery' => $osgo['owner_pass_sery'],
                'pass_num'  => $osgo['owner_pass_num'],
                'pass_issued_by' => $osgo['owner_pass_issued_by'],
                'pass_issue_date' => $osgo['owner_pass_issue_date'],
                'address' => $osgo['owner_address'],
                'phone' => $osgo['app_phone'],
                'org_name' => trim($osgo['owner_orgname']) ?: $ownerFullName,
                'updated_at' => time(),
                'created_at' => time(),
            ];
        }

        Yii::$app->db->createCommand()->upsert(
            'data_subject',
            $insertData,
            array_diff_key($insertData, ['pinfl_inn' => true, 'created_at' => true])
        )->execute();



        /** ============================
         *   3) IF APPLICANT != OWNER → ALohida SUBJECT YARATILADI
         *  ============================ */

        $appPinfl = $this->cleanPinfl($osgo['app_pinfl']);
        $appPassSer = $osgo['app_pass_sery'];
        $appPassNum = $osgo['app_pass_num'];

        $appIsDifferent =
            ($appPinfl && $appPinfl !== $ownerPinflInn) ||
            ($appPassSer && $appPassSer !== $osgo['owner_pass_sery']) ||
            ($appPassNum && $appPassNum !== $osgo['owner_pass_num']);

        if ($appIsDifferent) {

            $insertData = [

                'pinfl_inn' => $appPinfl ?: null,
                'subject_type' => 0,

                'first_name' => $osgo['app_first_name'],
                'last_name'  => $osgo['app_last_name'],
                'middle_name'=> $osgo['app_middle_name'],
                'birthday'   => $osgo['app_birthday'],

                'pass_sery' => $osgo['app_pass_sery'],
                'pass_num'  => $osgo['app_pass_num'],
                'pass_issued_by' => $osgo['app_pass_issued_by'],
                'pass_issue_date' => $osgo['app_pass_issue_date'],

                'address' => $osgo['app_address'],
                'phone' => $osgo['app_phone'],
                'org_name' => $this->buildFullname(
                    $osgo['app_last_name'],
                    $osgo['app_first_name'],
                    $osgo['app_middle_name']
                ),

                'updated_at' => time(),
                'created_at' => time(),

            ];

            $db->createCommand()->upsert(
                'data_subject',
                $insertData,
                array_diff_key($insertData, ['pinfl_inn' => true, 'created_at' => true])
            )->execute();
        }


        /** ============================
         *   4) VEHICLE UPSERT
         *  ============================ */

        $vehicleFy = detectOwnerTypeSmart(
            $ownerPinfl, $ownerInn, $osgo['vehicle_gov_number']
        );

        $insertData = [
            'vehicle_gov_number' => $osgo['vehicle_gov_number'],
            'tech_pass_series' => $osgo['tech_pass_series'],
            'tech_pass_number' => $osgo['tech_pass_number'],
            'tech_pass_issue_date' => $osgo['tech_pass_issue_date'],

            'vehicle_model_name' => $osgo['vehicle_model_name'],
            'vehicle_type_id' => $osgo['vehicle_type_id'],
            'vehicle_issue_year' => $osgo['vehicle_issue_year'],

            'vehicle_body_number' => $osgo['vehicle_body_number'],
            'vehicle_engine_number' => $osgo['vehicle_engine_number'],

            'territory_id' => $osgo['region_id'],
            'region_id' => $osgo['owner_region'],

            'owner_pinfl_inn' => $ownerPinflInn,
            'owner_orgname' => $ownerFullName,
            'owner_fy' => $vehicleFy,

            'updated_at' => time(),
            'created_at' => time(),

        ];

        $db->createCommand()->upsert(
            'data_vehicle',
            $insertData,
            array_diff_key($insertData, ['vehicle_gov_number' => true, 'created_at' => true])
        )->execute();


        /** ============================
         *   5) POLICY UPSERT
         *  ============================ */

        $policyId = null;
        if (!empty($osgo['policy_series']) && !empty($osgo['policy_number'])) {

            $insertData = [
                'policy_series' => $osgo['policy_series'],
                'policy_number' => $osgo['policy_number'],

                'start_date' => $osgo['start_date'],
                'end_date' => $osgo['end_date'],

                'applicant_name' => $osgo['applicant_name'] ?: $ownerFullName,
                'app_phone' => $osgo['app_phone'],

                'vehicle_gov_number' => $osgo['vehicle_gov_number'],
                'owner_pinfl_inn' => $ownerPinflInn,

                'drivers_count' => $osgo['drivers_count'],
                'driver_limit_id' => $osgo['driver_limit_id'],

                'region_id' => $osgo['region_id'] ?: null,
                'updated_at' => time(),
                'created_at' => time(),

            ];

            $db->createCommand()->upsert(
                'data_policy',
                $insertData,
                array_diff_key($insertData, ['policy_series' => true, 'policy_number' => true, 'created_at' => true])
            )->execute();

            /** ============================
             *   6) POLICY_ID OLYAMIZ
             *  ============================ */

            $policy = (new \yii\db\Query())
                ->from('data_policy')
                ->where([
                    'policy_series' => $osgo['policy_series'],
                    'policy_number' => $osgo['policy_number']
                ])
                ->one();

            if (!$policy) {
                return; // ERROR — policy bo‘lmasa driverlarni yozmaymiz
            }

            $policyId = $policy['id'];

        }


        /** ============================
         *   7) DRIVERS → SUBJECT + POLICY_DRIVER
         *  ============================ */

        $drivers = (new \yii\db\Query())
            ->from('policy_osgo_driver')
            ->where(['policy_osgo_id' => $osgo['id']])
            ->all();

        foreach ($drivers as $drv) {

            $drvPinfl = $this->cleanPinfl($drv['pinfl']);

            $insertData = [
                'pinfl_inn' => $drvPinfl,
                'subject_type' => 0,

                'first_name' => $drv['first_name'],
                'last_name'  => $drv['last_name'],
                'middle_name'=> $drv['middle_name'],
                'birthday'   => $drv['birthday'],

                'pass_sery' => $drv['pass_sery'],
                'pass_num'  => $drv['pass_num'],

                'license_series' => $drv['license_series'],
                'license_number' => $drv['license_number'],
                'license_issue_date' => $drv['license_issue_date'],

                'org_name' => $this->buildFullname(
                    $drv['last_name'],
                    $drv['first_name'],
                    $drv['middle_name']
                ),

                'updated_at' => time(),
                'created_at' => time(),

            ];

            if (!empty($drv['pass_issued_by'])) {
                $insertData['pass_issued_by'] = $drv['pass_issued_by'];
            }

            if (!empty($drv['pass_issue_date'])) {
                $insertData['pass_issue_date'] = $drv['pass_issue_date'];
            }

            // driver → SUBJECT
            $db->createCommand()->upsert(
                'data_subject',
                $insertData,
                array_diff_key($insertData, ['pinfl_inn' => true, 'created_at' => true])
            )->execute();


            /** ============================
             *   6) SUBJECT_ID OLYAMIZ
             *  ============================ */

            $subject = (new \yii\db\Query())
                ->from('data_subject')
                ->where([
                    'pinfl_inn' => $drvPinfl,
                ])
                ->one();

            if (!$subject) {
                continue; // ERROR — subject bo‘lmasa driverlarni yozmaymiz
            }

            $subjectId = $subject['id'];

            if (!empty($policyId) && $subjectId) {

                // driver → POLICY_DRIVER MAPPING

                $insertData = [

                    'policy_id' => $policyId,
                    'subject_id' => $subjectId,

                    'created_at' => time(),

                ];

                $db->createCommand()->upsert(
                    'data_policy_driver',
                    $insertData,
                    false
                )->execute();
            }
        }

    }


    /* Helpers */
    private function cleanPinfl($v) {
        $v = preg_replace('/\D/', '', (string)$v);
        return $v ?: null;
    }

    private function selectPinflInn($pinfl, $inn) {
        if ($pinfl && strlen($pinfl) === 14) return $pinfl;
        if ($inn) return $inn;
        return null;
    }

    private function buildFullname($last,$first,$mid){
        return trim(implode(' ', array_filter([$last,$first,$mid])));
    }

}
