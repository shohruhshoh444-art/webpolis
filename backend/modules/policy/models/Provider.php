<?php

namespace backend\modules\policy\models;

use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\dto\myinsurance\MyinsuranceDriverSummaryData;
use backend\modules\policy\dto\myinsurance\MyinsurancePensionerData;
use backend\modules\policy\dto\myinsurance\MyinsuranceProvidedDiscountsData;
use backend\modules\policy\dto\myinsurance\MyinsuranceVehicleData;

use backend\modules\policy\dto\myinsurance\MyinsuranceDriverLicenseData;
use common\components\IntegrationNotifier;
use common\components\Utils;
use backend\modules\policy\dto\myinsurance\MyinsurancePassportBirthDateData;
use DateTime;
use Error;
use Exception;
use Yii;
use yii\web\BadRequestHttpException;

class Provider
{
    const ENABLE_CALCULATE_INS_KS = true;
    const DEFAULT_OWNER_IS_PENSIONER = 1;

    public static function apiErrorCodes()
    {
        return [401, 403, 422, 503];
    }

    public static function setMyinsuranceBase(HandBookIns $handbookService, $methodUrl = null)
    {
        $handbookService->setBaseUrl(EBASE_URL_MYINSURANCE);
        $handbookService->setLogin(Yii::$app->params["myinsurance_api_username"]);
        $handbookService->setPassword(Yii::$app->params["myinsurance_api_password"]);
        $handbookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        $handbookService->setMethod(HandBookIns::METHOD_OSGO_POST_PROXY_MYINSURANCE);
        $handbookService->setHeaders([
            ['key' => 'mtd', 'value' => HandBookIns::METHOD_REQUEST_POST],
            ['key' => 'param', 'value' => $methodUrl],
        ]);
    }

    public static function tryApiChain(array $functions, array $args = [])
    {
        $last_result = [];

        foreach ($functions as $function) {
            if (!is_callable($function)) {
                continue;
            }

            try {
                $result = call_user_func_array($function, $args);
            } catch (\Throwable $e) {
                Yii::error("Error calling function " . (is_array($function) ? implode('::', $function) : $function) . ": " . $e->getMessage(), __METHOD__);
                continue;
            }

            Yii::warning($result);
            if (is_array($result) && isset($result['ERROR']) && $result['ERROR'] != 0) {
                $last_result = $result;
                continue;
            }

            return $result;
        }

        return $last_result;
    }



    /**
     * @throws BadRequestHttpException
     */
    public static function _getTechPassData($items = null, PolicyOsgo $model = null, $sessionName = null, $companyID = Company::COMPANY_DEFAULT)
    {
        $response = [];
        switch ($companyID) {
            case Company::COMPANY_KS:
                $response = self::tryApiChain(
                    [
                        [self::class, '_getTechPassDataLocal'],
//                        [self::class, '_getTechPassDataMyInsurance'],
//                        [self::class, '_getTechPassDataKSV2'],
                    ],
                    [$items, $model, $sessionName]
                );
                break;
        }
        IntegrationNotifier::checkAndNotify($response['ERROR'], 'NAPP_API');
        return $response;
    }

    /**
     * @param $items
     * @return array|string[]
     */
    public static function _getPassBirthdayData($items = null, $companyID = Company::COMPANY_DEFAULT): ?array
    {
        $response = [];
        if (!empty($items['birthday'])) {
            $items['birthday'] = date('d.m.Y', strtotime($items['birthday']));
        }
        switch ($companyID) {
            case Company::COMPANY_KS:
                $response = self::tryApiChain(
                    [
                        [self::class, '_getPassBirthdayDataLocal'],
//                        [self::class, '_getPassBirthdayDataMyInsurance'],
//                        [self::class, '_getPassBirthdayDataKSV2'],
                    ],
                    [$items]
                );
                break;
        }
        IntegrationNotifier::checkAndNotify($response['ERROR'], 'NAPP_API');
        return $response;
    }


    /**
     * @param $items
     * @return array|string[]
     */
    public static function _getPassPersonalIDData($items = null, $sessionName = null, $companyID = Company::COMPANY_DEFAULT): ?array
    {
        $response = [];
        switch ($companyID) {
            case Company::COMPANY_KS:
                $response = self::tryApiChain(
                    [
                        [self::class, '_getPassPersonalIDDataLocal'],
//                        [self::class, '_getPassPersonalIDDataMyInsurance'],
//                        [self::class, '_getPassPersonalIDDataKSV2'],
                    ],
                    [$items, $sessionName]
                );
                break;
        }
        IntegrationNotifier::checkAndNotify($response['ERROR'], 'NAPP_API');
        return $response;
    }


    /**
     * @param null $items
     * @return array|string[]
     */
    public static function _getIsPensionerData($items = null, $companyID = Company::COMPANY_DEFAULT): array
    {
        $response = [];
        switch ($companyID) {
            case Company::COMPANY_KS:
                $response = self::tryApiChain(
                    [
                        [self::class, '_getIsPensionerDataMyInsurance'],
                        [self::class, '_getIsPensionerDataKSV2'],
                    ],
                    [$items]
                );
                break;
        }
        return $response;
    }

    public static function _getIsPensionerDataKSV2($items): array
    {
        $response = [];
        $company = Company::findOne(['id' => Company::COMPANY_KS]);
        if (self::ENABLE_CALCULATE_INS_KS && !empty($company)) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V2);
            $handBookService->setLogin($company->login);
            $handBookService->setPassword($company->password);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handBookService->setMethod(HandBookIns::METHOD_OSGO_POST_IS_PENSIONER_KS_V2);

            $handBookService->setParams([
                'pinfl' => !empty($items['pinfl']) ? $items['pinfl'] : '',
                'passportSeries' => !empty($items['pass_series']) ? $items['pass_series'] : '',
                'passportNumber' => !empty($items['pass_number']) ? $items['pass_number'] : '',
            ]);

