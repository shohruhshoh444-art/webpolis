<?php

namespace backend\modules\policy\models;

use backend\modules\handbook\models\HandbookFondRegion;
use Yii;
use yii\web\BadRequestHttpException;

class Provider
{
    const ENABLE_CALCULATE_INS_KS = true;
    const DEFAULT_OWNER_IS_PENSIONER = 1;

    /**
     * @throws BadRequestHttpException
     */
    public static function _getTechPassData($items=null, PolicyOsgo $model = null, $sessionName = null,$companyID = Company::COMPANY_DEFAULT)
    {
        $response = [];
        switch ($companyID){
            case Company::COMPANY_KS:
                $response = self::_getTechPassDataKSV2($items, $model,$sessionName);
                break;
        }
        return $response;
    }

    /**
     * @param $items
     * @return array|string[]
     */
    public static function _getPassBirthdayData($items=null,$companyID = Company::COMPANY_DEFAULT): ?array
    {
        $response = [];
        switch ($companyID){
            case Company::COMPANY_KS:
                $response = self::_getPassBirthdayDataKSV2($items);
                break;
        }
        return $response;
    }


    /**
     * @param null $items
     * @return array|string[]
     */
    public static function _getIsPensionerData($items=null,$companyID = Company::COMPANY_DEFAULT): array
    {
        $response = [];
        switch ($companyID){
            case Company::COMPANY_KS:
                $response = self::_getIsPensionerDataKSV2($items);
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
                $response = array_change_key_case($data,CASE_UPPER);
            } elseif (!empty($data['error'])) {
                $response['ERROR'] = $data['error'];
                $response['ERROR_MESSAGE'] = !empty($data['error_message']) ? $data['error_message'] : Yii::t('policy','Data not found by pinfl');
            } else {
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                _send_error("_getIsPensioner - ".$title, json_encode($data,JSON_UNESCAPED_UNICODE));
                $response['ERROR'] = 422;
                $response['ERROR_MESSAGE'] = $title;
            }

        }

