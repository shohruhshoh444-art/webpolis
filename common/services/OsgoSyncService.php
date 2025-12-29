<?php

namespace common\services;

use Yii;
use yii\base\Component;
use yii\db\Query;
use backend\modules\policy\models\Provider;
use backend\modules\policy\models\PolicyOsgo;

class OsgoSyncService extends Component
{
    /**
     * Asosiy metod:
     * 1. Localdan qidiradi (Series + Number).
     * 2. Topilmasa API dan oladi.
     * 3. API ma'lumotlarini data_* jadvallarga to'liq yozadi.
     * 4. PolicyOsgo modeliga yuklab qaytaradi.
     */
    public function getPolicyData($series, $number, $vehicleNumber = null)
    {
        // 1. Local bazadan qidirish
        $localData = $this->findLocalData($series, $number);

        // Agar localda bo'lsa
        if ($localData) {
            // Agar mashina raqami so'ralgan bo'lsa, solishtiramiz
            if ($vehicleNumber) {
                $localGov = $this->cleanStr($localData['vehicle_gov_number']);
                $reqGov = $this->cleanStr($vehicleNumber);

                if ($localGov === $reqGov) {
                    return $this->loadPolicyOsgoFromData($localData);
                }
                // Raqam to'g'ri kelmasa, demak API dan yangilash kerak
            } else {
                return $this->loadPolicyOsgoFromData($localData);
            }
        }

        // 2. API dan olish
        $provider = new Provider();
        $apiJson = $provider->getPolicyFullData($series, $number, $vehicleNumber);

        if (empty($apiJson) || empty($apiJson['result'])) {
            return null;
        }

        // 3. Bazaga yozish (Transaction bilan)
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $this->saveApiDataToLocalTables($apiJson['result'], $series, $number);
            $transaction->commit();
        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error("Osgo Sync Error: " . $e->getMessage());
            throw $e;
        }