            $data = $handBookService->sendRequestIns();
            if (!empty($data) && is_array($data) && empty($data['error'])) {
                $response = array_change_key_case($data, CASE_UPPER);
            } elseif (!empty($data['error'])) {
                $response['ERROR'] = $data['error'];
                $response['ERROR_MESSAGE'] = !empty($data['error_message']) ? $data['error_message'] : Yii::t('policy', 'Data not found by pinfl');
            } else {
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                _send_error("_getIsPensioner - " . $title, json_encode($data, JSON_UNESCAPED_UNICODE));
                $response['ERROR'] = 422;
                $response['ERROR_MESSAGE'] = $title;
            }
        }

        return $response;
    }
    public static function _getIsPensionerDataMyInsurance($items): array
    {
        $data = [];
        $handBookService = new HandBookIns();
        self::setMyinsuranceBase($handBookService, HandBookIns::METHOD_OSGO_POST_IS_PENSIONER_MYINSURANCE);

        $handBookService->setParams([
            'pinfl' => Utils::safe_get($items, 'pinfl', ''),
            'passportSeries' => Utils::safe_get($items, 'pass_series', ''),
            'passportNumber' => Utils::safe_get($items, 'pass_number', ''),
        ]);

        $response = $handBookService->sendRequestIns();
        $myins_pensioner_data = new MyinsurancePensionerData();
        $myins_pensioner_data->load($response);

        if ($myins_pensioner_data->isOk()) {
            $data['ISPENSIONER'] = $myins_pensioner_data->isPensioner;
            $data['ERROR'] = 0;
        } else {
            $data['ERROR'] = $myins_pensioner_data->error;
            $data['ERROR_MESSAGE'] = $myins_pensioner_data->errorMessage;

            if (!$myins_pensioner_data->errorMessage) {
                $data['ERROR_MESSAGE'] = Yii::t('policy', 'Data not found by pinfl');
            }
            _send_error("myins_pensioner_data - " . $data['ERROR_MESSAGE'], json_encode($response, JSON_UNESCAPED_UNICODE));
        }

        return $data;
    }

    public static function _getPassBirthdayDataKSV2($items = null): ?array
    {
        $response = [];
        $company = Company::findOne(['id' => Company::COMPANY_KS]);
        if (self::ENABLE_CALCULATE_INS_KS && !empty($company)) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V2);
            $handBookService->setLogin($company->login);
            $handBookService->setPassword($company->password);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handBookService->setMethod(HandBookIns::METHOD_OSGO_POST_PASSPORT_BIRTH_DATE_KS_V2);

            $handBookService->setParams([
                'birthDate' => !empty($items['birthday']) ? $items['birthday'] : '',
                'passportSeries' => !empty($items['pass_series']) ? $items['pass_series'] : '',
                'passportNumber' => !empty($items['pass_number']) ? $items['pass_number'] : '',
            ]);

            $data = $handBookService->sendRequestIns();
            if (!empty($data) && is_array($data) && empty($data['error'])) {
                $response = $data;
                $response = array_change_key_case($response, CASE_UPPER);
                $response['ADDRESS'] = !empty($response['ADDRESS']) ? $response['ADDRESS'] : null;
                $response['PINFL'] = null;
                $response['FULL_NAME_TMP'] = !empty($response['LAST_NAME']) ? $response['LAST_NAME'] : '';
                $response['FULL_NAME_TMP'] .= !empty($response['FIRST_NAME']) ? " " . $response['FIRST_NAME'] : '';
                $response['FULL_NAME_TMP'] .= !empty($response['MIDDLE_NAME']) ? " " . $response['MIDDLE_NAME'] : '';
                if (!empty($data['pinfl'])) {
                    $response['PINFL'] = trim($data['pinfl']);
                    $items['pinfl'] = trim($data['pinfl']);
                }

                if (!empty($response['PINFL']) && (!is_null($items['driver_id']) && $items['driver_id'] != '')) {
                    $driver_data = self::_getDriverLicenseDataKSV2($items);
                    if (empty($driver_data['ERROR']) && $driver_data['ERROR'] == 0 && !empty($driver_data['LICENSE_SERIA'])) {

                        $response['LICENSE_SERIA'] = trim(mb_strtoupper($driver_data['LICENSE_SERIA']));
                        $response['LICENSE_NUMBER'] = trim(mb_strtoupper($driver_data['LICENSE_NUMBER']));
                        $response['ISSUE_DATE'] = trim(mb_strtoupper($driver_data['ISSUE_DATE']));
                    }
                }

                // KSV2 API dan kelgan ma'lumotlarni local bazaga saqlash
                if (!empty($response['PINFL'])) {
                    $subjectData = [
                        'PINFL' => $response['PINFL'],
                        'FIRST_NAME' => $response['FIRST_NAME'] ?? null,
                        'LAST_NAME' => $response['LAST_NAME'] ?? null,
                        'MIDDLE_NAME' => $response['MIDDLE_NAME'] ?? null,
                        'BIRTHDAY' => $items['birthday'] ?? null,
                        'PASSPORT_SERIES' => $items['pass_series'] ?? null,
                        'PASSPORT_NUMBER' => $items['pass_number'] ?? null,
                        'ADDRESS' => $response['ADDRESS'] ?? null,
                        'LICENSE_SERIA' => $response['LICENSE_SERIA'] ?? null,
                        'LICENSE_NUMBER' => $response['LICENSE_NUMBER'] ?? null,
                        'ISSUE_DATE' => $response['ISSUE_DATE'] ?? null,
                        'FY' => PolicyOsgo::LEGAL_TYPE_FIZ,
                    ];
                    self::_saveSubjectToLocal($subjectData, $response['PINFL']);
                }
            } else {
                $response = array_change_key_case($data, CASE_UPPER);
            }
        }

        return $response;
    }

    public static function _getPassBirthdayDataMyInsurance($items = null): ?array
    {

        $data = [];
        $handBookService = new HandBookIns();
        self::setMyinsuranceBase($handBookService, HandBookIns::METHOD_OSGO_POST_PASSPORT_BIRTH_DATE_MYINSURANCE);

        // Add passport series and number
        $param_document = Utils::safe_get($items, 'pass_series', '') . Utils::safe_get($items, 'pass_number', '');
        $param_date = DateTime::createFromFormat('d.m.Y', Utils::safe_get($items, 'birthday' ));
        $param_date = $param_date->format('Y-m-d');

        $handBookService->setParams([
            'transactionId' => '111',
            'isConsent' => 'Y',
            'senderPinfl' => HandBookIns::SENDER_PINFL,
            'document' => $param_document,
            'birthDate' => $param_date,
        ]);

        $response = $handBookService->sendRequestIns();
        $myins_personal_data = new MyinsurancePassportBirthDateData();
        $myins_personal_data->load($response);


        $data['ERROR'] = $myins_personal_data->error;
        $data['ERROR_MESSAGE'] = $myins_personal_data->errorMessage;

        if ($myins_personal_data->isOk()) {
            $data['PINFL'] = $myins_personal_data->person->currentPinfl;
            $data['LAST_NAME'] = $myins_personal_data->person->lastNameLatin;
            $data['FIRST_NAME'] = $myins_personal_data->person->firstNameLatin;
            $data['MIDDLE_NAME'] = $myins_personal_data->person->middleNameLatin;
            $data['REGION_ID'] = $myins_personal_data->person->regionId;
            $data['DISTRICT_ID'] = $myins_personal_data->person->districtId;
            $data['ADDRESS'] = $myins_personal_data->person->address;

            $data['FULL_NAME_TMP'] = implode(' ', [
                $myins_personal_data->person->lastNameLatin,
                $myins_personal_data->person->firstNameLatin,
                $myins_personal_data->person->middleNameLatin
            ]);

            $id_card_document = $myins_personal_data->getIdCardDocument();

            if ($id_card_document) {
                $data['PASSPORT_ISSUE_DATE'] = $id_card_document->getDatebegin();
            }

            if (!empty($myins_personal_data->person->currentPinfl) && (!is_null($items['driver_id']) && $items['driver_id'] != '')) {
                $items['pinfl'] = $myins_personal_data->person->currentPinfl;
                $driver_data = self::_getDriverLicenseDataMyInsurance($items);
                if (empty($driver_data['ERROR']) && $driver_data['ERROR'] == 0 && !empty($driver_data['LICENSE_SERIA'])) {
                    $data['LICENSE_SERIA'] = trim(mb_strtoupper($driver_data['LICENSE_SERIA']));
                    $data['LICENSE_NUMBER'] = trim(mb_strtoupper($driver_data['LICENSE_NUMBER']));
                    $data['ISSUE_DATE'] = trim(mb_strtoupper($driver_data['ISSUE_DATE']));
                }
            }

            // API dan kelgan ma'lumotlarni local bazaga saqlash
            if (!empty($data['PINFL'])) {
                $subjectData = [
                    'PINFL' => $data['PINFL'],
                    'FIRST_NAME' => $data['FIRST_NAME'] ?? null,
                    'LAST_NAME' => $data['LAST_NAME'] ?? null,
                    'MIDDLE_NAME' => $data['MIDDLE_NAME'] ?? null,
                    'PASSPORT_SERIES' => Utils::safe_get($items, 'pass_series'),
                    'PASSPORT_NUMBER' => Utils::safe_get($items, 'pass_number'),
                    'PASSPORT_ISSUE_DATE' => $data['PASSPORT_ISSUE_DATE'] ?? null,
                    'REGION_ID' => $data['REGION_ID'] ?? null,
                    'DISTRICT_ID' => $data['DISTRICT_ID'] ?? null,
                    'ADDRESS' => $data['ADDRESS'] ?? null,
                    'LICENSE_SERIA' => $data['LICENSE_SERIA'] ?? null,
                    'LICENSE_NUMBER' => $data['LICENSE_NUMBER'] ?? null,
                    'ISSUE_DATE' => $data['ISSUE_DATE'] ?? null,
                    'FY' => PolicyOsgo::LEGAL_TYPE_FIZ,
                ];
                self::_saveSubjectToLocal($subjectData, $data['PINFL']);
            }
        } else {
            $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
            _send_error("_getPassBirthdayDataMyInsurance - " . $title, json_encode($response, JSON_UNESCAPED_UNICODE));
            $data['ERROR'] = 422;
            $data['ERROR_MESSAGE'] = $title;
        }
        return $data;
    }
    /**
     * Local PostgreSQL (data_subject) ichidan:
     * passport_series + passport_number + birthday bo'yicha qidiradi.
     *
     * @param array|null $items
     * @param string|null $sessionName
     * @return array
     */
    public static function _getPassBirthdayDataLocal($items = null, $sessionName = null): array
    {
        if (empty($items['pass_series']) || empty($items['pass_number']) || empty($items['birthday'])) {
            return [
                'ERROR' => 422,
                'ERROR_MESSAGE' => 'Маълумотлар тўлиқ эмас (паспорт ёки туғилган сана).'
            ];
        }

        $series  = trim($items['pass_series']);
        $number  = trim($items['pass_number']);
        $birthday = trim($items['birthday']); // format dd.mm.YYYY

        // Birthday formatini bazaga mos formatga o‘tkazamiz
        $dt = \DateTime::createFromFormat('d.m.Y', $birthday);
        if (!$dt) {
            return [
                'ERROR' => 422,
                'ERROR_MESSAGE' => 'Туғилган сана формати нотўғри.'
            ];
        }
        $birthdaySQL = $dt->format('Y-m-d');

        /** ---------------------------------------------------------
         *  data_subject dan qidirish
         * --------------------------------------------------------- */
        $subject = (new \yii\db\Query())
            ->from('data_subject')
            ->where([
                'pass_sery'  => $series,
                'pass_num'   => $number,
                'birthday'   => $birthdaySQL,
            ])
            ->andWhere([
                'or',
                ['<>', 'subject_type', 0],
                [
                    'and',
                    ['subject_type' => 0],
                    ['is not', 'first_name', null],
                    ['<>', 'first_name', ''],
                    ['is not', 'last_name', null],
                    ['<>', 'last_name', ''],
                ]
            ])
            ->one();

        if (!$subject) {
            return [
                'ERROR' => 404,
                'ERROR_MESSAGE' => 'Фуқаро локал базадан топилмади.'
            ];
        }

        if (!empty($subject) && (empty($subject['address']) || empty($subject['org_name'])) && !empty($subject['pinfl_inn'])) {
            $didox_data = self::_getDidoxTinData(trim($subject['pinfl_inn']));
            if (!empty($didox_data['address']) || !empty($didox_data['shortName'])) {
                $newAddress = $didox_data['address'];
                $newOrgname = $didox_data['shortName'];

                // 1. $subject massiviga yangi addressni yuklash (joriy so'rov uchun)
                $subject['address'] = $newAddress;
                $subject['org_name'] = $newOrgname;

                // 2. data_subject jadvalini yangilash
                \Yii::$app->db->createCommand()
                    ->update(
                        'data_subject',
                        ['address' => $newAddress, 'org_name' => $newOrgname],
                        ['id' => $subject['id']] // 'id' maydoni bo'yicha yangilash
                    )
                    ->execute();
            }
        }

        /** ---------------------------------------------------------
         * Response tayyorlash
         * --------------------------------------------------------- */
        $data = [
            'ERROR' => 0,
            'ERROR_MESSAGE' => null,

            'PINFL'       => $subject['pinfl_inn'],
            'FIRST_NAME'  => $subject['first_name'],
            'LAST_NAME'   => $subject['last_name'],
            'MIDDLE_NAME' => $subject['middle_name'],

            'REGION_ID'   => $subject['region_id'],
            'DISTRICT_ID' => $subject['district_id'],
            'ADDRESS'     => $subject['address'],

            'PASSPORT_SERIES' => $subject['pass_sery'],
            'PASSPORT_NUMBER' => $subject['pass_num'],
            'BIRTH_DATE'      => date("d.m.Y", strtotime($subject['birthday'])),

            'FULL_NAME_TMP' => implode(' ', [
                $subject['last_name'],
                $subject['first_name'],
                $subject['middle_name']
            ]),
        ];

        $data['LICENSE_SERIA'] = $subject['license_series'] ?? null;
        $data['LICENSE_NUMBER'] = !empty($subject['license_number']) ? str_pad($subject['license_number'], 7, '0', STR_PAD_LEFT) : null;
        $data['ISSUE_DATE'] = !empty($subject['license_issue_date']) ? date("d.m.Y", strtotime($subject['license_issue_date'])) : null;

        /** ---------------------------------------------------------
         * Session yozish (agar kerak bo‘lsa)
         * --------------------------------------------------------- */
        if (!empty($sessionName)) {
            $session = Yii::$app->session;
            if (!$session->isActive) {
                $session->open();
            }

            $session[$sessionName] = $data;
        }

        return $data;
    }

    /**
     * @param null $items
     * @param PolicyOsgo|null $model
     * @param null $sessionName
     * @return array|mixed|string|string[]
     * @throws BadRequestHttpException
     */
    public static function _getTechPassDataKSV2($items = null, PolicyOsgo $model = null, $sessionName = null)
    {
        $response = [];
        $company = Company::findOne(['id' => Company::COMPANY_KS]);
        if (self::ENABLE_CALCULATE_INS_KS && !empty($company)) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V2);
            $handBookService->setLogin($company->login);
            $handBookService->setPassword($company->password);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handBookService->setMethod(HandBookIns::METHOD_OSGO_POST_VEHICLE_KS_V2);

            $handBookService->setParams([
                'techPassportSeria' => !empty($items['tech_pass_series']) ? $items['tech_pass_series'] : '',
                'techPassportNumber' => !empty($items['tech_pass_number']) ? $items['tech_pass_number'] : '',
                'govNumber' => !empty($items['vehicle_gov_number']) ? $items['vehicle_gov_number'] : '',
            ]);

            $car_number_prefix = _getCarAutoNumberPrefix($items['vehicle_gov_number']);
            $region_list_info = HandbookFondRegion::_getAllModelsList();

            $_use_territory_id_by_car_number = null;
            $_region_id = null;
            $_district_id = null;
            $_region_name = null;
            if (!empty($model->region_id) || PolicyOsgo::CALC_TYPE_SECOND || 1) {
                //                if ($model->_isEnabledOsgoLimited()) {
                //                    return [
                //                        'ERROR' => HandBookIns::FOND_ERROR_503,
                //                        'ERROR_MESSAGE' => HandBookIns::getFondError(HandBookIns::FOND_ERROR_503),
                //                    ];
                //                }
                foreach ($region_list_info as $_key => $region) {
                    if (in_array($car_number_prefix, explode(',', $region->car_number_prefixes))) {

                        $_use_territory_id_by_car_number = $region->territory_id;
                        $_region_id = $region->ins_id;
                        if (!empty($model->region_id) && PolicyOsgo::CALC_TYPE_SECOND) {
                            $model->region_id = $region->territory_id; /*Setting region id by car number*/
                        }
                        $_region_name = $region->shortName;
                        $_district_id = !empty($region->handbookFondRegion->ins_id) ? $region->handbookFondRegion->ins_id : null;

                        break;
                    }
                }

                //                if (!empty($model->region_id) && !in_array($_use_territory_id_by_car_number, _checkRegionByUseTerritory($model->region_id))) {
                //                    return [
                //                        'ERROR' => HandBookIns::FOND_ERROR_422,
                //                        'ERROR_MESSAGE' => HandBookIns::getFondError(HandBookIns::FOND_ERROR_422),
                //                    ];
                //                }
            }
            $response['USE_TERRITORY_ID'] = $_use_territory_id_by_car_number;
            $response['USE_TERRITORY'] = $_use_territory_id_by_car_number;

            $data = $handBookService->sendRequestIns();
            if (!empty($data) && is_array($data) && (empty($data['error']) && empty($data['result']))) {
                $modelOsgo = empty($model) ? new PolicyOsgo() : $model;
                if (!empty($model->vehicle_type_id) && !empty($data['vehicle_type_id']) && PolicyOsgo::CALC_TYPE_SECOND) {
                    $modelOsgo->vehicle_type_id = $data['vehicle_type_id'];
                }

                $response = $data;
                $response = array_change_key_case($response, CASE_UPPER);
                $response['VEHICLE_TYPE_NAME'] = !empty($data['vehicle_type_id']) ? $modelOsgo->getVehicleTypesList($data['vehicle_type_id']) : $modelOsgo->getVehicleTypesList(PolicyOsgo::DEFAULT_VEHICLE_TYPE);
                $response['VEHICLE_TERRITORY_ID'] = $_use_territory_id_by_car_number;
                $response['REGION_NAME'] = $_region_name;
                $response['PASSPORT_SERIES'] = null;
                $response['PASSPORT_NUMBER'] = null;
                $response['PASSPORT_ISSUED_BY'] = null;
                $response['PASSPORT_ISSUE_DATE'] = null;
                $response['BIRTHDAY'] = null;
                $response['ADDRESS'] = null;
                $didox_tin = null;
                if (!empty($data['pinfl'])) {
                    $didox_tin = trim($data['pinfl']);
                    $response['BIRTHDAY'] = _getBirthdayFromPinfl(trim($data['pinfl']));
                } elseif (!empty($data['inn'])) {
                    $didox_tin = trim($data['inn']);
                }
                if (!empty($didox_tin) && mb_strlen($didox_tin) >= 9) {
                    $didox_data = self::_getDidoxTinData($didox_tin);
                    if ((!is_null($data['fy']) && $data['fy'] == 0) && !empty($didox_data['passSeries']) && !empty($didox_data['passNumber'])) {
                        $response['PASSPORT_SERIES'] = trim(mb_strtoupper($didox_data['passSeries']));
                        $response['PASSPORT_NUMBER'] = trim(mb_strtoupper($didox_data['passNumber']));
                    } elseif (!empty($didox_data['address'])) {
                        $response['ADDRESS'] = $didox_data['address'];
                    }
                }
                if (!empty($response['PINFL']) && !empty($response['PASSPORT_SERIES']) && !empty($response['PASSPORT_NUMBER'])) {
                    $items_pinfl = [
                        'pinfl' => !empty($response['PINFL']) ? trim($response['PINFL']) : '',
                        'pass_series' => !empty($response['PASSPORT_SERIES']) ? trim($response['PASSPORT_SERIES']) : '',
                        'pass_number' => !empty($response['PASSPORT_NUMBER']) ? trim($response['PASSPORT_NUMBER']) : '',
                    ];
                    $pinfl_data = self::_getPassPersonalIDData($items_pinfl);
                    if (!empty($pinfl_data['LAST_NAME_LATIN']) && !empty($pinfl_data['FIRST_NAME_LATIN'])) {
                        $response['REGION_ID'] = !empty($pinfl_data['OBLAST']) ? $pinfl_data['OBLAST'] : $_region_id;
                        $response['DISTRICT_ID'] = !empty($pinfl_data['RAYON']) ? $pinfl_data['RAYON'] : $_district_id;
                        $response['BIRTHDAY'] = !empty($pinfl_data['BIRTH_DATE']) ? $pinfl_data['BIRTH_DATE'] : $response['BIRTHDAY'];
                        $response['ISPENSIONER'] = !is_null($pinfl_data['ISPENSIONER']) ? $pinfl_data['ISPENSIONER'] : PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER;
                        $items_discount = [
                            'pinfl' => !empty($response['PINFL']) ? trim($response['PINFL']) : '',
                            'govNumber' => !empty($items['vehicle_gov_number']) ? $items['vehicle_gov_number'] : '',
                        ];
                        if ($response['ISPENSIONER'] != self::DEFAULT_OWNER_IS_PENSIONER && !empty($items['vehicle_gov_number'])) {
                            $discount_data = self::_getProvidedDiscountsDataKSV2($items_discount);
                            if (!empty($discount_data['POLICY']) && !empty($discount_data['GOVNUMBER'])) {
                                $response['ISPENSIONER'] = PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER;
                                $response['ERROR_MESSAGE'] = Yii::t('policy', 'Sizda siylov mavjud, lekin foydalana olmaysiz! Sababi {policy} raqamli polisni {car_number} avtomoshina uchun ishlatgansiz', [
                                    'policy' => $discount_data['POLICY'],
                                    'car_number' => $discount_data['GOVNUMBER'],
                                ]);
                            }
                        }
                    } else {
                        $response['ERROR'] = $pinfl_data['ERROR'];
                        $response['ERROR_MESSAGE'] = $pinfl_data['ERROR_MESSAGE'];
                    }
                }

                // KSV2 API dan kelgan ma'lumotlarni local bazaga saqlash
                $govNumber = !empty($items['vehicle_gov_number']) ? trim($items['vehicle_gov_number']) : null;
                if (!empty($govNumber)) {
                    $vehicleData = [
                        'VEHICLE_GOV_NUMBER' => $govNumber,
                        'TECH_PASS_SERIES' => $data['tech_passport_series'] ?? ($items['tech_pass_series'] ?? null),
                        'TECH_PASS_NUMBER' => $data['tech_passport_number'] ?? ($items['tech_pass_number'] ?? null),
                        'TECH_PASSPORT_ISSUE_DATE' => $data['tech_passport_issue_date'] ?? null,
                        'MODEL_NAME' => $data['model_name'] ?? null,
                        'MARKA_ID' => $data['marka_id'] ?? null,
                        'MODEL_ID' => $data['model_id'] ?? null,
                        'VEHICLE_TYPE_ID' => $data['vehicle_type_id'] ?? null,
                        'ISSUE_YEAR' => $data['issue_year'] ?? null,
                        'BODY_NUMBER' => $data['body_number'] ?? null,
                        'ENGINE_NUMBER' => $data['engine_number'] ?? null,
                        'SEATS' => $data['seats'] ?? null,
                        'TERRITORY_ID' => $_use_territory_id_by_car_number ?? null,
                        'REGION_ID' => $_region_id ?? null,
                        'PINFL' => $data['pinfl'] ?? null,
                        'INN' => $data['inn'] ?? null,
                        'ORGNAME' => $data['orgname'] ?? null,
                        'FY' => $data['fy'] ?? null,
                    ];
                    self::_saveVehicleToLocal($vehicleData, $govNumber);

                    // Subject ma'lumotlarini saqlash (agar PINFL yoki INN mavjud bo'lsa)
                    $ownerPinfl = $data['pinfl'] ?? $data['inn'] ?? null;
                    if (!empty($ownerPinfl)) {
                        $subjectData = [
                            'PINFL' => $data['pinfl'] ?? null,
                            'FIRST_NAME' => $data['first_name'] ?? null,
                            'LAST_NAME' => $data['last_name'] ?? null,
                            'MIDDLE_NAME' => $data['middle_name'] ?? null,
                            'BIRTHDAY' => $response['BIRTHDAY'] ?? null,
                            'PASSPORT_SERIES' => $response['PASSPORT_SERIES'] ?? ($data['passport_series'] ?? null),
                            'PASSPORT_NUMBER' => $response['PASSPORT_NUMBER'] ?? ($data['passport_number'] ?? null),
                            'PASSPORT_ISSUED_BY' => $data['passport_issued_by'] ?? null,
                            'PASSPORT_ISSUE_DATE' => $data['passport_issued_date'] ?? null,
                            'ADDRESS' => $response['ADDRESS'] ?? null,
                            'ORGNAME' => $data['orgname'] ?? null,
                            'FY' => $data['fy'] ?? null,
                        ];
                        self::_saveSubjectToLocal($subjectData, $ownerPinfl);
                    }
                }

                if (!empty($sessionName)) {
                    $session = Yii::$app->session;
                    if (!$session->isActive)
                        $session->open();

                    $session_osgo_vehicle = [
                        'region_id' => !empty($data['use_territory']) ? $data['use_territory'] : null,
                        'owner_orgname' => !empty($data['orgname']) ? $data['orgname'] : null,
                        'owner_fy' => !is_null($data['fy']) ? $data['fy'] : null,
                        'owner_is_pensioner' => !empty($data['ispensioner']) ? $data['ispensioner'] : PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER,
                        'tech_pass_issue_date' => !empty($data['tech_passport_issue_date']) ? date('Y-m-d', strtotime($data['tech_passport_issue_date'])) : 0,
                        'vehicle_gov_number' => !empty($items['vehicle_gov_number']) ? $items['vehicle_gov_number'] : null,
                        'tech_pass_series' => !empty($items['tech_pass_series']) ? $items['tech_pass_series'] : null,
                        'tech_pass_number' => !empty($items['tech_pass_number']) ? $items['tech_pass_number'] : null,
                        'vehicle_model_name' => !empty($data['model_name']) ? $data['model_name'] : null,
                        'vehicle_marka_id' => !empty($data['marka_id']) ? $data['marka_id'] : null,
                        'vehicle_model_id' => !empty($data['model_id']) ? $data['model_id'] : null,
                        'vehicle_type_id' => !empty($data['vehicle_type_id']) ? $data['vehicle_type_id'] : null,
                        'vehicle_body_number' => !empty($data['body_number']) ? $data['body_number'] : null,
                        'vehicle_engine_number' => !empty($data['engine_number']) ? $data['engine_number'] : null,
                    ];

                    if (!empty($data['birthday'])) {
                        $session_osgo_vehicle['owner_birthday'] = $data['birthday'];
                    } elseif (!empty($data['pinfl'])) {
                        $session_osgo_vehicle['owner_birthday'] = _getBirthdayFromPinfl($data['pinfl']);
                    }
                    if (!empty($data['pinfl'])) {
                        $session_osgo_vehicle['owner_pinfl'] = $data['pinfl'];
                    }
                    if (!empty($data['inn'])) {
                        $session_osgo_vehicle['owner_inn'] = $data['inn'];
                    }
                    if (!empty($data['first_name'])) {
                        $session_osgo_vehicle['owner_first_name'] = $data['first_name'];
                    }
                    if (!empty($data['last_name'])) {
                        $session_osgo_vehicle['owner_last_name'] = $data['last_name'];
                    }
                    if (!empty($data['middle_name'])) {
                        $session_osgo_vehicle['owner_middle_name'] = $data['middle_name'];
                    }
                    if (!empty($data['passport_issued_by'])) {
                        $session_osgo_vehicle['owner_pass_issued_by'] = $data['passport_issued_by'];
                    }
                    if (!empty($data['passport_issued_date'])) {
                        $session_osgo_vehicle['owner_pass_issue_date'] = !empty($data['passport_issued_date']) ? date('Y-m-d', strtotime($data['passport_issued_date'])) : null;
                    }
                    if (!empty($data['passport_series'])) {
                        $session_osgo_vehicle['owner_pass_sery'] = $data['passport_series'];
                    }
                    if (!empty($data['passport_number'])) {
                        $session_osgo_vehicle['owner_pass_num'] = $data['passport_number'];
                    }
                    if (!empty($data['use_territory'])) {
                        $session_osgo_vehicle['owner_region'] = $data['use_territory'];
                    }
                    if (!empty($data['issue_year'])) {
                        $session_osgo_vehicle['vehicle_issue_year'] = $data['issue_year'];
                    }
                    if (!empty($data['district_id'])) {
                        $session_osgo_vehicle['owner_district'] = $data['district_id'];
                    }
                    if (!empty($response['ADDRESS'])) {
                        $session_osgo_vehicle['owner_address'] = $response['ADDRESS'];
                    }
                    $session[$sessionName] = $session_osgo_vehicle;
                }
            } elseif (!empty($data)) {
                $response = array_change_key_case($data, CASE_UPPER);
            } else {
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $response['ERROR'] = 422;
                $response['ERROR_MESSAGE'] = $title;
            }
        }

        if (!empty($item)) {
            return !empty($response[$item]) ? $response[$item] : $item;
        }
        return $response;
    }
    public static function _getTechPassDataMyInsurance($items = null, PolicyOsgo $model = null, $sessionName = null)
    {
        $data = [];
        $handBookService = new HandBookIns();
        self::setMyinsuranceBase($handBookService, HandBookIns::METHOD_OSGO_POST_VEHICLE_MYINSURANCE);

        $handBookService->setParams([
            'techPassportSeria' => Utils::safe_get($items, 'tech_pass_series', ''),
            'techPassportNumber' => Utils::safe_get($items, 'tech_pass_number', ''),
            'govNumber' => Utils::safe_get($items, 'vehicle_gov_number', ''),
        ]);

        $response = $handBookService->sendRequestIns();
        $myins_vehicle_data = new MyinsuranceVehicleData();
        $myins_vehicle_data->load($response);

        $data['ERROR'] = $myins_vehicle_data->error;
        $data['ERROR_MESSAGE'] = $myins_vehicle_data->errorMessage;

        if ($myins_vehicle_data->isOk()) {
            $car_number_prefix = _getCarAutoNumberPrefix($items['vehicle_gov_number']);
            $region_list_info = HandbookFondRegion::_getAllModelsList();

            $_use_territory_id_by_car_number = null;
            $_region_name = null;
            if (!empty($model->region_id) || PolicyOsgo::CALC_TYPE_SECOND || 1) {
                foreach ($region_list_info as $_key => $region) {
                    if (in_array($car_number_prefix, explode(',', $region->car_number_prefixes))) {
                        $_use_territory_id_by_car_number = $region->territory_id;
                        if (!empty($model->region_id) && PolicyOsgo::CALC_TYPE_SECOND) {
                            $model->region_id = $region->territory_id; /*Setting region id by car number*/
                        }
                        $_region_name = $region->shortName;
                        break;
                    }
                }
            }
            $data['USE_TERRITORY'] = $_use_territory_id_by_car_number;

            $session_osgo_vehicle = [
                'region_id' => null,
                'owner_orgname' => null,
                'owner_pass_issued_by' => null,
                'owner_pass_issue_date' => null,
                'owner_fy' => !empty($myins_vehicle_data->pinfl) ? PolicyOsgo::LEGAL_TYPE_FIZ : PolicyOsgo::LEGAL_TYPE_YUR,
                'owner_is_pensioner' => PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER,
                'tech_pass_issue_date' => $myins_vehicle_data->getTechPassportIssueDate(),
                'vehicle_gov_number' => Utils::safe_get($items, 'vehicle_gov_number'),
                'tech_pass_series' => Utils::safe_get($items, 'tech_pass_series'),
                'tech_pass_number' => Utils::safe_get($items, 'tech_pass_number'),
                'vehicle_type_id' => Utils::safe_get($myins_vehicle_data, 'vehicleTypeId') ?: 1,
                'vehicle_model_name' => $myins_vehicle_data->modelName,
                'vehicle_marka_id' => null,
                'vehicle_model_id' => $myins_vehicle_data->pVehicleId,
                'vehicle_issue_year' => $myins_vehicle_data->issueYear,
                'vehicle_body_number' => $myins_vehicle_data->bodyNumber,
                'vehicle_engine_number' => $myins_vehicle_data->engineNumber,
            ];

            $data['PASSPORT_SERIES'] = null;
            $data['PASSPORT_NUMBER'] = null;
            $data['PASSPORT_ISSUED_BY'] = null;
            $data['PASSPORT_ISSUE_DATE'] = null;
            $data['BIRTHDAY'] = null;
            $data['ADDRESS'] = null;

            if (!empty($myins_vehicle_data->owner)) {
                $nameParts = explode(' ', $myins_vehicle_data->owner, 3);
                $session_osgo_vehicle['owner_last_name'] = $nameParts[0] ?? null;
                $session_osgo_vehicle['owner_first_name'] = $nameParts[1] ?? null;
                $session_osgo_vehicle['owner_middle_name'] = $nameParts[2] ?? null;

                $data['FIRST_NAME'] = $session_osgo_vehicle['owner_first_name'];
                $data['LAST_NAME'] = $session_osgo_vehicle['owner_last_name'];
                $data['MIDDLE_NAME'] = $session_osgo_vehicle['owner_middle_name'];
            }

            $modelOsgo = empty($model) ? new PolicyOsgo() : $model;

            if (!empty($model->vehicle_type_id) && !empty($myins_vehicle_data->vehicleTypeId) && PolicyOsgo::CALC_TYPE_SECOND) {
                $modelOsgo->vehicle_type_id = $myins_vehicle_data->vehicleTypeId;
                $data['VEHICLE_TYPE_NAME'] = $modelOsgo->getVehicleTypesList($myins_vehicle_data->vehicleTypeId);
            }
            if (!empty($_use_territory_id_by_car_number)) {
                $modelOsgo->region_id = $_use_territory_id_by_car_number;
            }

            $data['VEHICLE_TERRITORY_ID'] = $_use_territory_id_by_car_number;
            $data['REGION_NAME'] = $_region_name;
            $data['TECH_PASSPORT_ISSUE_DATE'] = $myins_vehicle_data->getTechPassportIssueDate();
            $data['ISSUE_YEAR'] = $myins_vehicle_data->issueYear;

            Utils::safe_set($data, 'VEHICLE_TYPE_ID', $myins_vehicle_data, 'vehicleTypeId');

            $data['BODY_NUMBER'] = $myins_vehicle_data->bodyNumber;
            $data['ENGINE_NUMBER'] = $myins_vehicle_data->engineNumber;
            $data['MODEL_NAME'] = $myins_vehicle_data->modelName;
            $data['PINFL'] = $myins_vehicle_data->pinfl;
            $data['SEATS'] = $myins_vehicle_data->seats;
            $data['MODEL_ID'] = $myins_vehicle_data->pVehicleId;
            $data['ORGNAME'] = $myins_vehicle_data->owner;

            if (empty($data['VEHICLE_TYPE_ID'])) {
                $data['VEHICLE_TYPE_ID'] = 1;
            }
            if (empty($myins_vehicle_data->pinfl) && !empty($myins_vehicle_data->inn)) {
                $data['FY'] = PolicyOsgo::LEGAL_TYPE_YUR;
            } elseif (empty($myins_vehicle_data->pinfl) && empty($myins_vehicle_data->inn)) {
                $data['FY'] = PolicyOsgo::LEGAL_TYPE_YUR;
            } else {
                $data['FY'] = PolicyOsgo::LEGAL_TYPE_FIZ;
            }
            $data['INN'] = $myins_vehicle_data->inn;

            $didox_tin = null;
            if (!empty($myins_vehicle_data->pinfl)) {
                $didox_tin = trim($myins_vehicle_data->pinfl);
                $session_osgo_vehicle['owner_birthday'] = _getBirthdayFromPinfl($myins_vehicle_data->pinfl);
            } elseif (!empty($session_osgo_vehicle['owner_inn'])) {
                $didox_tin = trim($session_osgo_vehicle['owner_inn']);
            }

            if (!empty($didox_tin) && mb_strlen($didox_tin) >= 9) {
                $didox_data = self::_getDidoxTinData($didox_tin);
                if ((!is_null($data['FY']) && $data['FY'] == 0) && !empty($didox_data['passSeries']) && !empty($didox_data['passNumber'])) {
                    $data['PASSPORT_SERIES'] = trim(mb_strtoupper($didox_data['passSeries']));
                    $data['PASSPORT_NUMBER'] = trim(mb_strtoupper($didox_data['passNumber']));
                } elseif (!empty($didox_data['address'])) {
                    $data['ADDRESS'] = $didox_data['address'];
                }
            }

            if (!empty($data['PINFL'])) {
                $session_osgo_vehicle['owner_pinfl'] = $data['PINFL'];
            }
            if (!empty($data['INN'])) {
                $session_osgo_vehicle['owner_inn'] = $data['INN'];
            }
            if (!empty($data['ADDRESS'])) {
                $session_osgo_vehicle['owner_address'] = $data['ADDRESS'];
            }

            if (!empty($sessionName)) {
                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();
                $session[$sessionName] = $session_osgo_vehicle;
            }

            // API dan kelgan ma'lumotlarni local bazaga saqlash
            $govNumber = Utils::safe_get($items, 'vehicle_gov_number');
            if (!empty($govNumber)) {
                // Vehicle ma'lumotlarini saqlash
                $vehicleData = [
                    'TECH_PASS_SERIES' => Utils::safe_get($items, 'tech_pass_series'),
                    'TECH_PASS_NUMBER' => Utils::safe_get($items, 'tech_pass_number'),
                    'TECH_PASSPORT_ISSUE_DATE' => $data['TECH_PASSPORT_ISSUE_DATE'] ?? null,
                    'MODEL_NAME' => $data['MODEL_NAME'] ?? null,
                    'MODEL_ID' => $data['MODEL_ID'] ?? null,
                    'VEHICLE_TYPE_ID' => $data['VEHICLE_TYPE_ID'] ?? null,
                    'ISSUE_YEAR' => $data['ISSUE_YEAR'] ?? null,
                    'BODY_NUMBER' => $data['BODY_NUMBER'] ?? null,
                    'ENGINE_NUMBER' => $data['ENGINE_NUMBER'] ?? null,
                    'SEATS' => $data['SEATS'] ?? null,
                    'USE_TERRITORY' => $data['USE_TERRITORY'] ?? null,
                    'PINFL' => $data['PINFL'] ?? null,
                    'INN' => $data['INN'] ?? null,
                    'ORGNAME' => $data['ORGNAME'] ?? null,
                    'FY' => $data['FY'] ?? null,
                ];
                self::_saveVehicleToLocal($vehicleData, $govNumber);

                // Subject ma'lumotlarini saqlash (agar PINFL mavjud bo'lsa)
                $ownerPinfl = $data['PINFL'] ?? $data['INN'] ?? null;
                if (!empty($ownerPinfl)) {
                    $subjectData = [
                        'PINFL' => $data['PINFL'] ?? null,
                        'FIRST_NAME' => $data['FIRST_NAME'] ?? null,
                        'LAST_NAME' => $data['LAST_NAME'] ?? null,
                        'MIDDLE_NAME' => $data['MIDDLE_NAME'] ?? null,
                        'BIRTHDAY' => $data['BIRTHDAY'] ?? null,
                        'PASSPORT_SERIES' => $data['PASSPORT_SERIES'] ?? null,
                        'PASSPORT_NUMBER' => $data['PASSPORT_NUMBER'] ?? null,
                        'ADDRESS' => $data['ADDRESS'] ?? null,
                        'ORGNAME' => $data['ORGNAME'] ?? null,
                        'FY' => $data['FY'] ?? null,
                    ];
                    self::_saveSubjectToLocal($subjectData, $ownerPinfl);
                }
            }

        } else {
            $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
            _send_error("_getTechPassDataMyInsurance - " . $title, json_encode($response, JSON_UNESCAPED_UNICODE));
            $data['ERROR'] = 422;
            $data['ERROR_MESSAGE'] = $title;
        }
        return $data;
    }
    /**
     * Local DB (data_vehicle + data_subject) ichidan qidiradi.
     * API chaqirmaydi — eng tez variant.
     *
     * @param null $items
     * @param PolicyOsgo|null $model
     * @param null $sessionName
     * @return array
     * @throws BadRequestHttpException
     */
    public static function _getTechPassDataLocal($items = null, PolicyOsgo $model = null, $sessionName = null)
    {
        $response = [];

        if (empty($items) || empty($items['vehicle_gov_number'])) {
            return ['ERROR' => 422, 'ERROR_MESSAGE' => 'Гос.номер топилмади'];
        }

        $govNumber = trim($items['vehicle_gov_number']);
        $techSeries = !empty($items['tech_pass_series']) ? trim($items['tech_pass_series']) : null;
        $techNumber = !empty($items['tech_pass_number']) ? trim($items['tech_pass_number']) : null;

        /** -------------------------------------------------------
         * 1) VEHICLE — data_vehicle ichidan qidirish
         * ------------------------------------------------------ */
        $vehicle = (new \yii\db\Query())
            ->from('data_vehicle')
            ->where(['vehicle_gov_number' => $govNumber])
            ->orFilterWhere([
                'and',
                ['tech_pass_series' => $techSeries],
                ['tech_pass_number' => $techNumber]
            ])
            ->one();

        if (!$vehicle) {
            return ['ERROR' => 0, 'ERROR_MESSAGE' => 'Автомобиль локал базадан топилмади'];
        }

        /** -------------------------------------------------------
         * 2) SUBJECT — PINFL bo‘yicha data_subject dan qidirish
         * ------------------------------------------------------ */
        $subject = null;

        if (!empty($vehicle['owner_pinfl_inn'])) {
            $subject = (new \yii\db\Query())
                ->from('data_subject')
                ->where(['pinfl_inn' => trim($vehicle['owner_pinfl_inn'])])
                ->one();
        }

        if (!empty($subject)) {

            if (empty($subject['birthday']) && !empty($subject['pinfl_inn']) && $subject['subject_type'] == PolicyOsgo::LEGAL_TYPE_FIZ) {

                $newBirthday = _getBirthdayFromPinfl($subject['pinfl_inn']);

                if (!empty($newBirthday)) {
                    $subject['birthday'] = $newBirthday;

                    // 2. data_subject jadvalini yangilash
                    \Yii::$app->db->createCommand()
                        ->update(
                            'data_subject',
                            ['birthday' => $newBirthday],
                            ['id' => $subject['id']] // 'id' maydoni bo'yicha yangilash
                        )
                        ->execute();
                } else {
                    // Agar sana noto'g'ri bo'lsa, yangilashni o'tkazib yuboramiz
                    \Yii::warning("PINFL dan sana olib bo'lmadi yoki sana noto'g'ri: {$subject['pinfl_inn']}", 'birthday_sync');
                }
            }

            if ((empty($subject['address']) || empty($subject['org_name'])) && !empty($subject['pinfl_inn'])) {
                $didox_data = self::_getDidoxTinData(trim($subject['pinfl_inn']));
                if (!empty($didox_data['address']) || !empty($didox_data['shortName'])) {
                    $newAddress = $didox_data['address'];
                    $newOrgname = $didox_data['shortName'];

                    // 1. $subject massiviga yangi addressni yuklash (joriy so'rov uchun)
                    $subject['address'] = $newAddress;
                    $subject['org_name'] = $newOrgname;

                    // 2. data_subject jadvalini yangilash
                    \Yii::$app->db->createCommand()
                        ->update(
                            'data_subject',
                            ['address' => $newAddress, 'org_name' => $newOrgname],
                            ['id' => $subject['id']] // 'id' maydoni bo'yicha yangilash
                        )
                        ->execute();

                    if ((empty($vehicle['owner_orgname']))) {
                        $vehicle['owner_orgname'] = $newOrgname;
                        // 2. data_vehicle jadvalini yangilash
                        \Yii::$app->db->createCommand()
                            ->update(
                                'data_vehicle',
                                ['owner_orgname' => $newOrgname],
                                ['id' => $vehicle['id']] // 'id' maydoni bo'yicha yangilash
                            )
                            ->execute();

                    }

                }
            }
        }

        /** -------------------------------------------------------
         * Response yig‘ish
         * ------------------------------------------------------ */
        $response = [
            'VEHICLE_GOV_NUMBER'  => $vehicle['vehicle_gov_number'],
            'VEHICLE_BODY_NUMBER' => $vehicle['vehicle_body_number'],
            'VEHICLE_ENGINE_NUMBER'=> $vehicle['vehicle_engine_number'],
            'VEHICLE_MODEL_NAME'  => $vehicle['vehicle_model_name'],
            'VEHICLE_ISSUE_YEAR'  => $vehicle['vehicle_issue_year'],
            'TECH_PASS_SERIES'    => $vehicle['tech_pass_series'],
            'TECH_PASS_NUMBER'    => $vehicle['tech_pass_number'],
            'VEHICLE_TYPE_ID'     => $vehicle['vehicle_type_id'] ?? PolicyOsgo::VEHICLE_TYPE_CAR,
            'FY'                  => $vehicle['owner_fy'] ?? PolicyOsgo::LEGAL_TYPE_FIZ,
            'REGION_ID'           => $vehicle['region_id'] ?? null,
            'DISTRICT_ID'         => $vehicle['district_id'] ?? null,
            'PINFL'               => (($vehicle['owner_fy'] == PolicyOsgo::LEGAL_TYPE_FIZ) && !empty($vehicle['owner_pinfl_inn'])) ? $vehicle['owner_pinfl_inn']:  null,
            'INN'                 => (($vehicle['owner_fy'] != PolicyOsgo::LEGAL_TYPE_FIZ) && !empty($vehicle['owner_pinfl_inn'])) ? $vehicle['owner_pinfl_inn'] : null,
            'ORGNAME'             => $vehicle['owner_orgname'] ?? null,
            'SEATS'               => $vehicle['vehicle_seats_count'] ?? 0,
            'ISPENSIONER'         => PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER,
            'ERROR'               => 0,
        ];

        $response['BODY_NUMBER'] = $vehicle['vehicle_body_number'];
        $response['ENGINE_NUMBER'] = $vehicle['vehicle_engine_number'];
        $response['MODEL_NAME'] = $vehicle['vehicle_model_name'];

        $car_number_prefix = _getCarAutoNumberPrefix($items['vehicle_gov_number']);
        $region_list_info = HandbookFondRegion::_getAllModelsList();

        $_use_territory_id_by_car_number = null;
        $_region_name = null;
        if (!empty($model->region_id) || PolicyOsgo::CALC_TYPE_SECOND || 1) {
            foreach ($region_list_info as $_key => $region) {
                if (in_array($car_number_prefix, explode(',', $region->car_number_prefixes))) {
                    $_use_territory_id_by_car_number = $region->territory_id;
                    if (!empty($model->region_id) && PolicyOsgo::CALC_TYPE_SECOND) {
                        $model->region_id = $region->territory_id; /*Setting region id by car number*/
                    }
                    $_region_name = $region->shortName;
                    break;
                }
            }
        }
        $response['REGION_NAME'] = $_region_name;
        $response['USE_TERRITORY'] = $_use_territory_id_by_car_number;
        $response['VEHICLE_TERRITORY_ID'] = $_use_territory_id_by_car_number;
        $response['TECH_PASSPORT_ISSUE_DATE'] = $vehicle['tech_pass_issue_date'] ?? 0;
        $response['ISSUE_YEAR'] = $vehicle['vehicle_issue_year'];

        // Agar subject topilgan bo'lsa — egasining ma'lumotlarini qo'shish
        if (!empty($subject)) {
            // subject_type=1 (yuridik) bo'lsa - faqat org_name, address kerak
            // first_name, last_name, middle_name, birthday, passport - null
            if (isset($subject['subject_type']) && $subject['subject_type'] == 1) {
                // Yuridik tashkilot uchun
                $response['FIRST_NAME']        = null;
                $response['LAST_NAME']         = null;
                $response['MIDDLE_NAME']       = null;
                $response['PASSPORT_SERIES']   = null;
                $response['PASSPORT_NUMBER']   = null;
                $response['PASSPORT_ISSUED_BY']= null;
                $response['BIRTHDAY']          = null;
                $response['ORGNAME']           = $subject['org_name'] ?? $response['ORGNAME'] ?? null;
            } else {
                // Jismoniy shaxs uchun (subject_type=0)
                $response['FIRST_NAME']        = $subject['first_name'] ?? null;
                $response['LAST_NAME']         = $subject['last_name'] ?? null;
                $response['MIDDLE_NAME']       = $subject['middle_name'] ?? null;
                $response['PASSPORT_SERIES']   = $subject['pass_sery'] ?? null;
                $response['PASSPORT_NUMBER']   = $subject['pass_num'] ?? null;
                $response['PASSPORT_ISSUED_BY']= $subject['pass_issued_by'] ?? null;
                $response['BIRTHDAY'] = !empty($subject['birthday']) ? date("d.m.Y", strtotime($subject['birthday'])) : null;
            }
            $response['ADDRESS']           = $subject['address'] ?? null;
            $response['REGION_ID']         = $subject['region_id'] ?? null;
            $response['DISTRICT_ID']       = $subject['district_id'] ?? null;
        }

        /** -------------------------------------------------------
         * Session yozish
         * ------------------------------------------------------ */
        if (!empty($sessionName)) {
            $session = Yii::$app->session;
            if (!$session->isActive)
                $session->open();

            $session[$sessionName] = [
                'vehicle_type_id'    => $response['VEHICLE_TYPE_ID'] ?? PolicyOsgo::VEHICLE_TYPE_CAR,
                'vehicle_gov_number' => $response['VEHICLE_GOV_NUMBER'],
                'tech_pass_series'   => $response['TECH_PASS_SERIES'],
                'tech_pass_number'   => $response['TECH_PASS_NUMBER'],
                'tech_pass_issue_date'=> $response['TECH_PASSPORT_ISSUE_DATE'] ?? 0,
                'vehicle_model_name' => $response['VEHICLE_MODEL_NAME'],
                'vehicle_issue_year' => $response['VEHICLE_ISSUE_YEAR'],
                'vehicle_body_number' => $response['VEHICLE_BODY_NUMBER'],
                'vehicle_engine_number' => $response['VEHICLE_ENGINE_NUMBER'],
                'vehicle_marka_id' => null,
                'owner_orgname'   => $response['ORGNAME'] ?? null,
                'owner_birthday'     => $response['BIRTHDAY'] ?? null,
                'region_id'          => $response['REGION_ID'] ?? null,
                'district_id'        => $response['DISTRICT_ID'] ?? null,
                'owner_fy'           => $response['FY'] ?? PolicyOsgo::LEGAL_TYPE_FIZ,
                'owner_is_pensioner' => PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER,
            ];

            if (!empty($response['PINFL'])) {
                $session[$sessionName]['owner_pinfl'] = $response['PINFL'];
            }
            if (!empty($response['INN'])) {
                $session[$sessionName]['owner_inn'] = $response['INN'];
            }
            if (!empty($response['ADDRESS'])) {
                $session[$sessionName]['owner_address'] = $response['ADDRESS'];
            }
            if (!empty($response['FIRST_NAME'])) {
                $session[$sessionName]['owner_first_name'] = $response['FIRST_NAME'];
            }
            if (!empty($response['LAST_NAME'])) {
                $session[$sessionName]['owner_last_name'] = $response['LAST_NAME'];
            }
            if (!empty($response['MIDDLE_NAME'])) {
                $session[$sessionName]['owner_middle_name'] = $response['MIDDLE_NAME'];
            }
            if (!empty($response['PASSPORT_ISSUED_BY'])) {
                $session[$sessionName]['owner_pass_issued_by'] = $response['PASSPORT_ISSUED_BY'];
            }
            if (!empty($response['PASSPORT_ISSUE_DATE'])) {
                $session[$sessionName]['owner_pass_issue_date'] = $response['PASSPORT_ISSUE_DATE'];
            }

        }

        return $response;
    }

    public static function _getProvidedDiscountsDataKSV2($items = null): array
    {
        $response = [];
        $company = Company::findOne(['id' => Company::COMPANY_KS]);
        if (self::ENABLE_CALCULATE_INS_KS && !empty($company)) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V2);
            $handBookService->setLogin($company->login);
            $handBookService->setPassword($company->password);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handBookService->setMethod(HandBookIns::METHOD_OSGO_POST_PROVIDED_DISCOUNTS_KS_V2);

            $handBookService->setParams([
                'pinfl' => !empty($items['pinfl']) ? $items['pinfl'] : '',
                'govNumber' => !empty($items['govNumber']) ? $items['govNumber'] : '',
            ]);

            $data = $handBookService->sendRequestIns();
            if (!empty($data) && is_array($data) && empty($data['error'])) {
                $response = array_change_key_case($data, CASE_UPPER);
            } elseif (!empty($data['error'])) {
                $response['ERROR'] = $data['error'];
                $response['ERROR_MESSAGE'] = !empty($data['error_message']) ? $data['error_message'] : Yii::t('policy', 'Data not found by pinfl');
            } else {
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                _send_error("_getProvidedDiscounts - " . $title, json_encode($data, JSON_UNESCAPED_UNICODE));
                $response['ERROR'] = 422;
                $response['ERROR_MESSAGE'] = $title;
            }
        }

        return $response;
    }
    public static function _getProvidedDiscountsDataMyInsurance($items = null): array
    {
        $data = [];
        $handBookService = new HandBookIns();
        self::setMyinsuranceBase($handBookService, HandBookIns::METHOD_OSGO_POST_PROVIDED_DISCOUNTS_MYINSURANCE);

        $handBookService->setParams([
            'pinfl' => Utils::safe_get($items, 'pinfl', ''),
            'govNumber' => Utils::safe_get($items, 'govNumber', ''),
        ]);

        $response = $handBookService->sendRequestIns();
        $myins_provided_discounts_data = new MyinsuranceProvidedDiscountsData();
        $myins_provided_discounts_data->load($response);

        if ($myins_provided_discounts_data->isOk()) {
            $data['ERROR'] = $myins_provided_discounts_data->error;
            $data['ERROR_MESSAGE'] = $myins_provided_discounts_data->errorMessage;
            $data['POLICY'] = $myins_provided_discounts_data->getDiscount()->policy;
            $data['GOVNUMBER'] = $myins_provided_discounts_data->getDiscount()->govNumber;
        } else {
            $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
            _send_error("_getProvidedDiscounts - " . $title, json_encode($response, JSON_UNESCAPED_UNICODE));
            $data['ERROR'] = 422;
            $data['ERROR_MESSAGE'] = $title;
        }

        return $data;
    }

    public static function _getPassPersonalIDDataKSV2($items = null): array
    {
        $response = [];
        $company = Company::findOne(['id' => Company::COMPANY_KS]);
        if (self::ENABLE_CALCULATE_INS_KS && !empty($company)) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V2);
            $handBookService->setLogin($company->login);
            $handBookService->setPassword($company->password);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handBookService->setMethod(HandBookIns::METHOD_OSGO_POST_PASSPORT_PERSONAL_ID_KS_V2);

            $handBookService->setParams([
                'pinfl' => !empty($items['pinfl']) ? $items['pinfl'] : '',
                'passportSeries' => !empty($items['pass_series']) ? $items['pass_series'] : '',
                'passportNumber' => !empty($items['pass_number']) ? $items['pass_number'] : '',
            ]);

            $data = $handBookService->sendRequestIns();
            if (!empty($data) && is_array($data) && empty($data['error'])) {
                $response = array_change_key_case($data, CASE_UPPER);

                // KSV2 API dan kelgan ma'lumotlarni local bazaga saqlash
                $pinfl = $items['pinfl'] ?? $response['PINFL'] ?? null;
                if (!empty($pinfl)) {
                    $subjectData = [
                        'PINFL' => $pinfl,
                        'FIRST_NAME_LATIN' => $response['FIRST_NAME_LATIN'] ?? null,
                        'LAST_NAME_LATIN' => $response['LAST_NAME_LATIN'] ?? null,
                        'MIDDLE_NAME_LATIN' => $response['MIDDLE_NAME_LATIN'] ?? null,
                        'BIRTH_DATE' => $response['BIRTH_DATE'] ?? null,
                        'PASSPORT_SERIES' => $items['pass_series'] ?? null,
                        'PASSPORT_NUMBER' => $items['pass_number'] ?? null,
                        'OBLAST' => $response['OBLAST'] ?? null,
                        'RAYON' => $response['RAYON'] ?? null,
                        'ADDRESS' => $response['ADDRESS'] ?? null,
                        'FY' => PolicyOsgo::LEGAL_TYPE_FIZ,
                    ];
                    self::_saveSubjectToLocal($subjectData, $pinfl);
                }
            } elseif (!empty($data['error'])) {
                $response['ERROR'] = $data['error'];
                $response['ERROR_MESSAGE'] = !empty($data['error_message']) ? $data['error_message'] : Yii::t('policy', 'Data not found by pinfl');
            } else {
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                _send_error("_getPassPersonalIDData - " . $title, json_encode($data, JSON_UNESCAPED_UNICODE));
                $response['ERROR'] = 422;
                $response['ERROR_MESSAGE'] = $title;
            }
        }

        IntegrationNotifier::checkAndNotify($response['ERROR'], 'NAPP_API');
        return $response;
    }

    public static function _getPassPersonalIDDataMyInsurance($items = null): array
    {
        $data = [];
        $handBookService = new HandBookIns();
        self::setMyinsuranceBase($handBookService, HandBookIns::METHOD_OSGO_POST_PASSPORT_PERSONAL_ID_MYINSURANCE);

        $handBookService->setParams([
            'transactionId' => '111',
            'isConsent' => 'Y',
            'senderPinfl' => HandBookIns::SENDER_PINFL,
            'document' => Utils::safe_get($items, 'pass_series', '') . Utils::safe_get($items, 'pass_number', ''),
            'pinfl' => Utils::safe_get($items, 'pinfl', ''),
        ]);

        $response = $handBookService->sendRequestIns();
        $myins_personal_data = new MyinsurancePassportBirthDateData();
        $myins_personal_data->load($response);

        $data['ERROR'] = $myins_personal_data->error;
        $data['ERROR_MESSAGE'] = $myins_personal_data->errorMessage;

        if ($myins_personal_data->isOk()) {
            $data['PINFL'] = $myins_personal_data->person->currentPinfl;
            $data['LAST_NAME_LATIN'] = $myins_personal_data->person->lastNameLatin;
            $data['FIRST_NAME_LATIN'] = $myins_personal_data->person->firstNameLatin;
            $data['MIDDLE_NAME_LATIN'] = $myins_personal_data->person->middleNameLatin;
            $data['BIRTH_DATE'] = $myins_personal_data->person->birthDate;
            $data['OBLAST'] = !empty($myins_personal_data->regionId) ? $myins_personal_data->person->regionId : null;
            $data['RAYON'] = !empty($myins_personal_data->districtId) ? $myins_personal_data->person->districtId : null;
            $data['ADDRESS'] = !empty($myins_personal_data->address) ? trim(mb_strtoupper($myins_personal_data->person->address)) : null;
            if ($myins_personal_data->getIdCardDocument()) {
                $data['PASSPORT_ISSUE_DATE'] = $myins_personal_data->getIdCardDocument()->getDatebegin();

                $data['ID_CARD_TYPE'] = $myins_personal_data->getIdCardDocument()->type;
            } else {
                $data['PASSPORT_ISSUE_DATE'] = null;
                $data['ID_CARD_TYPE'] = null;
            }

            if (!empty($myins_personal_data->getIdCardDocument()))
                $data['ISPENSIONER'] = PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER;

            if (empty($myins_personal_data->person->currentPinfl) && !empty($myins_personal_data->person->inn)) {
                $data['FY'] = PolicyOsgo::LEGAL_TYPE_YUR;
            } else {
                $data['FY'] = PolicyOsgo::LEGAL_TYPE_FIZ;
            }


            $data['INN'] = null;

            // MyInsurance API dan kelgan ma'lumotlarni local bazaga saqlash
            if (!empty($data['PINFL'])) {
                $subjectData = [
                    'PINFL' => $data['PINFL'],
                    'FIRST_NAME_LATIN' => $data['FIRST_NAME_LATIN'] ?? null,
                    'LAST_NAME_LATIN' => $data['LAST_NAME_LATIN'] ?? null,
                    'MIDDLE_NAME_LATIN' => $data['MIDDLE_NAME_LATIN'] ?? null,
                    'BIRTH_DATE' => $data['BIRTH_DATE'] ?? null,
                    'PASSPORT_SERIES' => Utils::safe_get($items, 'pass_series'),
                    'PASSPORT_NUMBER' => Utils::safe_get($items, 'pass_number'),
                    'PASSPORT_ISSUE_DATE' => $data['PASSPORT_ISSUE_DATE'] ?? null,
                    'OBLAST' => $data['OBLAST'] ?? null,
                    'RAYON' => $data['RAYON'] ?? null,
                    'ADDRESS' => $data['ADDRESS'] ?? null,
                    'FY' => $data['FY'] ?? PolicyOsgo::LEGAL_TYPE_FIZ,
                ];
                self::_saveSubjectToLocal($subjectData, $data['PINFL']);
            }
        } else {
            $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
            _send_error("_getPassPersonalIDData - " . $title, json_encode($response, JSON_UNESCAPED_UNICODE));
            $data['ERROR'] = 422;
            $data['ERROR_MESSAGE'] = $title;
        }
        return $data;
    }
    /**
     * Local PostgreSQL (data_subject) ichidan:
     * PINFL + passport seria/number bo'yicha qidiradi.
     *
     * @param array|null $items
     * @param string|null $sessionName
     * @return array
     */
    public static function _getPassPersonalIDDataLocal($items = null, $sessionName = null): array
    {
        $pinfl  = trim(Utils::safe_get($items, 'pinfl', ''));
        $series = trim(Utils::safe_get($items, 'pass_series', ''));
        $number = trim(Utils::safe_get($items, 'pass_number', ''));

        if (!$pinfl && (!$series || !$number)) {
            return [
                'ERROR' => 422,
                'ERROR_MESSAGE' => 'Маълумотлар тўлиқ эмас (PINFL ёки паспорт).'
            ];
        }

        /** ------------------------------------------------------
         * 1) PINFL bo‘yicha qidirish (eng to‘g‘risi)
         * ------------------------------------------------------ */
        $query = (new \yii\db\Query())
            ->from('data_subject')
            ->limit(1);

        if ($pinfl) {
            $query->where(['pinfl_inn' => $pinfl]);
        } else {
            $query->where([
                'passport_seria'  => $series,
                'passport_number' => $number,
            ]);
        }

        // subject_type=0 (jismoniy shaxs) bo'lsa, first_name va last_name bo'sh bo'lmasligi kerak
        $query->andWhere([
            'or',
            ['<>', 'subject_type', 0],
            [
                'and',
                ['subject_type' => 0],
                ['is not', 'first_name', null],
                ['<>', 'first_name', ''],
                ['is not', 'last_name', null],
                ['<>', 'last_name', ''],
            ]
        ]);

        $subject = $query->one();

        if (!$subject) {
            return [
                'ERROR' => 404,
                'ERROR_MESSAGE' => 'Фуқаро локал базадан топилмади.'
            ];
        }

        if (!empty($subject) && (empty($subject['address']) || empty($subject['org_name'])) && !empty($subject['pinfl_inn'])) {
            $didox_data = self::_getDidoxTinData(trim($subject['pinfl_inn']));
            if (!empty($didox_data['address']) || !empty($didox_data['shortName'])) {
                $newAddress = $didox_data['address'];
                $newOrgname = $didox_data['shortName'];

                // 1. $subject massiviga yangi addressni yuklash (joriy so'rov uchun)
                $subject['address'] = $newAddress;
                $subject['org_name'] = $newOrgname;

                // 2. data_subject jadvalini yangilash
                \Yii::$app->db->createCommand()
                    ->update(
                        'data_subject',
                        ['address' => $newAddress, 'org_name' => $newOrgname],
                        ['id' => $subject['id']] // 'id' maydoni bo'yicha yangilash
                    )
                    ->execute();
            }
        }

        /** ------------------------------------------------------
         *  Response tayyorlash
         * ------------------------------------------------------ */
        // subject_type=1 (yuridik) yoki subject_type=0 (jismoniy) uchun turli ma'lumotlar
        $isLegalEntity = !empty($subject['subject_type']) && $subject['subject_type'] == 1;

        $data = [
            'ERROR' => 0,
            'ERROR_MESSAGE' => null,

            'PINFL' => (!$isLegalEntity && !empty($subject['pinfl_inn'])) ? $subject['pinfl_inn'] : null,

            // Yuridik tashkilot uchun - null, jismoniy shaxs uchun - ism
            'LAST_NAME_LATIN'   => $isLegalEntity ? null : $subject['last_name'],
            'FIRST_NAME_LATIN'  => $isLegalEntity ? null : $subject['first_name'],
            'MIDDLE_NAME_LATIN' => $isLegalEntity ? null : $subject['middle_name'],

            // Yuridik tashkilot uchun - null, jismoniy shaxs uchun - sana
            'BIRTH_DATE'      => ($isLegalEntity || empty($subject['birthday'])) ? null : date("d.m.Y", strtotime($subject['birthday'])),

            'OBLAST'   => $subject['region_id'],
            'RAYON'    => $subject['district_id'],
            'ADDRESS'  => $subject['address'],

            // Yuridik tashkilot uchun - null
            'PASSPORT_ISSUE_DATE' => $isLegalEntity ? null : ($subject['pass_issue_date'] ?? null),
            'ID_CARD_TYPE'        => $isLegalEntity ? null : ($subject['doc_type'] ?? null),

            // Fiz/yur undan keladi:
            'FY' => $isLegalEntity
                ? PolicyOsgo::LEGAL_TYPE_YUR
                : PolicyOsgo::LEGAL_TYPE_FIZ,

            'INN' => ($isLegalEntity && !empty($subject['pinfl_inn'])) ? $subject['pinfl_inn'] : null,

            // Yuridik tashkilot uchun - org_name
            'ORGNAME' => $isLegalEntity ? ($subject['org_name'] ?? null) : null,
        ];

        // Yuridik tashkilot uchun prava ma'lumotlari kerak emas
        $data['LICENSE_SERIA'] = $isLegalEntity ? null : ($subject['license_series'] ?? null);
        $data['LICENSE_NUMBER'] = $isLegalEntity ? null : ($subject['license_number'] ?? null);
        $data['ISSUE_DATE'] = ($isLegalEntity || empty($subject['license_issue_date'])) ? null : date("d.m.Y", strtotime($subject['license_issue_date']));

        /** ------------------------------------------------------
         *  Sessionga yozish agar kerak bo‘lsa
         * ------------------------------------------------------ */
        if (!empty($sessionName)) {
            $session = Yii::$app->session;
            if (!$session->isActive) {
                $session->open();
            }
            $session[$sessionName] = $data;
        }

        return $data;
    }

    public static function _getDriverLicenseDataKSV2($items = null): array
    {
        $response = [];
        $company = Company::findOne(['id' => Company::COMPANY_KS]);
        if (self::ENABLE_CALCULATE_INS_KS && !empty($company)) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V2);
            $handBookService->setLogin($company->login);
            $handBookService->setPassword($company->password);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handBookService->setMethod(HandBookIns::METHOD_OSGO_POST_DRIVER_LICENSE_KS_V2);

            $handBookService->setParams([
                'pinfl' => !empty($items['pinfl']) ? $items['pinfl'] : '',
                'passportSeries' => !empty($items['pass_series']) ? $items['pass_series'] : '',
                'passportNumber' => !empty($items['pass_number']) ? $items['pass_number'] : '',
            ]);

            $data = $handBookService->sendRequestIns();
            if (!empty($data)) {
                $response = array_change_key_case($data, CASE_UPPER);

                // KSV2 API dan kelgan prava ma'lumotlarini local bazaga saqlash
                $pinfl = !empty($items['pinfl']) ? trim($items['pinfl']) : null;
                if (!empty($pinfl) && !empty($response['LICENSE_SERIA'])) {
                    $subjectData = [
                        'PINFL' => $pinfl,
                        'LICENSE_SERIA' => $response['LICENSE_SERIA'] ?? null,
                        'LICENSE_NUMBER' => $response['LICENSE_NUMBER'] ?? null,
                        'ISSUE_DATE' => $response['ISSUE_DATE'] ?? null,
                        'FY' => PolicyOsgo::LEGAL_TYPE_FIZ,
                    ];
                    self::_saveSubjectToLocal($subjectData, $pinfl);
                }
            }
        }

        return $response;
    }
    public static function _getDriverLicenseDataMyInsurance($items = null): array
    {
        $data = [];
        $handBookService = new HandBookIns();
        self::setMyinsuranceBase($handBookService, HandBookIns::METHOD_OSGO_POST_DRIVER_LICENSE_MYINSURANCE);

        $handBookService->setParams([
            'pinfl' => Utils::safe_get($items, 'pinfl', ''),
            'passportSeries' => Utils::safe_get($items, 'pass_series', ''),
            'passportNumber' => Utils::safe_get($items, 'pass_number', ''),
        ]);

        $response = $handBookService->sendRequestIns();
        $myins_driver_license_data = new MyinsuranceDriverLicenseData();
        $myins_driver_license_data->load($response);

        $data['ERROR'] = $myins_driver_license_data->error;
        $data['ERROR_MESSAGE'] = $myins_driver_license_data->errorMessage;

        if ($myins_driver_license_data->isOk()) {
            $data['LICENSE_SERIA'] = $myins_driver_license_data->licenseSeria;
            $data['LICENSE_NUMBER'] = $myins_driver_license_data->licenseNumber;
            $data['ISSUE_DATE'] = $myins_driver_license_data->getIssueDate();

            // MyInsurance API dan kelgan prava ma'lumotlarini local bazaga saqlash
            $pinfl = Utils::safe_get($items, 'pinfl');
            if (!empty($pinfl)) {
                $subjectData = [
                    'PINFL' => $pinfl,
                    'LICENSE_SERIA' => $data['LICENSE_SERIA'] ?? null,
                    'LICENSE_NUMBER' => $data['LICENSE_NUMBER'] ?? null,
                    'ISSUE_DATE' => $data['ISSUE_DATE'] ?? null,
                    'FY' => PolicyOsgo::LEGAL_TYPE_FIZ,
                ];
                self::_saveSubjectToLocal($subjectData, $pinfl);
            }
        } else {
            $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
            _send_error("_getDriverLicenseDataMyInsurance - " . $title, json_encode($response, JSON_UNESCAPED_UNICODE));
            $data['ERROR'] = 422;
            $data['ERROR_MESSAGE'] = $title;
        }

        return $data;
    }
    public static function getDriverSummaryData($items = null, $companyID = Company::COMPANY_DEFAULT): array
    {
        $response = [];
        switch ($companyID) {
            case Company::COMPANY_KS:
                $response = self::tryApiChain(
                    [
                        [self::class, '_getPassPersonalIDDataLocal'],
                        [self::class, '_getDriverSummaryDataMyInsurance'],
                        [self::class, '_getDriverSummaryDataKSV2'],
                    ],
                    [$items]
                );
                break;
        }
        IntegrationNotifier::checkAndNotify($response['ERROR'], 'NAPP_API');
        return $response;
    }


    public static function _getDriverSummaryDataKSV2($items = null): array
    {
        $response = [];
        $company = Company::findOne(['id' => Company::COMPANY_KS]);
        if (self::ENABLE_CALCULATE_INS_KS && !empty($company)) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V2);
            $handBookService->setLogin($company->login);
            $handBookService->setPassword($company->password);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handBookService->setMethod(HandBookIns::METHOD_OSGO_POST_DRIVER_SUMMARY_KS_V2);

            $handBookService->setParams([
                'pinfl' => !empty($items['pinfl']) ? $items['pinfl'] : '',
                'passportSeries' => !empty($items['pass_series']) ? $items['pass_series'] : '',
                'passportNumber' => !empty($items['pass_number']) ? $items['pass_number'] : '',
            ]);

            $data = $handBookService->sendRequestIns();
            if (!empty($data)) {
                if (empty($data['last_name_latin']) && empty($data['first_name_latin']) && empty($data['middle_name_latin'])) {
                    $data['error'] = 400;
                    $data['error_message'] = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                }
                $response = array_change_key_case($data, CASE_UPPER);

                // KSV2 API dan kelgan ma'lumotlarni local bazaga saqlash
                $pinfl = !empty($items['pinfl']) ? trim($items['pinfl']) : null;
                if (!empty($pinfl) && !empty($response['LAST_NAME_LATIN'])) {
                    $subjectData = [
                        'PINFL' => $pinfl,
                        'FIRST_NAME_LATIN' => $response['FIRST_NAME_LATIN'] ?? null,
                        'LAST_NAME_LATIN' => $response['LAST_NAME_LATIN'] ?? null,
                        'MIDDLE_NAME_LATIN' => $response['MIDDLE_NAME_LATIN'] ?? null,
                        'BIRTH_DATE' => $response['BIRTH_DATE'] ?? null,
                        'PASSPORT_SERIES' => $items['pass_series'] ?? null,
                        'PASSPORT_NUMBER' => $items['pass_number'] ?? null,
                        'OBLAST' => $response['OBLAST'] ?? null,
                        'RAYON' => $response['RAYON'] ?? null,
                        'ADDRESS' => $response['ADDRESS'] ?? null,
                        'LICENSE_SERIA' => $response['LICENSE_SERIA'] ?? null,
                        'LICENSE_NUMBER' => $response['LICENSE_NUMBER'] ?? null,
                        'ISSUE_DATE' => $response['ISSUE_DATE'] ?? null,
                        'FY' => PolicyOsgo::LEGAL_TYPE_FIZ,
                    ];
                    self::_saveSubjectToLocal($subjectData, $pinfl);
                }
            }
        }

        return $response;
    }

    public static function _getDriverSummaryDataMyInsurance($items = null): array
    {
        $data = [];
        $handBookService = new HandBookIns();
        self::setMyinsuranceBase($handBookService, HandBookIns::METHOD_OSGO_POST_DRIVER_SUMMARY_MYINSURANCE);
        $param_document = Utils::safe_get($items, 'pass_series', '') . Utils::safe_get($items, 'pass_number', '');

        $handBookService->setParams([
            'transactionId' => '111',
            'isConsent' => 'Y',
            'senderPinfl' => HandBookIns::SENDER_PINFL,
            'document' => $param_document,
            'pinfl' => Utils::safe_get($items, 'pinfl', ''),
        ]);

        $response = $handBookService->sendRequestIns();
        $myins_driver_summary_data = new MyinsuranceDriverSummaryData();
        $myins_driver_summary_data->load($response);


        $data['ERROR'] = $myins_driver_summary_data->error;
        $data['ERROR_MESSAGE'] = $myins_driver_summary_data->errorMessage;

        if ($myins_driver_summary_data->isOk()) {
            $data['DOCUMENT'] = $param_document;
            $data['LAST_NAME_LATIN'] = $myins_driver_summary_data->DriverPersonInfo->lastNameLatin;
            ;
            $data['FIRST_NAME_LATIN'] = $myins_driver_summary_data->DriverPersonInfo->firstNameLatin;
            $data['MIDDLE_NAME_LATIN'] = $myins_driver_summary_data->DriverPersonInfo->middleNameLatin;
            $data['BIRTH_DATE'] = $myins_driver_summary_data->DriverPersonInfo->getBirthDate();
            $data['OBLAST'] = $myins_driver_summary_data->DriverPersonInfo->regionId;
            $data['RAYON'] = $myins_driver_summary_data->DriverPersonInfo->districtId;
            $data['ADDRESS'] = !empty($myins_driver_summary_data->DriverPersonInfo->address) ? trim(mb_strtoupper($myins_driver_summary_data->DriverPersonInfo->address)) : null;
            $data['GENDER'] = $myins_driver_summary_data->DriverPersonInfo->gender;
            $data['ISPENSIONER'] = $myins_driver_summary_data->DiscountInfo->isPensioner ? 2 : 1;
            if (empty($myins_driver_summary_data->DriverPersonInfo->currentPinfln) && !empty($myins_driver_summary_data->DriverPersonInfo->inn)) {
                $data['FY'] = PolicyOsgo::LEGAL_TYPE_YUR;
            } else {
                $data['FY'] = PolicyOsgo::LEGAL_TYPE_FIZ;
            }

            if ($myins_driver_summary_data->DriverInfo->isOk()) {
                $data['LICENSE_NUMBER'] = $myins_driver_summary_data->DriverInfo->licenseNumber;
                $data['LICENSE_SERIA'] = $myins_driver_summary_data->DriverInfo->licenseSeria;
            } else {
                $data['LICENSE_NUMBER'] = null;
                $data['LICENSE_SERIA'] = null;
            }


            if ($myins_driver_summary_data->DriverPersonInfo->getIdCardDocument()) {
                $data['ISSUED_BY'] = $myins_driver_summary_data->DriverPersonInfo->getIdCardDocument()->docgiveplace;

                $data['START_DATE'] = $myins_driver_summary_data->DriverPersonInfo->getIdCardDocument()->getDatebegin();
            }

            // MyInsurance API dan kelgan ma'lumotlarni local bazaga saqlash
            $pinfl = Utils::safe_get($items, 'pinfl');
            if (!empty($pinfl) && !empty($data['LAST_NAME_LATIN'])) {
                $subjectData = [
                    'PINFL' => $pinfl,
                    'FIRST_NAME_LATIN' => $data['FIRST_NAME_LATIN'] ?? null,
                    'LAST_NAME_LATIN' => $data['LAST_NAME_LATIN'] ?? null,
                    'MIDDLE_NAME_LATIN' => $data['MIDDLE_NAME_LATIN'] ?? null,
                    'BIRTH_DATE' => $data['BIRTH_DATE'] ?? null,
                    'PASSPORT_SERIES' => Utils::safe_get($items, 'pass_series'),
                    'PASSPORT_NUMBER' => Utils::safe_get($items, 'pass_number'),
                    'PASSPORT_ISSUED_BY' => $data['ISSUED_BY'] ?? null,
                    'PASSPORT_ISSUE_DATE' => $data['START_DATE'] ?? null,
                    'OBLAST' => $data['OBLAST'] ?? null,
                    'RAYON' => $data['RAYON'] ?? null,
                    'ADDRESS' => $data['ADDRESS'] ?? null,
                    'LICENSE_SERIA' => $data['LICENSE_SERIA'] ?? null,
                    'LICENSE_NUMBER' => $data['LICENSE_NUMBER'] ?? null,
                    'FY' => $data['FY'] ?? PolicyOsgo::LEGAL_TYPE_FIZ,
                ];
                self::_saveSubjectToLocal($subjectData, $pinfl);
            }
        } else {
            $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
            _send_error("_getDriverSummaryData - " . $title, json_encode($response, JSON_UNESCAPED_UNICODE));
            $data['ERROR'] = 422;
            $data['ERROR_MESSAGE'] = $title;
        }

        return $data;
    }


    /**
     * @param $item
     * @return array|mixed|string|string[]
     * @throws BadRequestHttpException
     */
    public static function _getDidoxTinData($item = null)
    {
        $response = [];
        if (1) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(BASE_URL_DIDOX_API);
            $handBookService->setMethod(HandBookIns::METHOD_DIDOX_GET_PROFILE . $item);

            $data = $handBookService->sendRequestIns('');

            if (!empty($data) && is_array($data)) {
                $response = $data;
            } else {
                $data = $handBookService->sendRequestIns('');
                if (!empty($data) && is_array($data)) {
                    $response = $data;
                }
            }
            if (empty($response['passSeries']) || empty($response['passNumber'])) {
                // 2-API dan javob bo‘lmasa - policy_osgo jadvalidan olish
                $pinfl = $item;

                $policy = (new \yii\db\Query())
                    ->from('policy_osgo')
                    ->where(['owner_pinfl' => $pinfl])
                    ->orWhere(['app_pinfl' => $pinfl])
                    ->orderBy(['id' => SORT_DESC])
                    ->limit(1)
                    ->one();

                if (!empty($policy)) {
                    if ($policy['owner_pinfl'] == $pinfl && !empty($policy['owner_pass_sery']) && !empty($policy['owner_pass_num'])) {
                        $response['passSeries'] = $policy['owner_pass_sery'];
                        $response['passNumber'] = $policy['owner_pass_num'];
                    } elseif ($policy['app_pinfl'] == $pinfl && !empty($policy['app_pass_sery']) && !empty($policy['app_pass_num'])) {
                        $response['passSeries'] = $policy['app_pass_sery'];
                        $response['passNumber'] = $policy['app_pass_num'];
                    }
                }
            }
        }


        return $response;
    }

    /**
     * @param $item
     * @return array|mixed|string|string[]
     * @throws BadRequestHttpException
     */
    public static function _getCustomerTinData($item = null)
    {
        $response = [];
        if (1) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(BASE_URL_CUS_API);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_GET);
            $handBookService->setMethod($item);

            $data = $handBookService->sendRequestIns();

            if (!empty($data) && is_array($data) && !empty($data['data']['document'])) {
                $response = $data['data'];
                $response['passSeries'] = explodePassport($data['data']['document'])[0];
                $response['passNumber'] = explodePassport($data['data']['document'])[1];
            } else {
                $data = $handBookService->sendRequestIns('');
                if (!empty($data) && is_array($data) && !empty($data['data']['document'])) {
                    $response = $data['data'];
                    $response['passSeries'] = explodePassport($data['data']['document'])[0];
                    $response['passNumber'] = explodePassport($data['data']['document'])[1];
                } else {
                    $data = $handBookService->sendRequestIns('');
                    if (!empty($data) && is_array($data) && !empty($data['data']['document'])) {
                        $response = $data['data'];
                        $response['passSeries'] = explodePassport($data['data']['document'])[0];
                        $response['passNumber'] = explodePassport($data['data']['document'])[1];
                    }
                }
            }
        }

        return $response;
    }

    /**
     * API dan to'liq ma'lumotni JSON (array) ko'rinishida olish
     * Hech qanday filtrsiz, boricha qaytaradi.
     */
    public function getPolicyFullData($series, $number, $vehicleNumber = null)
    {
        // 1. Integratsiya servisini sozlash
        /* @var $handBookService HandBookIns */
        $handBookService = new HandBookIns();

        // Configlarni yuklash (Sizdagi mavjud koddan)
        // Provider::setMyinsuranceBase($handBookService) funksiyasini ishlatsangiz bo'ladi
        $handBookService->setBaseUrl(Yii::$app->params['my_api_url'] ?? 'https://api.example.com');
        $handBookService->setLogin(Yii::$app->params['myinsurance_api_username'] ?? 'test');
        $handBookService->setPassword(Yii::$app->params['myinsurance_api_password'] ?? 'test');
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        // 3. API ga so'rov yuborish
        $apiUrl = '/api/v3/osago/insurance-form-show-by-seria-number-and-vehicle-number';
        // URL query parametrlarini yig'amiz
        $queryParams = http_build_query([
            'seria' => $series,
            'number' => $number,
            'vehicleNumber' => $vehicleNumber
        ]);

        $fullUrl = $apiUrl . '?' . $queryParams;
        $handBookService->setHeaders([
            ['key' => 'param', 'value' => $fullUrl,],
            ['key' => 'mtd', 'value' => HandBookIns::METHOD_REQUEST_GET,],
        ]);

        $response = $handBookService->sendRequestIns();

        // Agar response bo'sh bo'lsa yoki error bo'lsa
        if (empty($response) || (isset($response['error']) && $response['error'] != 0)) {
            return null;
        }

        // To'liq 'result' obyektini qaytaramiz (api_data_policy_json.json dagi 'result' kaliti)
        return $response;
    }

    /**
     * API dan kelgan subject ma'lumotlarini data_subject jadvaliga saqlash
     * @param array $data API dan kelgan ma'lumotlar
     * @param string|null $pinfl PINFL yoki INN
     * @return bool
     */
    public static function _saveSubjectToLocal(array $data, ?string $pinfl = null): bool
    {
        if (empty($pinfl)) {
            $pinfl = $data['PINFL'] ?? $data['pinfl'] ?? null;
        }

        if (empty($pinfl)) {
            return false;
        }

        $pinfl = trim($pinfl);

        // Mavjud subjectni tekshirish
        $existing = (new \yii\db\Query())
            ->from('data_subject')
            ->where(['pinfl_inn' => $pinfl])
            ->one();

        // Subject type aniqlash (0=jismoniy, 1=yuridik)
        $subjectType = 0;
        if (isset($data['FY'])) {
            $subjectType = ($data['FY'] == PolicyOsgo::LEGAL_TYPE_YUR) ? 1 : 0;
        }
        // Agar existing mavjud bo'lsa va subject_type=1 bo'lsa - yuridik deb hisoblaymiz
        if ($existing && $existing['subject_type'] == 1) {
            $subjectType = 1;
        }

        // Yuridik shaxs (subject_type=1) uchun alohida ma'lumotlar
        if ($subjectType == 1) {
            // Yuridik tashkilot uchun - faqat org_name, address, region_id kerak
            // first_name, last_name, middle_name, birthday, passport, license - NULL bo'lishi kerak
            $orgName = $data['ORGNAME'] ?? $data['FULL_NAME_TMP'] ?? null;

            // Agar org_name bo'sh bo'lsa va first/last/middle name mavjud bo'lsa - ularni birlashtirish
            if (empty($orgName)) {
                $nameParts = array_filter([
                    $data['LAST_NAME'] ?? $data['LAST_NAME_LATIN'] ?? null,
                    $data['FIRST_NAME'] ?? $data['FIRST_NAME_LATIN'] ?? null,
                    $data['MIDDLE_NAME'] ?? $data['MIDDLE_NAME_LATIN'] ?? null,
                ]);
                if (!empty($nameParts)) {
                    $orgName = implode(' ', $nameParts);
                }
            }

            $insertData = [
                'pinfl_inn' => $pinfl,
                'subject_type' => 1,
                'org_name' => $orgName,
                'first_name' => null, // Yuridik uchun NULL
                'last_name' => null,  // Yuridik uchun NULL
                'middle_name' => null, // Yuridik uchun NULL
                'birthday' => null,   // Yuridik uchun NULL
                'pass_sery' => null,  // Yuridik uchun NULL
                'pass_num' => null,   // Yuridik uchun NULL
                'pass_issued_by' => null, // Yuridik uchun NULL
                'pass_issue_date' => null, // Yuridik uchun NULL
                'license_series' => null, // Yuridik uchun NULL
                'license_number' => null, // Yuridik uchun NULL
                'license_issue_date' => null, // Yuridik uchun NULL
                'region_id' => $data['REGION_ID'] ?? $data['OBLAST'] ?? null,
                'district_id' => $data['DISTRICT_ID'] ?? $data['RAYON'] ?? null,
                'address' => $data['ADDRESS'] ?? null,
                'updated_at' => time(),
            ];

            // Faqat null bo'lmagan qiymatlarni saqlash (lekin NULL o'zgarishlarini ham saqlash)
            try {
                if ($existing) {
                    // UPDATE - yuridik uchun noto'g'ri yozilgan ma'lumotlarni tozalash
                    unset($insertData['pinfl_inn']);
                    \Yii::$app->db->createCommand()
                        ->update('data_subject', $insertData, ['id' => $existing['id']])
                        ->execute();
                } else {
                    // INSERT
                    $insertData['created_at'] = time();
                    // NULL qiymatlarni olib tashlash (yangi yozuvda kerak emas)
                    $insertData = array_filter($insertData, function($v) {
                        return $v !== null;
                    });
                    \Yii::$app->db->createCommand()
                        ->insert('data_subject', $insertData)
                        ->execute();
                }
                return true;
            } catch (\Exception $e) {
                \Yii::error("_saveSubjectToLocal (yuridik) error: " . $e->getMessage(), __METHOD__);
                return false;
            }
        }

        // Jismoniy shaxs (subject_type=0) uchun
        // Birthday formatini to'g'rilash
        $birthday = null;
        if (!empty($data['BIRTH_DATE'])) {
            $dt = \DateTime::createFromFormat('d.m.Y', $data['BIRTH_DATE']);
            if ($dt) {
                $birthday = $dt->format('Y-m-d');
            } else {
                $birthday = $data['BIRTH_DATE'];
            }
        } elseif (!empty($data['BIRTHDAY'])) {
            $dt = \DateTime::createFromFormat('d.m.Y', $data['BIRTHDAY']);
            if ($dt) {
                $birthday = $dt->format('Y-m-d');
            } else {
                $birthday = $data['BIRTHDAY'];
            }
        }

        // Passport issue date formatini to'g'rilash
        $passIssueDate = null;
        if (!empty($data['PASSPORT_ISSUE_DATE'])) {
            $dt = \DateTime::createFromFormat('d.m.Y', $data['PASSPORT_ISSUE_DATE']);
            if ($dt) {
                $passIssueDate = $dt->format('Y-m-d');
            } else {
                $passIssueDate = $data['PASSPORT_ISSUE_DATE'];
            }
        }

        // License issue date formatini to'g'rilash
        $licenseIssueDate = null;
        if (!empty($data['ISSUE_DATE'])) {
            $dt = \DateTime::createFromFormat('d.m.Y', $data['ISSUE_DATE']);
            if ($dt) {
                $licenseIssueDate = $dt->format('Y-m-d');
            } else {
                $licenseIssueDate = $data['ISSUE_DATE'];
            }
        }

        $insertData = [
            'pinfl_inn' => $pinfl,
            'subject_type' => $subjectType,
            'first_name' => $data['FIRST_NAME'] ?? $data['FIRST_NAME_LATIN'] ?? null,
            'last_name' => $data['LAST_NAME'] ?? $data['LAST_NAME_LATIN'] ?? null,
            'middle_name' => $data['MIDDLE_NAME'] ?? $data['MIDDLE_NAME_LATIN'] ?? null,
            'birthday' => $birthday,
            'pass_sery' => $data['PASSPORT_SERIES'] ?? null,
            'pass_num' => $data['PASSPORT_NUMBER'] ?? null,
            'pass_issued_by' => $data['PASSPORT_ISSUED_BY'] ?? $data['ISSUED_BY'] ?? null,
            'pass_issue_date' => $passIssueDate,
            'license_series' => $data['LICENSE_SERIA'] ?? null,
            'license_number' => $data['LICENSE_NUMBER'] ?? null,
            'license_issue_date' => $licenseIssueDate,
            'region_id' => $data['REGION_ID'] ?? $data['OBLAST'] ?? null,
            'district_id' => $data['DISTRICT_ID'] ?? $data['RAYON'] ?? null,
            'address' => $data['ADDRESS'] ?? null,
            'org_name' => $data['ORGNAME'] ?? $data['FULL_NAME_TMP'] ?? null,
            'updated_at' => time(),
        ];

        // Bo'sh qiymatlarni olib tashlash (mavjud ma'lumotlarni o'chirmasligi uchun)
        $insertData = array_filter($insertData, function($v) {
            return $v !== null && $v !== '';
        });

        try {
            if ($existing) {
                // UPDATE - faqat yangi ma'lumotlarni qo'shish
                unset($insertData['pinfl_inn']); // Primary key ni o'zgartirmaslik
                if (!empty($insertData)) {
                    \Yii::$app->db->createCommand()
                        ->update('data_subject', $insertData, ['id' => $existing['id']])
                        ->execute();
                }
            } else {
                // INSERT
                $insertData['created_at'] = time();
                \Yii::$app->db->createCommand()
                    ->insert('data_subject', $insertData)
                    ->execute();
            }
            return true;
        } catch (\Exception $e) {
            \Yii::error("_saveSubjectToLocal error: " . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    /**
     * API dan kelgan vehicle ma'lumotlarini data_vehicle jadvaliga saqlash
     * @param array $data API dan kelgan ma'lumotlar
     * @param string|null $govNumber Davlat raqami
     * @return bool
     */
    public static function _saveVehicleToLocal(array $data, ?string $govNumber = null): bool
    {
        if (empty($govNumber)) {
            $govNumber = $data['VEHICLE_GOV_NUMBER'] ?? $data['GOV_NUMBER'] ?? null;
        }

        if (empty($govNumber)) {
            return false;
        }

        $govNumber = trim($govNumber);

        // Mavjud vehicleni tekshirish
        $existing = (new \yii\db\Query())
            ->from('data_vehicle')
            ->where(['vehicle_gov_number' => $govNumber])
            ->one();

        // Tech pass issue date formatini to'g'rilash
        $techPassIssueDate = null;
        if (!empty($data['TECH_PASSPORT_ISSUE_DATE'])) {
            if (is_numeric($data['TECH_PASSPORT_ISSUE_DATE'])) {
                $techPassIssueDate = date('Y-m-d', $data['TECH_PASSPORT_ISSUE_DATE']);
            } else {
                $dt = \DateTime::createFromFormat('d.m.Y', $data['TECH_PASSPORT_ISSUE_DATE']);
                if ($dt) {
                    $techPassIssueDate = $dt->format('Y-m-d');
                } else {
                    $techPassIssueDate = $data['TECH_PASSPORT_ISSUE_DATE'];
                }
            }
        }

        // Owner type aniqlash
        $ownerFy = 0;
        if (isset($data['FY'])) {
            $ownerFy = ($data['FY'] == PolicyOsgo::LEGAL_TYPE_YUR) ? 1 : 0;
        }

        $insertData = [
            'vehicle_gov_number' => $govNumber,
            'tech_pass_series' => $data['TECH_PASS_SERIES'] ?? null,
            'tech_pass_number' => $data['TECH_PASS_NUMBER'] ?? null,
            'tech_pass_issue_date' => $techPassIssueDate,
            'vehicle_model_name' => $data['MODEL_NAME'] ?? $data['VEHICLE_MODEL_NAME'] ?? null,
            'vehicle_marka_id' => $data['MARKA_ID'] ?? null,
            'vehicle_model_id' => $data['MODEL_ID'] ?? null,
            'vehicle_type_id' => $data['VEHICLE_TYPE_ID'] ?? null,
            'vehicle_issue_year' => $data['ISSUE_YEAR'] ?? $data['VEHICLE_ISSUE_YEAR'] ?? null,
            'vehicle_body_number' => $data['BODY_NUMBER'] ?? $data['VEHICLE_BODY_NUMBER'] ?? null,
            'vehicle_engine_number' => $data['ENGINE_NUMBER'] ?? $data['VEHICLE_ENGINE_NUMBER'] ?? null,
            'vehicle_seats_count' => $data['SEATS'] ?? 0,
            'territory_id' => $data['USE_TERRITORY'] ?? $data['VEHICLE_TERRITORY_ID'] ?? null,
            'region_id' => $data['REGION_ID'] ?? null,
            'owner_pinfl_inn' => $data['PINFL'] ?? $data['INN'] ?? null,
            'owner_orgname' => $data['ORGNAME'] ?? null,
            'owner_fy' => $ownerFy,
            'updated_at' => time(),
        ];

        // Bo'sh qiymatlarni olib tashlash
        $insertData = array_filter($insertData, function($v) {
            return $v !== null && $v !== '';
        });

        try {
            if ($existing) {
                // UPDATE
                unset($insertData['vehicle_gov_number']); // Primary key ni o'zgartirmaslik
                if (!empty($insertData)) {
                    \Yii::$app->db->createCommand()
                        ->update('data_vehicle', $insertData, ['id' => $existing['id']])
                        ->execute();
                }
            } else {
                // INSERT
                $insertData['created_at'] = time();
                \Yii::$app->db->createCommand()
                    ->insert('data_vehicle', $insertData)
                    ->execute();
            }
            return true;
        } catch (\Exception $e) {
            \Yii::error("_saveVehicleToLocal error: " . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    // ==================== SESSION HELPER METHODS ====================

    /**
     * API dan olingan vehicle/owner ma'lumotlarini sessionga saqlash
     * Null qiymatlar saqlanmaydi va mavjud session ustiga yozilmaydi
     *
     * @param array $apiData - Provider::_getTechPassData() dan qaytgan ma'lumot
     * @param PolicyOsgo|null $model - Model (driver_limit_id va vehicle_gov_number olish uchun)
     * @param array $items - tech_pass_series, tech_pass_number, vehicle_gov_number
     * @return array - Saqlangan ma'lumotlar
     */
    public static function saveVehicleDataToSession(array $apiData, $model = null, array $items = []): array
    {
        $session = \Yii::$app->session;
        if (!$session->isActive) {
            $session->open();
        }

        // Yangi ma'lumotlarni tayyorlash
        $newData = [
            'region_id' => $apiData['VEHICLE_TERRITORY_ID'] ?? null,
            'driver_limit_id' => $model ? $model->driver_limit_id : ($apiData['driver_limit_id'] ?? null),
            'owner_orgname' => $apiData['ORGNAME'] ?? null,
            'owner_first_name' => $apiData['FIRST_NAME'] ?? null,
            'owner_last_name' => $apiData['LAST_NAME'] ?? null,
            'owner_middle_name' => $apiData['MIDDLE_NAME'] ?? null,
            'owner_pass_issued_by' => $apiData['PASSPORT_ISSUED_BY'] ?? null,
            'owner_pass_issue_date' => !empty($apiData['PASSPORT_ISSUE_DATE']) ? date('Y-m-d', strtotime($apiData['PASSPORT_ISSUE_DATE'])) : null,
            'owner_fy' => $apiData['FY'] ?? (
                $model ? detectOwnerTypeSmart(null, null, $model->vehicle_gov_number) : null
            ),
            'owner_is_pensioner' => $apiData['ISPENSIONER'] ?? PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER,
            'tech_pass_issue_date' => !empty($apiData['TECH_PASSPORT_ISSUE_DATE']) ? date('Y-m-d', strtotime($apiData['TECH_PASSPORT_ISSUE_DATE'])) : null,
            'vehicle_gov_number' => $items['vehicle_gov_number'] ?? ($model ? $model->vehicle_gov_number : null),
            'tech_pass_series' => $items['tech_pass_series'] ?? null,
            'tech_pass_number' => $items['tech_pass_number'] ?? null,
            'vehicle_model_name' => $apiData['MODEL_NAME'] ?? null,
            'vehicle_marka_id' => $apiData['MARKA_ID'] ?? null,
            'vehicle_model_id' => $apiData['MODEL_ID'] ?? null,
            'vehicle_type_id' => $apiData['VEHICLE_TYPE_ID'] ?? null,
            'vehicle_issue_year' => $apiData['ISSUE_YEAR'] ?? null,
            'vehicle_body_number' => $apiData['BODY_NUMBER'] ?? null,
            'vehicle_engine_number' => $apiData['ENGINE_NUMBER'] ?? null,
            'owner_pinfl' => $apiData['PINFL'] ?? null,
            'owner_inn' => $apiData['INN'] ?? null,
            'owner_pass_sery' => $apiData['PASSPORT_SERIES'] ?? null,
            'owner_pass_num' => $apiData['PASSPORT_NUMBER'] ?? null,
            'owner_region' => $apiData['REGION_ID'] ?? null,
            'owner_district' => $apiData['DISTRICT_ID'] ?? null,
            'owner_address' => $apiData['ADDRESS'] ?? null,
        ];

        // Birthday ni aniqlash
        if (!empty($apiData['BIRTHDAY'])) {
            $newData['owner_birthday'] = $apiData['BIRTHDAY'];
        } elseif (!empty($apiData['PINFL'])) {
            $newData['owner_birthday'] = _getBirthdayFromPinfl($apiData['PINFL']);
        }

        // Mavjud session bilan merge qilish
        $result = self::mergeToSession('model_osgo_vehicle', $newData);

        return $result;
    }

    /**
     * API dan olingan calc ma'lumotlarini sessionga saqlash
     *
     * @param array $apiData - API dan qaytgan ma'lumot
     * @param PolicyOsgo $model - Model
     * @return array - Saqlangan ma'lumotlar
     */
    public static function saveCalcDataToSession(array $apiData, PolicyOsgo $model): array
    {
        $session = \Yii::$app->session;
        if (!$session->isActive) {
            $session->open();
        }

        // owner_fy ni aniqlash - API dan kelgan bo'lsa ishlatamiz, aks holda detectOwnerTypeSmart
        $owner_fy = $apiData['FY'] ?? detectOwnerTypeSmart(null, null, $model->vehicle_gov_number);


        $newData = [
            'vehicle_gov_number' => $model->vehicle_gov_number ?? null,
            'vehicle_type_id' => !empty($model->vehicle_type_id) ? $model->vehicle_type_id : null,
            'tech_pass_series' => $model->tech_pass_series ?? null,
            'tech_pass_number' => $model->tech_pass_number ?? null,
            'driver_limit_id' => $model->driver_limit_id ?? PolicyOsgo::DEFAULT_DRIVER_LIMIT,
            'vehicle_owner_type' => $model->vehicle_owner_type ?? null,
            'owner_pinfl' => $model->owner_pinfl ?? null,
            'owner_inn' => $model->owner_inn ?? null,
            'region_id' => $apiData['USE_TERRITORY'] ?? $model->useTerritoryIdByGovNum ?? $model->region_id,
            'owner_fy' => $owner_fy,
        ];

        $result = self::mergeToSession('model_osgo_calc', $newData);

        return $result;
    }

    /**
     * Mavjud session ma'lumotlari bilan yangi ma'lumotlarni birlashtirish
     * Null/bo'sh qiymatlar mavjud qiymatlar ustiga yozilmaydi
     *
     * @param string $sessionKey - Session kaliti
     * @param array $newData - Yangi ma'lumotlar
     * @return array - Birlashtirilgan ma'lumotlar
     */
    public static function mergeToSession(string $sessionKey, array $newData): array
    {
        $session = \Yii::$app->session;
        if (!$session->isActive) {
            $session->open();
        }

        // Mavjud session ma'lumotlarini olish
        $existingData = $session->has($sessionKey) ? (array)$session->get($sessionKey) : [];

        // Yangi ma'lumotlardan faqat null/bo'sh bo'lmaganlarini olish
        $filteredNewData = self::filterEmptyValues($newData);

        // Mavjud ma'lumotlar ustiga yangilarini qo'shish
        // array_merge: yangi qiymat mavjudni ustiga yozadi
        // Lekin biz faqat bo'sh bo'lmagan yangi qiymatlarni qo'shamiz
        $mergedData = array_merge($existingData, $filteredNewData);

        // Sessionga saqlash
        $session[$sessionKey] = $mergedData;

        return $mergedData;
    }

    /**
     * Null, bo'sh string va 0 (agar int bo'lmasa) qiymatlarni filtrlash
     *
     * @param array $data
     * @return array
     */
    public static function filterEmptyValues(array $data): array
    {
        return array_filter($data, function ($value, $key) {
            // null qiymatlarni o'tkazmaymiz
            if ($value === null) {
                return false;
            }
            // Bo'sh stringlarni o'tkazmaymiz
            if ($value === '') {
                return false;
            }
            // 0 qiymatni owner_fy va boshqa raqamli maydonlar uchun o'tkazamiz
            // Chunki owner_fy = 0 jismoniy shaxs ma'nosini beradi
            if ($value === 0 || $value === '0') {
                // Bu maydonlar uchun 0 qiymat valid
                $zeroAllowedFields = ['owner_fy', 'owner_is_pensioner', 'driver_limit_id', 'vehicle_issue_year'];
                return in_array($key, $zeroAllowedFields);
            }
            return true;
        }, ARRAY_FILTER_USE_BOTH);
    }

    /**
     * Session ma'lumotlarini tozalash
     *
     * @param array $keys - Tozalanadigan session kalitlari
     */
    public static function clearSessionData(array $keys = []): void
    {
        $session = \Yii::$app->session;
        if (!$session->isActive) {
            $session->open();
        }

        $defaultKeys = ['model_osgo_calc', 'model_osgo_vehicle', 'session_osgo_applicant', 'model_osgo_drivers', 'osgo_manual_mode'];
        $keysToRemove = !empty($keys) ? $keys : $defaultKeys;

        foreach ($keysToRemove as $key) {
            $session->remove($key);
        }
    }

    /**
     * PINFL API dan olingan haydovchi ma'lumotlarini sessionga saqlash
     *
     * @param array $apiData - Provider::getDriverSummaryData() dan qaytgan ma'lumot
     * @param int|string $driverId - Haydovchi indeksi
     * @param array $items - pinfl, pass_series, pass_number
     * @return array - Saqlangan ma'lumotlar
     */
    public static function saveDriverDataToSession(array $apiData, $driverId, array $items = []): array
    {
        $session = \Yii::$app->session;
        if (!$session->isActive) {
            $session->open();
        }

        $newData = [
            'first_name' => $apiData['FIRST_NAME_LATIN'] ?? null,
            'last_name' => $apiData['LAST_NAME_LATIN'] ?? null,
            'middle_name' => $apiData['MIDDLE_NAME_LATIN'] ?? null,
            'pass_issued_by' => $apiData['PASSPORT_ISSUED_BY'] ?? null,
            'pass_issue_date' => $apiData['PASSPORT_ISSUE_DATE'] ?? null,
            'pinfl' => $apiData['PINFL'] ?? ($items['pinfl'] ?? null),
            'pass_sery' => $items['pass_series'] ?? null,
            'pass_num' => $items['pass_number'] ?? null,
        ];

        // Birthday ni aniqlash
        if (!empty($apiData['BIRTH_DATE'])) {
            $newData['birthday'] = $apiData['BIRTH_DATE'];
        } elseif (!empty($apiData['PINFL'])) {
            $newData['birthday'] = _getBirthdayFromPinfl($apiData['PINFL']);
        }

        // Haydovchilik guvohnomasi
        if (!empty($apiData['LICENSE_SERIA'])) {
            $newData['license_series'] = $apiData['LICENSE_SERIA'];
        }
        if (!empty($apiData['LICENSE_NUMBER'])) {
            $newData['license_number'] = $apiData['LICENSE_NUMBER'];
        }
        if (!empty($apiData['ISSUE_DATE'])) {
            $newData['license_issue_date'] = date('Y-m-d', strtotime($apiData['ISSUE_DATE']));
        }

        // Mavjud drivers sessionni olish va yangilash
        $session_osgo_drivers = $session->has('model_osgo_drivers') ? $session->get('model_osgo_drivers') : [];

        // Mavjud driver ma'lumotlari bilan merge qilish
        $existingDriverData = $session_osgo_drivers[$driverId] ?? [];
        $filteredNewData = self::filterEmptyValues($newData);
        $session_osgo_drivers[$driverId] = array_merge($existingDriverData, $filteredNewData);

        $session['model_osgo_drivers'] = $session_osgo_drivers;

        return $session_osgo_drivers[$driverId];
    }

    /**
     * PINFL API dan olingan owner ma'lumotlarini sessionga saqlash
     * Bu method getDriverSummaryData API dan kelgan ma'lumotlar uchun
     * (field nomlari: FIRST_NAME_LATIN, OBLAST, BIRTH_DATE va h.k.)
     *
     * @param array $apiData - Provider::getDriverSummaryData() dan qaytgan ma'lumot
     * @param array $items - pass_series, pass_number
     * @return array - Saqlangan ma'lumotlar
     */
    public static function saveOwnerDataFromPinfl(array $apiData, array $items = []): array
    {
        $session = \Yii::$app->session;
        if (!$session->isActive) {
            $session->open();
        }

        $newData = [
            'owner_pass_sery' => $items['pass_series'] ?? null,
            'owner_pass_num' => $items['pass_number'] ?? null,
            'owner_is_pensioner' => $apiData['ISPENSIONER'] ?? null,
            'owner_first_name' => $apiData['FIRST_NAME_LATIN'] ?? null,
            'owner_last_name' => $apiData['LAST_NAME_LATIN'] ?? null,
            'owner_middle_name' => $apiData['MIDDLE_NAME_LATIN'] ?? null,
            'owner_pass_issued_by' => $apiData['PASSPORT_ISSUED_BY'] ?? ($apiData['ISSUED_BY'] ?? null),
            'owner_region' => is_numeric($apiData['OBLAST'] ?? null) ? $apiData['OBLAST'] : null,
            'owner_district' => $apiData['RAYON'] ?? null,
            'owner_address' => $apiData['ADDRESS'] ?? null,
        ];

        // Birthday ni aniqlash
        if (!empty($apiData['BIRTH_DATE'])) {
            $newData['owner_birthday'] = $apiData['BIRTH_DATE'];
        } elseif (!empty($apiData['PINFL'])) {
            $newData['owner_birthday'] = _getBirthdayFromPinfl($apiData['PINFL']);
        }

        // Passport ma'lumotlari
        if (!empty($apiData['PASSPORT_SERIES'])) {
            $newData['owner_pass_sery'] = $apiData['PASSPORT_SERIES'];
        }
        if (!empty($apiData['PASSPORT_NUMBER'])) {
            $newData['owner_pass_num'] = $apiData['PASSPORT_NUMBER'];
        }
        if (!empty($apiData['PASSPORT_ISSUE_DATE'])) {
            $newData['owner_pass_issue_date'] = $apiData['PASSPORT_ISSUE_DATE'];
        }
        if (!empty($apiData['START_DATE'])) {
            $newData['owner_pass_issue_date'] = date('Y-m-d', strtotime($apiData['START_DATE']));
        }

        // Mavjud session bilan merge qilish
        $result = self::mergeToSession('model_osgo_vehicle', $newData);

        return $result;
    }

    /**
     * Kompaniyaga tegishli Telegram guruhga xatolik xabarini yuborish
     * @param int $companyId Kompaniya ID si
     * @param string $requestUrl So'rov yuborilgan URL
     * @param array $requestData So'rov ma'lumotlari
     * @param array $responseData Javob ma'lumotlari
     * @return bool
     */
    public static function sendCompanyTelegramError($companyId, $requestUrl, $requestData, $responseData)
    {
        $chatId = null;
        $markUser = '';

        switch ($companyId) {
            case Company::COMPANY_KS:
                $chatId = Company::COMPANY_KS_CHAT_ID;
                $markUser = Company::COMPANY_KS_CHAT_MARK_USER;
                break;
            case Company::COMPANY_NEO:
                $chatId = Company::COMPANY_NEO_CHAT_ID;
                $markUser = Company::COMPANY_NEO_CHAT_MARK_USER;
                break;
            case Company::COMPANY_MY:
                $chatId = Company::COMPANY_MY_CHAT_ID;
                $markUser = Company::COMPANY_MY_CHAT_MARK_USER;
                break;
            case Company::COMPANY_EUROASIA:
                $chatId = Company::COMPANY_EUROASIA_CHAT_ID;
                $markUser = Company::COMPANY_EUROASIA_CHAT_MARK_USER;
                break;
            case Company::COMPANY_GROSS:
                $chatId = Company::COMPANY_GROSS_CHAT_ID;
                $markUser = Company::COMPANY_GROSS_CHAT_MARK_USER;
                break;
            case Company::COMPANY_KAFOLAT:
                $chatId = Company::COMPANY_KAFOLAT_CHAT_ID;
                $markUser = Company::COMPANY_KAFOLAT_CHAT_MARK_USER;
                break;
            case Company::COMPANY_ALSKOM:
                $chatId = Company::COMPANY_ALSKOM_CHAT_ID;
                $markUser = Company::COMPANY_ALSKOM_CHAT_MARK_USER;
                break;
            default:
                return false;
        }

        if (empty($chatId)) {
            return false;
        }

        $appName = \Yii::$app->name;
        $message = "<b>$appName:</b>\n\n";
        $message .= "<b>🔗 URL:</b>\n<code>{$requestUrl}</code>\n\n";
        $message .= "<b>📤 REQUEST:</b>\n<pre>" . json_encode($requestData, JSON_UNESCAPED_UNICODE) . "</pre>\n\n";
        $message .= "<b>📥 RESPONSE:</b>\n<pre>" . json_encode($responseData, JSON_UNESCAPED_UNICODE) . "</pre>\n\n";
        $message .= $markUser;

        sendTelegramData('sendMessage', [
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'HTML'
        ]);

        return true;
    }


    /**
     * Transport vositasini API orqali tekshirish
     *
     * @param array $items ['tech_pass_series', 'tech_pass_number', 'vehicle_gov_number']
     * @param int $retryCount Retry urinishlar soni (ichki ishlatish uchun)
     * @return array ['status', 'found', 'vehicle_type_id', 'fizur', 'owner_pinfl', 'owner_inn', 'ERROR', 'ERROR_MESSAGE', 'fondcode', 'fondmessage']
     */
    public static function _checkVehicle($items = [], int $retryCount = 0): array
    {
        $maxRetries = 3;

        $response = [
            'status' => 'ERROR',
            'found' => false,
            'vehicle_type_id' => -1,
            'fizur' => 0,
            'owner_pinfl' => null,
            'owner_inn' => null,
            'owner_fy' => 0, // 0 - fiz, 1 - yur
            'ERROR' => 0,
            'ERROR_MESSAGE' => null,
            'fondcode' => null,
            'fondmessage' => null,
            'retry_count' => $retryCount,
        ];

        if (empty($items['tech_pass_series']) || empty($items['tech_pass_number']) || empty($items['vehicle_gov_number'])) {
            $response['ERROR'] = 422;
            $response['ERROR_MESSAGE'] = Yii::t('policy', 'Ma\'lumotlar to\'liq kiritilmagan');
            return $response;
        }

        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl(EBASE_URL_MYINSURANCE);
        $handBookService->setLogin(Yii::$app->params["myinsurance_api_username"]);
        $handBookService->setPassword(Yii::$app->params["myinsurance_api_password"]);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        $handBookService->setMethod('osago/check_avto');

        $params = [
            'techSeria' => mb_strtoupper($items['tech_pass_series']),
            'techNumber' => mb_strtoupper($items['tech_pass_number']),
            'govNumber' => mb_strtoupper($items['vehicle_gov_number']),
        ];
        $handBookService->setParams($params);

        $requestUrl = $handBookService->baseUrl . $handBookService->method;

        try {
            $data = $handBookService->sendRequestIns();

            if (!empty($data) && is_array($data)) {
                // fondcode va fondmessage ni response ga qo'shish
                $response['fondcode'] = $data['fondcode'] ?? null;
                $response['fondmessage'] = $data['fondmessage'] ?? null;
                $response['vehicle_type_id'] = !empty($data['vehicle_type_id']) ? abs($data['vehicle_type_id']) : null;

                // fondcode 503 - tizimda uzilish
                if ((isset($data['fondcode']) && ($data['fondcode'] == 503 || $data['fondcode'] == 504)) || (isset($data['ERROR']) && ($data['ERROR'] == 503 || $data['ERROR'] == 504))) {
                    // Retry logic - 3 marta urinish
                    if ($retryCount < $maxRetries - 1) {
                        // 0.5 soniya kutib, qayta urinish
                        usleep(500000);
                        return self::_checkVehicle($items, $retryCount + 1);
                    }

                    // 3 ta urinishdan keyin ham xatolik
                    $response['status'] = 'SUCCESS';
                    $response['found'] = false;
                    $response['ERROR'] = 503;
                    $response['ERROR_MESSAGE'] = \common\components\InsuranceErrorParser::getSimpleMessage([
                        'error_type' => \common\components\InsuranceErrorParser::ERROR_TYPE_SERVICE_UNAVAILABLE,
                        'fondcode' => 503,
                    ]);
                    $response['retry_exhausted'] = true;

                    // Log qilish
                    Yii::warning("_checkVehicle: 503 error after {$maxRetries} retries. Items: " . json_encode($items), __METHOD__);

                    Provider::sendCompanyTelegramError(Company::COMPANY_MY, $requestUrl, $params, $data);

                    return $response;
                }

                // fondcode 404 - transport vositasi topilmadi
                if (isset($data['fondcode']) && $data['fondcode'] == 404) {
                    $response['status'] = 'SUCCESS';
                    $response['found'] = false;
                    $response['ERROR'] = 404;
                    $response['ERROR_MESSAGE'] = \common\components\InsuranceErrorParser::getSimpleMessage([
                        'error_type' => \common\components\InsuranceErrorParser::ERROR_TYPE_VEHICLE_NOT_FOUND,
                        'fondcode' => 404,
                        'fondmessage' => $data['fondmessage'] ?? null,
                    ]);

                    Provider::sendCompanyTelegramError(Company::COMPANY_MY, $requestUrl, $params, $data);

                    return $response;
                }

                // Muvaffaqiyatli natija
                if (isset($data['status']) && $data['status'] === 'SUCCESS' && isset($data['found']) && $data['found'] === true) {
                    $response['status'] = 'SUCCESS';
                    $response['found'] = true;
                    $response['vehicle_type_id'] = $data['vehicle_type_id'] ?? 1;
                    $response['fizur'] = $data['fizur'] ?? 0;
                    $response['owner_fy'] = $data['fizur'] ?? 0; // 0 - fiz, 1 - yur

                    // Owner ma'lumotlarini olish
                    if (isset($data['fizur']) && $data['fizur'] == 1) {
                        // Yuridik shaxs - INN
                        $response['owner_inn'] = $data['ownerinn'] ?? null;
                        $response['owner_pinfl'] = null;
                    } else {
                        // Jismoniy shaxs - PINFL
                        $response['owner_pinfl'] = $data['ownerpinfl'] ?? null;
                        $response['owner_inn'] = null;
                    }

                    $response['ERROR'] = 0;

                    // Sessiyaga saqlash
                    $session = Yii::$app->session;
                    if (!$session->isActive) {
                        $session->open();
                    }
                    $session['vehicle_check_result'] = [
                        'vehicle_type_id' => $response['vehicle_type_id'],
                        'fizur' => $response['fizur'],
                        'owner_fy' => $response['owner_fy'],
                        'owner_pinfl' => $response['owner_pinfl'],
                        'owner_inn' => $response['owner_inn'],
                        'tech_pass_series' => mb_strtoupper($items['tech_pass_series']),
                        'tech_pass_number' => mb_strtoupper($items['tech_pass_number']),
                        'vehicle_gov_number' => mb_strtoupper($items['vehicle_gov_number']),
                        'timestamp' => date('Y-m-d H:i:s'),
                    ];

                } else {
                    // Boshqa xatoliklar
                    $response['status'] = 'SUCCESS';
                    $response['found'] = false;
                    $response['ERROR'] = $data['fondcode'] ?? 404;
                    $response['ERROR_MESSAGE'] = \common\components\InsuranceErrorParser::getSimpleMessage([
                        'error_type' => \common\components\InsuranceErrorParser::ERROR_TYPE_VEHICLE_NOT_FOUND,
                        'fondcode' => $data['fondcode'] ?? 404,
                    ]);

                    Provider::sendCompanyTelegramError(Company::COMPANY_MY, $requestUrl, $params, $data);

                }
            } else {
                $response['ERROR'] = 503;
                $response['ERROR_MESSAGE'] = Yii::t('policy', 'Ma`lumotlarni olishda xatolik yuz berdi. Qayta urining!');

                Provider::sendCompanyTelegramError(Company::COMPANY_MY, $requestUrl, $params, $response);

            }
        } catch (\Exception $e) {
            Yii::error("_checkVehicle error: " . $e->getMessage(), __METHOD__);
            $response['ERROR'] = 500;
            $response['ERROR_MESSAGE'] = Yii::t('policy', 'Serverda xatolik yuz berdi');

            Provider::sendCompanyTelegramError(Company::COMPANY_MY, $requestUrl, $params, ['response' => $response, 'e' => $e->getMessage(), 'method' => __METHOD__, ]);

        }

        return $response;
    }


    /**
     * Passport va tug'ilgan sana bo'yicha shaxsni API orqali tekshirish
     *
     * @param array $items ['pass_series', 'pass_number', 'birthday', 'driver_id']
     * @param int $retryCount Retry urinishlar soni (ichki ishlatish uchun)
     * @return array ['status', 'found', 'ERROR', 'ERROR_MESSAGE', 'fondcode', 'fondmessage']
     */
    public static function _checkPassportBirthday($items = [], int $retryCount = 0): array
    {
        $maxRetries = 3;

        $response = [
            'status' => 'ERROR',
            'found' => false,
            'ERROR' => 0,
            'ERROR_MESSAGE' => null,
            'fondcode' => null,
            'fondmessage' => null,
            'retry_count' => $retryCount,
        ];

        if (empty($items['pass_series']) || empty($items['pass_number']) || empty($items['birthday'])) {
            $response['ERROR'] = 422;
            $response['ERROR_MESSAGE'] = Yii::t('policy', 'Ma\'lumotlar to\'liq kiritilmagan');
            return $response;
        }

        // Birthday formatini YYYY-MM-DD ga o'zgartirish
        $birthday = $items['birthday'];
        if (preg_match('/^\d{2}\.\d{2}\.\d{4}$/', $birthday)) {
            $dt = \DateTime::createFromFormat('d.m.Y', $birthday);
            $birthday = $dt ? $dt->format('Y-m-d') : $birthday;
        }

        try {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_MYINSURANCE);
            $handBookService->setLogin(Yii::$app->params["myinsurance_api_username"]);
            $handBookService->setPassword(Yii::$app->params["myinsurance_api_password"]);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handBookService->setMethod('osago/check_pasp');

            $handBookService->setParams([
                'passportSeria' => mb_strtoupper($items['pass_series']),
                'passportNumber' => mb_strtoupper($items['pass_number']),
                'birthDate' => $birthday,
            ]);

            $data = $handBookService->sendRequestIns();

            if (!empty($data) && is_array($data)) {
                // fondcode va fondmessage ni response ga qo'shish
                $response['fondcode'] = $data['fondcode'] ?? null;
                $response['fondmessage'] = $data['fondmessage'] ?? null;

                // fondcode 503 - tizimda uzilish
                if (isset($data['fondcode']) && $data['fondcode'] == 503) {
                    // Retry logic - 3 marta urinish
                    if ($retryCount < $maxRetries - 1) {
                        // 0.5 soniya kutib, qayta urinish
                        usleep(500000);
                        return self::_checkPassportBirthday($items, $retryCount + 1);
                    }

                    // 3 ta urinishdan keyin ham xatolik
                    $response['status'] = 'SUCCESS';
                    $response['found'] = false;
                    $response['ERROR'] = 503;
                    $response['ERROR_MESSAGE'] = \common\components\InsuranceErrorParser::getSimpleMessage([
                        'error_type' => \common\components\InsuranceErrorParser::ERROR_TYPE_SERVICE_UNAVAILABLE,
                        'fondcode' => 503,
                    ]);
                    $response['retry_exhausted'] = true;

                    // Log qilish
                    Yii::warning("_checkPassportBirthday: 503 error after {$maxRetries} retries. Items: " . json_encode($items), __METHOD__);

                    return $response;
                }

                // fondcode 404 - ma'lumot topilmadi
                if (isset($data['fondcode']) && $data['fondcode'] == 404) {
                    $response['status'] = 'SUCCESS';
                    $response['found'] = false;
                    $response['ERROR'] = 404;
                    $response['ERROR_MESSAGE'] = \common\components\InsuranceErrorParser::getSimpleMessage([
                        'error_type' => \common\components\InsuranceErrorParser::ERROR_TYPE_PASSPORT_NOT_FOUND,
                        'fondcode' => 404,
                        'fondmessage' => $data['fondmessage'] ?? null,
                    ]);
                    return $response;
                }

                // Muvaffaqiyatli natija
                if (isset($data['status']) && $data['status'] === 'SUCCESS' && isset($data['found']) && $data['found'] === true) {
                    $response['status'] = 'SUCCESS';
                    $response['found'] = true;
                    $response['ERROR'] = 0;
                } else {
                    // Boshqa xatoliklar
                    $response['status'] = 'SUCCESS';
                    $response['found'] = false;
                    $response['ERROR'] = $data['fondcode'] ?? 404;
                    $response['ERROR_MESSAGE'] = \common\components\InsuranceErrorParser::getSimpleMessage([
                        'error_type' => \common\components\InsuranceErrorParser::ERROR_TYPE_PASSPORT_NOT_FOUND,
                        'fondcode' => $data['fondcode'] ?? 404,
                    ]);
                }
            } else {
                $response['ERROR'] = 503;
                $response['ERROR_MESSAGE'] = Yii::t('policy', 'Tizimda xatolik yuz berdi');
            }
        } catch (\Exception $e) {
            Yii::error("_checkPassportBirthday error: " . $e->getMessage(), __METHOD__);
            $response['ERROR'] = 500;
            $response['ERROR_MESSAGE'] = Yii::t('policy', 'Serverda xatolik yuz berdi');
        }

        return $response;
    }

}