        return $response;
    }
    public static function _getPassBirthdayDataKSV2($items=null): ?array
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
                $response = array_change_key_case($response,CASE_UPPER);
                $response['ADDRESS'] = !empty($response['ADDRESS']) ? $response['ADDRESS'] : null;
                $response['PINFL'] = null;
                $response['FULL_NAME_TMP'] = !empty($response['LAST_NAME']) ? $response['LAST_NAME'] : '';
                $response['FULL_NAME_TMP'] .= !empty($response['FIRST_NAME']) ? " ".$response['FIRST_NAME'] : '';
                $response['FULL_NAME_TMP'] .= !empty($response['MIDDLE_NAME']) ? " ".$response['MIDDLE_NAME'] : '';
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
            } else {
                $response = array_change_key_case($data,CASE_UPPER);
            }

        }

        return $response;
    }

    /**
     * @param null $items
     * @param PolicyOsgo|null $model
     * @param null $sessionName
     * @return array|mixed|string|string[]
     * @throws BadRequestHttpException
     */
    public static function _getTechPassDataKSV2($items=null, PolicyOsgo $model = null,$sessionName = null)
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
                    if (in_array($car_number_prefix, explode(',',$region->car_number_prefixes))) {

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

            $data = $handBookService->sendRequestIns();
            if (!empty($data) && is_array($data) && empty($data['error'])) {
                if (!empty($sessionName))
                {
                    $session = Yii::$app->session;
                    if (!$session->isActive) $session->open();

                    $session_osgo_vehicle = [
                        'region_id' => !empty($data['use_territory']) ? $data['use_territory'] : null,
                        'owner_orgname' => !empty($data['orgname']) ? $data['orgname'] : null,
                        'owner_first_name' => !empty($data['first_name']) ? $data['first_name'] : null,
                        'owner_last_name' => !empty($data['last_name']) ? $data['last_name'] : null,
                        'owner_middle_name' => !empty($data['middle_name']) ? $data['middle_name'] : null,
                        'owner_pass_issued_by' => !empty($data['passport_issued_by']) ? $data['passport_issued_by'] : null,
                        'owner_pass_issue_date' => !empty($data['passport_issued_date']) ? date('Y-m-d',strtotime($data['passport_issued_date'])) : null,
                        'owner_pinfl' => !empty($data['pinfl']) ? $data['pinfl'] : null,
                        'owner_inn' => !empty($data['inn']) ? $data['inn'] : null,
                        'owner_fy' => !is_null($data['fy']) ? $data['fy'] : null,
                        'owner_is_pensioner' => !empty($data['ispensioner']) ? $data['ispensioner'] : PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER,
                        'tech_pass_issue_date' => !empty($data['tech_passport_issue_date']) ? date('Y-m-d',strtotime($data['tech_passport_issue_date'])) : null,
                        'vehicle_gov_number' => !empty($items['vehicle_gov_number']) ? $items['vehicle_gov_number'] : null,
                        'tech_pass_series' => !empty($items['tech_pass_series']) ? $items['tech_pass_series'] : null,
                        'tech_pass_number' => !empty($items['tech_pass_number']) ? $items['tech_pass_number'] : null,
                        'vehicle_model_name' => !empty($data['model_name']) ? $data['model_name'] : null,
                        'vehicle_marka_id' => !empty($data['marka_id']) ? $data['marka_id'] : null,
                        'vehicle_model_id' => !empty($data['model_id']) ? $data['model_id'] : null,
                        'vehicle_type_id' => !empty($data['vehicle_type_id']) ? $data['vehicle_type_id'] : null,
                        'vehicle_issue_year' => !empty($data['issue_year']) ? $data['issue_year'] : null,
                        'vehicle_body_number' => !empty($data['body_number']) ? $data['body_number'] : null,
                        'vehicle_engine_number' => !empty($data['engine_number']) ? $data['engine_number'] : null,
                    ];
                    if (!empty($data['birthday'])) {
                        $session_osgo_vehicle['owner_birthday'] = $data['birthday'];
                    } elseif(!empty($data['pinfl'])) {
                        $session_osgo_vehicle['owner_birthday'] = _getBirthdayFromPinfl($data['pinfl']);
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
                    if (!empty($data['district_id'])) {
                        $session_osgo_vehicle['owner_district'] = $data['district_id'];
                    }
                    $session[$sessionName] = $session_osgo_vehicle;
                }
                $modelOsgo = empty($model) ? new PolicyOsgo() : $model;
                if (!empty($model->vehicle_type_id) && !empty($data['vehicle_type_id']) && PolicyOsgo::CALC_TYPE_SECOND) {
                    $modelOsgo->vehicle_type_id = $data['vehicle_type_id'];
                }

                $response = $data;
                $response = array_change_key_case($response, CASE_UPPER);
                $response['VEHICLE_TYPE_NAME'] = $modelOsgo->getVehicleTypesList($data['vehicle_type_id']);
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
//                if (!empty($didox_tin)) {
//                    $didox_data = self::_getDidoxTinData($didox_tin);
//                    if ( (!is_null($data['FY']) && $data['FY'] == 0) && !empty($didox_data['passSeries']) && !empty($didox_data['passNumber'])) {
//                        $response['PASSPORT_SERIES'] = trim(mb_strtoupper($didox_data['passSeries']));
//                        $response['PASSPORT_NUMBER'] = trim(mb_strtoupper($didox_data['passNumber']));
//                        $response['PASSPORT_ISSUED_BY'] = trim(mb_strtoupper($didox_data['passOrg']));
//                        $response['PASSPORT_ISSUE_DATE'] = trim(mb_strtoupper($didox_data['passIssueDate']));
//                        $response['ADDRESS'] = trim(mb_strtoupper($didox_data['address']));
//                    }
//                }
                if (!empty($response['PINFL']) && !empty($response['PASSPORT_SERIES']) && !empty($response['PASSPORT_NUMBER'])) {
                    $items_pinfl = [
                        'pinfl' => !empty($response['PINFL']) ? trim($response['PINFL']) : '',
                        'pass_series' => !empty($response['PASSPORT_SERIES']) ? trim($response['PASSPORT_SERIES']) : '',
                        'pass_number' => !empty($response['PASSPORT_NUMBER']) ? trim($response['PASSPORT_NUMBER']) : '',
                    ];
                    $pinfl_data = self::_getPassPersonalIDDataKSV2($items_pinfl);
                    if ( !empty($pinfl_data['LAST_NAME_LATIN']) && !empty($pinfl_data['FIRST_NAME_LATIN'])) {
                        $response['REGION_ID'] = !empty($pinfl_data['OBLAST']) ? $pinfl_data['OBLAST'] : $_region_id;
                        $response['DISTRICT_ID'] = !empty($pinfl_data['RAYON']) ? $pinfl_data['RAYON'] : $_district_id;
                        $response['BIRTHDAY'] = !empty($pinfl_data['BIRTH_DATE']) ? $pinfl_data['BIRTH_DATE'] : $response['BIRTHDAY'];
                        $response['ISPENSIONER'] = !is_null($pinfl_data['ISPENSIONER']) ? $pinfl_data['ISPENSIONER'] : PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER;
                        $items_discount = [
                            'pinfl' => !empty($response['PINFL']) ? trim($response['PINFL']) : '',
                            'govNumber' => !empty($items['vehicle_gov_number']) ? $items['vehicle_gov_number'] : '',
                        ];
                        if ($response['ISPENSIONER'] != self::DEFAULT_OWNER_IS_PENSIONER) {
                            $discount_data = self::_getProvidedDiscountsDataKSV2($items_discount);
                            if ( !empty($discount_data['POLICY']) && !empty($discount_data['GOVNUMBER'])) {
                                $response['ISPENSIONER'] = PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER;
                                $response['ERROR_MESSAGE'] = Yii::t('policy', 'Sizda siylov mavjud, lekin foydalana olmaysiz! Sababi {policy} raqamli polisni {car_number} avtomoshina uchun ishlatgansiz',[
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
            } elseif (!empty($data)) {
                $response = array_change_key_case($data,CASE_UPPER);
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

    /**
     * @param $items
     * @return array|string[]
     */
    public static function _getProvidedDiscountsDataKSV2($items=null): array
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
                $response = array_change_key_case($data,CASE_UPPER);
            } elseif (!empty($data['error'])) {
                $response['ERROR'] = $data['error'];
                $response['ERROR_MESSAGE'] = !empty($data['error_message']) ? $data['error_message'] : Yii::t('policy','Data not found by pinfl');
            } else {
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                _send_error("_getProvidedDiscounts - ".$title, json_encode($data,JSON_UNESCAPED_UNICODE));
                $response['ERROR'] = 422;
                $response['ERROR_MESSAGE'] = $title;
            }

        }

        return $response;
    }

    /**
     * @param $items
     * @return array|string[]
     */
    public static function _getPassPersonalIDDataKSV2($items=null): array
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
                $response = array_change_key_case($data,CASE_UPPER);
            } elseif (!empty($data['error'])) {
                $response['ERROR'] = $data['error'];
                $response['ERROR_MESSAGE'] = !empty($data['error_message']) ? $data['error_message'] : Yii::t('policy','Data not found by pinfl');
            } else {
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                _send_error("_getPassPersonalIDData - ".$title, json_encode($data,JSON_UNESCAPED_UNICODE));
                $response['ERROR'] = 422;
                $response['ERROR_MESSAGE'] = $title;
            }

        }

        return $response;
    }

    /**
     * @param null $items
     * @return array|string[]
     */
    public static function _getDriverLicenseDataKSV2($items=null): array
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
            if(!empty($data)) {
                $response = array_change_key_case($data,CASE_UPPER);
            }

        }

        return $response;
    }


    public static function _getDriverSummaryDataKSV2($items=null): array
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
            if(!empty($data)) {
                if (empty($data['last_name_latin']) && empty($data['first_name_latin']) && empty($data['middle_name_latin']))
                {
                    $data['error'] = 400;
                    $data['error_message'] = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                }
                $response = array_change_key_case($data,CASE_UPPER);
            }

        }

        return $response;
    }
}