        // 4. Qayta o'qish va qaytarish
        $newLocalData = $this->findLocalData($series, $number);
        return $this->loadPolicyOsgoFromData($newLocalData);
    }

    /**
     * Local bazadan (data_policy + joins) ma'lumot olish
     */
    private function findLocalData($series, $number)
    {
        return (new Query())
            ->select([
                'p.*',
                // Owner (Subject)
                'owner_orgname' => 's.org_name',
                'owner_pinfl' => 's.pinfl_inn',
                'owner_pass_sery' => 's.pass_sery',
                'owner_pass_num' => 's.pass_num',
                'owner_first_name' => 's.first_name',
                'owner_last_name' => 's.last_name',
                'owner_middle_name' => 's.middle_name',
                'owner_birthday' => 's.birthday',
                'owner_fy' => 's.subject_type',
                'owner_region' => 'v.region_id',
                'owner_district' => 's.district_id',
                'owner_address' => 's.address',
                'owner_phone' => 's.phone',
                // Applicant
                'app_pinfl' => 's.pinfl_inn',
                'app_pass_sery' => 's.pass_sery',
                'app_pass_num' => 's.pass_num',
                'app_first_name' => 's.first_name',
                'app_last_name' => 's.last_name',
                'app_middle_name' => 's.middle_name',
                'app_birthday' => 's.birthday',
                'app_region' => 's.region_id',
                'app_district' => 's.district_id',
                'app_address' => 's.address',
                'app_phone' => 's.phone',
                // Vehicle
                'territory_id' => 'v.territory_id',
                'vehicle_model' => 'v.vehicle_model_name',
                'vehicle_gov' => 'v.vehicle_gov_number',
                'vehicle_body_number' => 'v.vehicle_body_number',
                'vehicle_engine_number' => 'v.vehicle_engine_number',
                'tech_passport_series' => 'v.tech_pass_series',
                'tech_passport_number' => 'v.tech_pass_number',
                'tech_pass_issue_date' => 'v.tech_pass_issue_date',
                'vehicle_issue_year' => 'v.vehicle_issue_year',
            ])
            ->from(['p' => 'data_policy'])
            // SIZNING TALABINGIZ: Bog'lanish string ustunlar orqali (not ID)
            ->leftJoin(['s' => 'data_subject'], 'p.owner_pinfl_inn = s.pinfl_inn')
            ->leftJoin(['v' => 'data_vehicle'], 'p.vehicle_gov_number = v.vehicle_gov_number')
            ->where(['p.policy_series' => $series, 'p.policy_number' => $number])
            ->one();
    }

    /**
     * API JSON ni jadvallarga tarqatib yozish
     */
    private function saveApiDataToLocalTables($data, $series = null, $number = null)
    {
        $db = Yii::$app->db;

        $vehObj = $data['vehicle'] ?? [];
        $vehGovNumber = $vehObj['govNumber'] ?? null;

        $vehicle_region_id = null;
        $vehicle_territory_id = null;
        if ($vehGovNumber) {
            $prefix = extractPrefix($vehGovNumber);
            $map = getRegionTerritoryByPrefix($prefix);
            if ($map) {
                $vehicle_region_id = $map['region_id'];
                $vehicle_territory_id = $map['territory_id'];
            }
        }

        // ---------------------------------------------------------
        // 1. OWNER (Subject) ni saqlash
        // ---------------------------------------------------------
        $ownerObj = $data['owner'] ?? [];
        $ownerPerson = $ownerObj['person'] ?? [];
        $ownerPass = $ownerPerson['passportData'] ?? [];

        $ownerPinfl = $this->getPinflOrInn($ownerPass);
        $ownerName = $this->composeName($ownerPerson['fullName'] ?? []);

        // Owner Type (Fizik/Yuridik) aniqlash
        $ownerType = (isset($ownerPass['pinfl']) && strlen($ownerPass['pinfl']) == 14) ? 0 : 1;

        if ($ownerPinfl) {
            $db->createCommand()->upsert('data_subject', [
                'pinfl_inn' => $ownerPinfl,
                'subject_type' => $ownerType,
                'org_name' => $ownerName, // Asosiy ism ustuni (agar migrationda bo'lsa)
                // Migration bo'yicha bo'laklangan ismlar:
                'first_name' => $ownerPerson['fullName']['firstname'] ?? null,
                'last_name' => $ownerPerson['fullName']['lastname'] ?? null,
                'middle_name' => $ownerPerson['fullName']['middlename'] ?? null,

                'pass_sery' => $ownerPass['seria'] ?? null,
                'pass_num' => $ownerPass['number'] ?? null,
                'pass_issued_by' => $ownerPass['issuedBy'] ?? null, // JSON da bo'lsa
                'pass_issue_date' => $ownerPass['issueDate'] ?? null, // JSON da bo'lsa
                'birthday' => $ownerPerson['birthDate'] ?? null,

                'address' => $ownerObj['address'] ?? null,
                'phone' => $ownerObj['phone'] ?? null, // Agar JSON da kelsa

                'region_id' => $vehicle_region_id ?? null,
                'district_id' => $ownerPerson['districtId'] ?? null,

                'updated_at' => time(),
            ], [
                // Update bo'lganda nimalar yangilansin
                'org_name' => $ownerName,
                'region_id' => $vehicle_region_id ?? null,
                'district_id' => $ownerPerson['districtId'] ?? null,

                'address' => $ownerObj['address'] ?? null,
                'updated_at' => time()
            ])->execute();
        }

        // ---------------------------------------------------------
        // 1. APPLICANT (Subject) ni saqlash
        // ---------------------------------------------------------
        $applicantObj = $data['applicant'] ?? [];
        $applicantPerson = $applicantObj['person'] ?? [];
        $applicantPass = $applicantPerson['passportData'] ?? [];

        $applicantPinfl = $this->getPinflOrInn($applicantPass);
        $applicantName = $this->composeName($applicantPerson['fullName'] ?? []);

        // Owner Type (Fizik/Yuridik) aniqlash
        $applicantType = (isset($applicantPass['pinfl']) && strlen($applicantPass['pinfl']) == 14) ? 0 : 1;

        if ($applicantPinfl) {
            $db->createCommand()->upsert('data_subject', [
                'pinfl_inn' => $applicantPinfl,
                'subject_type' => $applicantType,
                'org_name' => $applicantName, // Asosiy ism ustuni (agar migrationda bo'lsa)
                // Migration bo'yicha bo'laklangan ismlar:
                'first_name' => $applicantPerson['fullName']['firstname'] ?? null,
                'last_name' => $applicantPerson['fullName']['lastname'] ?? null,
                'middle_name' => $applicantPerson['fullName']['middlename'] ?? null,

                'pass_sery' => $applicantPass['seria'] ?? null,
                'pass_num' => $applicantPass['number'] ?? null,
                'pass_issued_by' => $applicantPass['issuedBy'] ?? null, // JSON da bo'lsa
                'pass_issue_date' => $applicantPass['issueDate'] ?? null, // JSON da bo'lsa
                'birthday' => $applicantPerson['birthDate'] ?? null,

                'address' => $applicantObj['address'] ?? null,
                'phone' => $applicantObj['phone'] ?? null, // Agar JSON da kelsa

                'region_id' => $applicantPerson['regionId'] ?? null,
                'district_id' => $applicantPerson['districtId'] ?? null,

                'updated_at' => time(),
            ], [
                // Update bo'lganda nimalar yangilansin
                'region_id' => $applicantPerson['regionId'] ?? null,
                'district_id' => $applicantPerson['districtId'] ?? null,

                'org_name' => $applicantName,
                'address' => $applicantObj['address'] ?? null,
                'updated_at' => time()
            ])->execute();
        }

        // ---------------------------------------------------------
        // 2. VEHICLE ni saqlash
        // ---------------------------------------------------------
        $techPass = $vehObj['techPassport'] ?? [];

        if ($vehGovNumber) {

            $fy = detectOwnerTypeSmart(
                $ownerPinfl,
                '',
                $vehGovNumber
            );

            $prefix = extractPrefix($vehGovNumber);
            $map = getRegionTerritoryByPrefix($prefix);
            if ($map) {
                $vehicle_region_id = $map['region_id'];
                $vehicle_territory_id = $map['territory_id'];
            } else {
                $vehicle_region_id = null;
                $vehicle_territory_id = null;
            }

            $db->createCommand()->upsert('data_vehicle', [
                'territory_id' => $vehicle_territory_id ?? null,
                'vehicle_gov_number' => $vehGovNumber,
                'owner_pinfl_inn' => $ownerPinfl, // Denormalized link
                'owner_orgname' => $ownerName, // Denormalized link
                'owner_fy' => $fy, // Denormalized $fy

                'vehicle_model_name' => $vehObj['modelCustomName'] ?? null,
                'vehicle_marka_id' => $vehObj['markaId'] ?? null, // Agar mappingsiz id kelsa
                'vehicle_type_id' => $vehObj['typeId'] ?? null,

                'vehicle_issue_year' => $vehObj['issueYear'] ?? null,
                'vehicle_body_number' => $vehObj['bodyNumber'] ?? null,
                'vehicle_engine_number' => $vehObj['engineNumber'] ?? null,
                'vehicle_owner_type' => $fy,

                'tech_pass_series' => $techPass['seria'] ?? null,
                'tech_pass_number' => $techPass['number'] ?? null,

                'region_id' => $vehicle_region_id ?? null,
                'district_id' => $vehObj['districtId'] ?? null,

                'updated_at' => time(),
            ], [
                'territory_id' => $vehicle_territory_id ?? null,
                'tech_pass_series' => $techPass['seria'] ?? null,
                'tech_pass_number' => $techPass['number'] ?? null,

                'region_id' => $vehicle_region_id ?? null,
                'district_id' => $vehObj['districtId'] ?? null,

                'vehicle_model_name' => $vehObj['modelCustomName'] ?? null,
                'vehicle_body_number' => $vehObj['bodyNumber'] ?? null,
                'vehicle_engine_number' => $vehObj['engineNumber'] ?? null,
                'updated_at' => time()
            ])->execute();
        }

        // ---------------------------------------------------------
        // 3. POLICY (data_policy) ni saqlash
        // ---------------------------------------------------------
        $polObj = $data['details'] ?? [];
        $polCost = $data['cost'] ?? [];
        $appObj = $data['applicant'] ?? [];

        if ($series && $number) {
            $db->createCommand()->upsert('data_policy', [
                'policy_series' => $series,
                'policy_number' => $number,

                // MUHIM: Siz aytgandek STRING orqali bog'laymiz
                'owner_pinfl_inn' => $ownerPinfl,
                'vehicle_gov_number' => $vehGovNumber,

                'start_date' => $polObj['startDate'] ?? null,
                'end_date' => $polObj['endDate'] ?? null,
//                'status' => $polObj['statusId'] ?? 1, // StatusID

                'applicant_name' => $this->composeName($appObj['person']['fullName'] ?? []),
                'app_phone' => $appObj['phone'] ?? null, // Agar applicant telefoni bo'lsa

                'drivers_count' => count($data['drivers'] ?? []),
                'driver_limit_id' => ($polObj['endDate']) ? 1 : 0, // Mantiqqa qarab (Cheklanmagan = 0)

                'region_id' => $polCost['useTerritoryId'] ?? null,
                'updated_at' => time(),
            ], [
//                'status' => $polObj['statusId'] ?? 1,
                'updated_at' => time()
            ])->execute();
        }

        // ---------------------------------------------------------
        // 4. DRIVERS ni saqlash
        // ---------------------------------------------------------
        // Driverlarni bog'lash uchun Policy ID kerak (Migrationda data_policy_driver.policy_id BIGINT deb ko'rsatilgan)
        $policyId = (new Query())->select('id')->from('data_policy')
            ->where(['policy_series' => $series, 'policy_number' => $number])
            ->scalar();

        if ($policyId && !empty($data['drivers'])) {
            foreach ($data['drivers'] as $drv) {
                $drvPass = $drv['passportData'] ?? [];
                $drvPinfl = $this->getPinflOrInn($drvPass);

                if (!$drvPinfl) continue;

                // 4.1 Driverni Subjectga yozish
                $drvName = $this->composeName($drv['fullName'] ?? []);

                $db->createCommand()->upsert('data_subject', [
                    'pinfl_inn' => $drvPinfl,
                    'subject_type' => 0, // Haydovchi har doim shaxs
                    'org_name' => $drvName,
                    'first_name' => $drv['fullName']['firstname'] ?? null,
                    'last_name' => $drv['fullName']['lastname'] ?? null,
                    'middle_name' => $drv['fullName']['middlename'] ?? null,

                    'pass_sery' => $drvPass['seria'] ?? null,
                    'pass_num' => $drvPass['number'] ?? null,
                    'birthday' => $drv['birthDate'] ?? null,

                    'license_series' => $drv['licenseSeria'] ?? null,
                    'license_number' => $drv['licenseNumber'] ?? null,
                    'license_issue_date' => $drv['birthDate'] ?? null,

                    // Litsenziya ma'lumotlarini subjectga qo'shish kerak bo'lsa (lekin migrationda ko'rmadim)
                    // Agar kerak bo'lsa data_subject ga ustun qo'shish kerak

                    'updated_at' => time(),
                ], ['updated_at' => time()])->execute();

                // 4.2 Driver ID sini olish
                $drvSubjectId = (new Query())->select('id')->from('data_subject')
                    ->where(['pinfl_inn' => $drvPinfl])->scalar();

                // 4.3 Policy va Driverni bog'lash
                // Migration: data_policy_driver (policy_id [int], subject_id [int])
                if ($drvSubjectId) {
                    $db->createCommand()->upsert('data_policy_driver', [
                        'policy_id' => $policyId,
                        'subject_id' => $drvSubjectId,
                        'created_at' => time()
                    ], [
                        'subject_id' => $drvSubjectId // Update conflict target
                    ])->execute();
                }
            }
        }
    }

    /**
     * Local Array ma'lumotini PolicyOsgo modeliga yuklash
     */
    private function loadPolicyOsgoFromData($data)
    {
        if (!$data) return null;

        $model = new PolicyOsgo(['scenario' => PolicyOsgo::SCENARIO_SITE_POLICY_MANUAL]);
        $model->_loadDefaultValues();

        // Owner ma'lumotlari
        $model->owner_pinfl = $data['owner_pinfl'];
        $model->owner_inn = (strlen($data['owner_pinfl']) < 14) ? $data['owner_pinfl'] : null;
        $model->owner_orgname = $data['owner_orgname'];
        $model->owner_first_name = $data['owner_first_name'];
        $model->owner_last_name = $data['owner_last_name'];
        $model->owner_middle_name = $data['owner_middle_name'];
        $model->owner_pass_sery = $data['owner_pass_sery'];
        $model->owner_pass_num = $data['owner_pass_num'];
        $model->owner_birthday = !empty($data['owner_birthday']) ? date('d.m.Y', strtotime($data['owner_birthday'])) : _getBirthdayFromPinfl($data['owner_pinfl']);
        $model->owner_address = $data['owner_address'];
        $model->owner_region = $data['owner_region'];
        $model->owner_district = $data['owner_district'];
        $model->driver_limit_id = $data['driver_limit_id'] ? PolicyOsgo::DRIVER_LIMITED : PolicyOsgo::DRIVER_UNLIMITED;
        $model->region_id = $data['territory_id'];

        // Applicant ma'lumotlari
        $model->app_first_name = $data['app_first_name'];
        $model->app_last_name = $data['app_last_name'];
        $model->app_middle_name = $data['app_middle_name'];
        $model->app_pass_sery = $data['app_pass_sery'];
        $model->app_pass_num = $data['app_pass_num'];
        $model->app_birthday = !empty($data['app_birthday']) ? date('d.m.Y', strtotime($data['app_birthday'])) : null;
        $model->app_pinfl = $data['app_pinfl'];
        $model->app_region = $data['app_region'];
        $model->app_district = $data['app_district'];
        $model->app_address = $data['app_address'];

        // Vehicle ma'lumotlari
        $model->vehicle_gov_number = $data['vehicle_gov_number'];
        $model->vehicle_model_name = $data['vehicle_model'];
        $model->vehicle_body_number = $data['vehicle_body_number'];
        $model->vehicle_engine_number = $data['vehicle_engine_number'];
        $model->tech_pass_series = $data['tech_passport_series'];
        $model->tech_pass_number = $data['tech_passport_number'];
        $model->tech_pass_issue_date = !empty($data['tech_pass_issue_date']) ? date('d.m.Y', strtotime($data['tech_pass_issue_date'])) : null;
        $model->vehicle_issue_year = $data['vehicle_issue_year'];

        // Driverlarni alohida tortib olamiz
        $drivers = (new Query())
            ->select([
                's.org_name as fullName', 's.first_name', 's.last_name', 's.middle_name', 's.pinfl_inn', 's.pass_sery', 's.pass_num',
                's.birthday', 's.license_series', 's.license_number', 's.license_issue_date' // Agar migrationda bo'lsa
            ])
            ->from(['pd' => 'data_policy_driver'])
            ->innerJoin(['s' => 'data_subject'], 'pd.subject_id = s.id')
            ->where(['pd.policy_id' => $data['id']])
            ->all();

        // View uchun kerakli formatda
        $model->driversArray = $drivers;

        return $model;
    }

    /* ================= HELPERS ================= */

    private function getPinflOrInn($passportData) {
        $pinfl = $passportData['pinfl'] ?? null;
        $inn = $passportData['inn'] ?? null;
        if (!empty($pinfl) && strlen((string)$pinfl) > 5) return $pinfl;
        return $inn;
    }

    private function composeName($fullNameObj) {
        if (is_array($fullNameObj)) {
            $f = $fullNameObj['firstname'] ?? '';
            $l = $fullNameObj['lastname'] ?? '';
            $m = $fullNameObj['middlename'] ?? '';
            return trim("$l $f $m");
        }
        return $fullNameObj;
    }

    private function cleanStr($str) {
        return preg_replace('/[^a-zA-Z0-9]/', '', strtoupper((string)$str));
    }
}