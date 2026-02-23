<?php
namespace console\controllers;

use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\handbook\models\HandbookOked;
use backend\modules\policy\models\CheckPolicy;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\HandbookCountry;
use backend\modules\policy\models\HandBookIns;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\PolicySportList;
use backend\modules\policy\models\PolicySportProgram;
use backend\modules\policy\models\PolicySportRate;
use backend\modules\policy\models\PolicyTravelAbroadType;
use backend\modules\policy\models\PolicyTravelMultiDays;
use backend\modules\policy\models\PolicyTravelProgram;
use backend\modules\policy\models\PolicyTravelProgramToCountry;
use backend\modules\policy\models\PolicyTravelProgramToRisk;
use backend\modules\policy\models\PolicyTravelPurpose;
use backend\modules\policy\models\PolicyTravelRisk;
use common\library\payment\models\PaymentTransaction;
use Yii;
use yii\console\Controller;
use yii\db\Expression;
use yii\httpclient\Client;

/**
 * This command echoes the first argument that you have entered.
 *
 * This command is provided as an example for you to learn how to create console commands.
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 2.0
 */
class CheckInsController extends Controller
{
    public $lang = 'ru';
    public $param;
    public $type = 'additional';
    public $days = 1;

    public function options($actionID)
    {
        return ['lang', 'param', 'type', 'days'];
    }

    public function optionAliases()
    {
        return ['l' => 'lang', 'p' => 'param', 't' => 'type', 'd' => 'days'];
    }

    /**
     * This command echoes what you have entered as the message.
     * @param string $message the message to be echoed.
     */
    public function actionIndex($message = 'hello world')
    {
        echo $this->lang . "\n";
    }

    public function actionCheckAnketaStatus()
    {
        $null = new Expression('NULL');
        $days = intval($this->days);
        $a_day_ago = ($this->type == 'force') ? 0 : (time() - $days * 24 * 60 * 60);
        $models = PolicyOsgo::find()
            ->where(['is not', 'ins_anketa_id', $null])
            ->andWhere(['is', 'policy_series', $null])
            ->andWhere(['>', 'created_at', $a_day_ago])
            ->select(['id'])
            ->all();

        $count = count($models);
        if ($count === 0) {
            echo "No records found\n";
            return 0;
        }

        if (!empty($models)) {
            /* @var $model PolicyOsgo */
            foreach ($models as $model) {
                $_h_tmp = _model_encrypt($model);

                Yii::$app->queue->push(new \console\jobs\CheckAnketaStatusJob([
                    'hash' => $_h_tmp,
                ]));
            }
        }


        $appName = Yii::$app->name;
        $message = "{$appName}\nCRON job worked\n for {$count} items\n";
        $message .= "{$appName}\nQueue job created\n{$count} items queued\n";

//        if ($count) {
//            sendTelegramData('sendMessage', [
//                'chat_id' => CHAT_ID_ME,
//                'text' => $message,
//                'parse_mode' => 'HTML'
//            ]);
//        }

        echo $message;

        return 0;
    }

    public function actionCheckPolicyPeriod()
    {
        $null = new Expression('NULL');
        $before = date('Y-m-d');
        $after = date('Y-m-d', strtotime("+3 days"));
        $models = PolicyOsgo::find()
            ->where(['is not', 'policy_series', $null])
            ->andWhere(['between', 'end_date', $before, $after])
            ->orderBy(['end_date' => SORT_ASC])
            ->all();
        $after20 = date('Y-m-d', strtotime("+20 days"));
        $models20 = PolicyOsgo::find()
            ->where(['is not', 'policy_series', $null])
            ->andWhere(['end_date' => $after20])
            ->orderBy(['end_date' => SORT_ASC])
            ->all();
        $counter = 0;
        if (!empty($models)) {
            /* @var $model PolicyOsgo */
            foreach ($models as $model) {
                if (!empty($model->botUser->status) && $model->sendPolicyPeriodInfoMessage()) {
                    $counter++;
                }
            }
        }

        if (!empty($models20)) {
            /* @var $model PolicyOsgo */
            foreach ($models20 as $model) {
                if (!empty($model->botUser->status) && $model->sendPolicyPeriodInfoMessage()) {
                    $counter++;
                }
            }
        }

        $appName = Yii::$app->name;
        $message = "{$appName}\nCRON job worked\n{$counter} policy ened\n For dates: {$before} - {$after}";

        if ($counter) {
            sendTelegramData('sendMessage', [
                'chat_id' => CHAT_ID_ME,
                'text' => $message,
                'parse_mode' => 'HTML'
            ]);
        }

        echo $message;
        return 0;
    }

    public function actionCheckBirthdays()
    {
        $null = new Expression('NULL');
        $a_day_ago = ($this->type=='force') ? 0 :  (time()-24*60*60*30);
        $models = PolicyOsgo::find()
            ->where(['is not', 'ins_anketa_id', $null])
            ->andWhere(['is', 'policy_series', $null])
            ->andWhere(['>', 'created_at', $a_day_ago])
            ->all();
        $counter = 0;
//        if (!empty($models)) {
//            foreach ($models as $model) {
//                if (!empty($model->policyOrder)) {
//                    $_h_tmp = _model_encrypt($model);
//                    $response = CheckPolicy::_checkPayment($_h_tmp);
//                    if (!empty($response['status'])) {
//                        $counter++;
//                    }
//                }
//            }
//        }

        $appName = Yii::$app->name;
        $message = "{$appName}\nCRON job worked\n{$counter} items updated\n";

        if ($counter) {
            sendTelegramData('sendMessage', [
                'chat_id' => CHAT_ID_ME,
                'text' => $message,
                'parse_mode' => 'HTML'
            ]);
        }

        echo $message;
        return 0;
    }

    public function actionHandbookUpdaterMY(): int
    {
        $appName = Yii::$app->name;
        $date = date('d.m.Y H:i:s');
        $message_full = "{$appName}\nCRON MY job worked at <b>{$date}</b>\n";
        $message = null;

        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl(EBASE_URL_MYINSURANCE);
        $handBookService->setLogin(Yii::$app->params['myInsuranceLogin']);
        $handBookService->setPassword(Yii::$app->params['myInsurancePassword']);

        // GET MULTI DAYS
        $handBookService->setMethod(HandBookIns::METHOD_GET_TRAVEL_MULTI_DAYS_MY);
        $handBookService->setLanguage('ru');
        $data = $handBookService->sendRequestIns();
        if (!empty($data) && is_array($data) && (!isset($data['result']) || $data['result'] == 0)) {
            $items = $data['items'] ?? $data;
            if (is_array($items)) {
                $counter = 0;
                foreach ($items as $key_r => $dataItem) {
                    if (isset($dataItem['id'])) {
                        $ins_id = $dataItem['id'];
                        $ins_name = trim($dataItem['name'] ?? '');
                        $days = intval($dataItem['day'] ?? 0);
                        
                        $condition = ['ins_id' => $ins_id];
                        $model = PolicyTravelMultiDays::findOne($condition) ?:
                            new PolicyTravelMultiDays([
                                'ins_id' => $ins_id,
                                'status' => PolicyTravelMultiDays::STATUS_ACTIVE,
                            ]);

                        $model->days = $days;
                        $model->name_ru = $ins_name;
                        $model->name_uz = $ins_name;
                        $model->name_en = $ins_name;
                        $model->weight = $key_r;
                        if ($model->isNewRecord || $model->isAttributeChanged('name_ru') || $model->isAttributeChanged('days')) {
                            if ($model->save()) {
                                $counter++;
                            } else {
                                $title = "CheckInsController actionHandbookUpdaterMY MultiDays model saved";
                                _send_error($title, json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                            }
                        }
                    }
                }
                if ($counter) {
                    $message .= "<b>{$counter}</b> travel MY MULTI DAYS items updated\n";
                }
            }
        }

        // GET ABROAD TYPES
        $handBookService->setMethod(HandBookIns::METHOD_GET_TRAVEL_ABROAD_TYPE_MY);
        $data = $handBookService->sendRequestIns();
        if (!empty($data) && is_array($data) && (!isset($data['result']) || $data['result'] == 0)) {
            $items = $data['items'] ?? $data;
            if (is_array($items)) {
                $counter = 0;
                foreach ($items as $key_r => $dataItem) {
                    if (isset($dataItem['id'])) {
                        $ins_id = $dataItem['id'];
                        $ins_name = trim($dataItem['name'] ?? '');

                        $condition = ['ins_id' => $ins_id];
                        $model = PolicyTravelAbroadType::findOne($condition) ?:
                            new PolicyTravelAbroadType([
                                'ins_id' => $ins_id,
                                'status' => PolicyTravelAbroadType::STATUS_ACTIVE,
                            ]);

                        $model->name_ru = $ins_name;
                        $model->name_uz = $ins_name;
                        $model->name_en = $ins_name;
                        $model->weight = $key_r;
                        if ($model->isNewRecord || $model->isAttributeChanged('name_ru')) {
                            if ($model->save()) {
                                $counter++;
                            } else {
                                $title = "CheckInsController actionHandbookUpdaterMY ABROAD TYPES model saved";
                                _send_error($title, json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                            }
                        }
                    }
                }
                if ($counter) {
                    $message .= "<b>{$counter}</b> travel MY ABROAD TYPES items updated\n";
                }
            }
        }

        // GET ABROAD_ACTIVITY
        $handBookService->setMethod(HandBookIns::METHOD_GET_TRAVEL_ABROAD_ACTIVITY_MY);
        $data = $handBookService->sendRequestIns();
        if (!empty($data) && is_array($data) && (!isset($data['result']) || $data['result'] == 0)) {
            $items = $data['items'] ?? $data;
            if (is_array($items)) {
                $counter = 0;
                foreach ($items as $key_r => $dataItem) {
                    if (isset($dataItem['id'])) {
                        $ins_id = $dataItem['id'];
                        $ins_name = trim($dataItem['name'] ?? '');

                        $condition = ['ins_id' => $ins_id];
                        $model = PolicyTravelPurpose::findOne($condition) ?:
                            new PolicyTravelPurpose([
                                'ins_id' => $ins_id,
                                'status' => PolicyTravelPurpose::STATUS_ACTIVE,
                            ]);

                        $model->name_ru = $ins_name;
                        $model->name_uz = $ins_name;
                        $model->name_en = $ins_name;
                        $model->weight = $key_r;
                        if ($model->isNewRecord || $model->isAttributeChanged('name_ru')) {
                            if ($model->save()) {
                                $counter++;
                            } else {
                                $title = "CheckInsController actionHandbookUpdaterMY ABROAD_ACTIVITY model saved";
                                _send_error($title, json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                            }
                        }
                    }
                }
                if ($counter) {
                    $message .= "<b>{$counter}</b> travel MY ABROAD_ACTIVITY items updated\n";
                }
            }
        }

        // GET ABROAD_PROGRAMS
        $handBookService->setMethod(HandBookIns::METHOD_POST_TRAVEL_PROGRAMS_MY); // Re-configured to GET in controller logic
        $data = $handBookService->sendRequestIns();
        if (!empty($data) && is_array($data) && (!isset($data['result']) || $data['result'] == 0)) {
            $items = $data['items'] ?? $data;
            if (is_array($items)) {
                $counter = 0;
                foreach ($items as $key_r => $dataItem) {
                    if (isset($dataItem['id'])) {
                        $ins_id = $dataItem['id'];
                        $ins_name = trim($dataItem['name'] ?? '');
                        $liability = floatval($dataItem['liability'] ?? 0);

                        $condition = ['ins_id' => $ins_id];
                        $model = PolicyTravelProgram::findOne($condition) ?:
                            new PolicyTravelProgram([
                                'ins_id' => $ins_id,
                                'status' => PolicyTravelProgram::STATUS_ACTIVE,
                            ]);

                        $model->name_ru = $ins_name;
                        $model->name_uz = $ins_name;
                        $model->name_en = $ins_name;
                        $model->liability = $liability;
                        $model->weight = $key_r;
                        if ($model->isNewRecord || $model->isAttributeChanged('name_ru') || $model->isAttributeChanged('liability')) {
                            if ($model->save()) {
                                // Update 'MEDEX' risk value
                                $modelTravelRisk = PolicyTravelRisk::findOne(['key' => 'MEDEX']);
                                if (!empty($modelTravelRisk->id)) {
                                    $conditionPR = ['policy_travel_program_id' => $model->id, 'policy_travel_risk_id' => $modelTravelRisk->id];
                                    $modelPR = PolicyTravelProgramToRisk::findOne($conditionPR) ?:
                                        new PolicyTravelProgramToRisk([
                                            'policy_travel_risk_id' => $modelTravelRisk->id,
                                            'policy_travel_program_id' => $model->id,
                                        ]);
                                    $modelPR->value = $liability;
                                    if ($modelPR->isNewRecord || $modelPR->isAttributeChanged('value')) {
                                        if (!$modelPR->save()) {
                                            $title = "CheckInsController actionHandbookUpdaterMY PolicyTravelProgramToRisk model saved";
                                            _send_error($title, json_encode($modelPR->errors, JSON_UNESCAPED_UNICODE));
                                        }
                                    }
                                }
                                $counter++;
                            } else {
                                $title = "CheckInsController actionHandbookUpdaterMY ABROAD_PROGRAMS model saved";
                                _send_error($title, json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                            }
                        }
                    }
                }
                if ($counter) {
                    $message .= "<b>{$counter}</b> travel MY ABROAD_PROGRAMS items updated\n";
                }
            }
        }

        // GET TRAVEL_COUNTRIES
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_GET);
        $handBookService->setMethod(HandBookIns::METHOD_GET_TRAVEL_COUNTRIES_MY);
        $handBookService->setLanguage('uz');

        $data = $handBookService->sendRequestIns();
        if (!empty($data) && is_array($data) && (!isset($data['result']) || $data['result'] == 0)) {
            $items = $data['items'] ?? $data;
            if (is_array($items)) {
                // Delete all existing HandbookCountry records before sync
                HandbookCountry::deleteAll();
                
                $counter = 0;
                foreach ($items as $key_r => $dataItem) {
                    if (isset($dataItem['id'])) {
                        $ins_id = $dataItem['id'];
                        $name_ru = trim($dataItem['name1'] ?? '');
                        $name_uz = trim($dataItem['name3'] ?? '');
                        $name_en = trim($dataItem['ename'] ?? '');
                        $code = trim($dataItem['kod'] ?? '');

                        $model = new HandbookCountry([
                            'ins_id' => $ins_id,
                            'status' => HandbookCountry::STATUS_ACTIVE,
                        ]);

                        $model->name_ru = $name_ru;
                        $model->name_uz = $name_uz;
                        $model->name_en = $name_en;
                        $model->code = $code;

                        if ($model->save()) {
                            // Update program mapping based on pr1 - pr7
                            for ($i = 1; $i <= 7; $i++) {
                                $pr_key = 'pr' . $i;
                                if (!empty($dataItem[$pr_key])) {
                                    $program_ins_id = $i;
                                    $modelTravelProgram = PolicyTravelProgram::findOne(['ins_id' => $program_ins_id]);
                                    if (!empty($modelTravelProgram->id)) {
                                        $conditionPC = ['policy_travel_program_id' => $modelTravelProgram->id, 'country_id' => $model->id];
                                        $modelPC = new PolicyTravelProgramToCountry([
                                            'country_id' => $model->id,
                                            'policy_travel_program_id' => $modelTravelProgram->id,
                                        ]);
                                        if (!$modelPC->save()) {
                                            $title = "CheckInsController actionHandbookUpdaterMY PolicyTravelProgramToCountry model saved";
                                            _send_error($title, json_encode($modelPC->errors, JSON_UNESCAPED_UNICODE));
                                        }
                                    }
                                }
                            }
                            $counter++;
                        } else {
                            $title = "CheckInsController actionHandbookUpdaterMY TRAVEL_COUNTRIES model saved";
                            _send_error($title, json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                        }
                    }
                }
                if ($counter) {
                    $message .= "<b>{$counter}</b> travel MY TRAVEL_COUNTRIES items updated\n";
                }
            }
        }

        if ($message) {
            $message_full .= $message;
        }
        echo $message_full;
        return 0;
    }

    public function actionHandbookUpdater(): int
    {
        $appName = Yii::$app->name;
        $company = Company::findOne(Company::COMPANY_KS);
        $date=date('d.m.Y H:i:s');
        $message_full = "{$appName}\nCRON job worked at <b>{$date}</b>\n";
        $message = null;

        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl(EBASE_URL_INS_V2);
        $handBookService->setLogin($company->login);
        $handBookService->setPassword($company->password);

        // GET MULTI DAYS
        $handBookService->setMethod(HandBookIns::METHOD_GET_TRAVEL_MULTI_DAYS);
        $handBookService->setLanguage($this->lang);
        $data = $handBookService->sendRequestIns();
        if (!empty($data) && is_array($data) && (empty($data['error']) || empty($data['result']))) {
            $name_field = 'name';
            $name_field .= '_'.$this->lang;
            $counter = 0;
            foreach ($data as $key_r => $dataItem) {
                $dataItem = array_change_key_case($dataItem,CASE_UPPER);
                if (isset($dataItem['ID']) && !is_null($dataItem['ID'])) {
                    $ins_id = $dataItem['ID'];
                    $ins_name = trim($dataItem['NAME']);
                    $condition = ['ins_id' => $ins_id];
                    $model = PolicyTravelMultiDays::findOne($condition) ?:
                        new PolicyTravelMultiDays([
                            'ins_id' => $ins_id,
                            $name_field => $ins_name,
                            'days' => ($dataItem['DAYS']),
                            'weight' => $key_r,
                            'status' => PolicyTravelMultiDays::STATUS_ACTIVE,
                        ]);

                    $model->days = intval($dataItem['DAYS']);
                    $model->$name_field = $ins_name;
                    if ($model->isNewRecord || $model->isAttributeChanged($name_field) || $model->isAttributeChanged('days')) {
                        if ($model->save()) {
                            $counter++;
                        } else {
                            $title = "CheckInsController actionHandbookTravelIns MultiDays model saved";
                            _send_error($title,json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                            echo json_encode($model->errors);
                        }
                    }
                }
            }
            if ($counter) {
                $message .="<b>{$counter}</b> travel MULTI DAYS items updated\n";
            }
        }

        // GET ABROAD TYPES
        $handBookService->setMethod(HandBookIns::METHOD_GET_TRAVEL_ABROAD_TYPE);
        $handBookService->setLanguage($this->lang);
        $data = $handBookService->sendRequestIns();
        if (!empty($data) && is_array($data) && (empty($data['error']) || empty($data['result']))) {
            $name_field = 'name';
            $name_field .= '_'.$this->lang;
            $counter = 0;
            foreach ($data as $key_r => $dataItem) {
                $dataItem = array_change_key_case($dataItem,CASE_UPPER);
                if (isset($dataItem['ID']) && !is_null($dataItem['ID'])) {
                    $ins_id = $dataItem['ID'];
                    $ins_name = trim($dataItem['NAME']);
                    $condition = ['ins_id' => $ins_id];
                    $model = PolicyTravelAbroadType::findOne($condition) ?:
                        new PolicyTravelAbroadType([
                            'ins_id' => $ins_id,
                            $name_field => $ins_name,
                            'weight' => $key_r,
                            'status' => PolicyTravelAbroadType::STATUS_ACTIVE,
                        ]);

                    $model->$name_field = $ins_name;
                    if ($model->isNewRecord || $model->isAttributeChanged($name_field)) {
                        if ($model->save()) {
                            $counter++;
                        } else {
                            $title = "CheckInsController actionHandbookTravelIns ABROAD TYPES model saved";
                            _send_error($title,json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                            echo json_encode($model->errors);
                        }
                    }
                }
            }
            if ($counter) {
                $message .="<b>{$counter}</b> travel ABROAD TYPES items updated\n";
            }
        }

        // GET ABROAD_ACTIVITY
        $handBookService->setMethod(HandBookIns::METHOD_GET_TRAVEL_ABROAD_ACTIVITY);
        $handBookService->setLanguage($this->lang);
        $data = $handBookService->sendRequestIns();
        if (!empty($data) && is_array($data) && (empty($data['error']) || empty($data['result']))) {
            $name_field = 'name';
            $name_field .= '_'.$this->lang;
            $counter = 0;
            foreach ($data as $key_r => $dataItem) {
                $dataItem = array_change_key_case($dataItem,CASE_UPPER);
                if (isset($dataItem['ID']) && !is_null($dataItem['ID'])) {
                    $ins_id = $dataItem['ID'];
                    $ins_name = trim($dataItem['NAME']);
                    $condition = ['ins_id' => $ins_id];
                    $model = PolicyTravelPurpose::findOne($condition) ?:
                        new PolicyTravelPurpose([
                            'ins_id' => $ins_id,
                            $name_field => $ins_name,
                            'rate' => ($dataItem['RATE']),
                            'weight' => $key_r,
                            'status' => PolicyTravelPurpose::STATUS_ACTIVE,
                        ]);

                    $model->rate = floatval($dataItem['RATE']);
                    $model->$name_field = $ins_name;
                    if ($model->isNewRecord || $model->isAttributeChanged($name_field) || $model->isAttributeChanged('rate')) {
                        if ($model->save()) {
                            $counter++;
                        } else {
                            $title = "CheckInsController actionHandbookTravelIns ABROAD_ACTIVITY model saved";
                            _send_error($title,json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                            echo json_encode($model->errors);
                        }
                    }
                }

            }
            if ($counter) {
                $message .="<b>{$counter}</b> travel ABROAD_ACTIVITY items updated\n";
            }
        }

        // POST ABROAD_PROGRAMS
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        $handBookService->setMethod(HandBookIns::METHOD_POST_TRAVEL_PROGRAMS_MY);
        $handBookService->setLanguage($this->lang);
        $handBookService->setParams([
            'countries' => [260],
        ]);

        $data = $handBookService->sendRequestIns();
        if (!empty($data) && is_array($data) && (empty($data['error']) || empty($data['result']))) {
            $name_field = 'name';
            $name_field .= '_'.$this->lang;
            $counter = 0;
            foreach ($data as $key_r => $dataItem) {
                $dataItem = array_change_key_case($dataItem,CASE_UPPER);
                if (isset($dataItem['ID']) && !is_null($dataItem['ID'])) {
                    $ins_id = $dataItem['ID'];
                    $ins_name = trim($dataItem['NAME']);
                    $condition = ['ins_id' => $ins_id];
                    $program_risks = [];
                    if (!empty($dataItem['MEDEX'])) {
                        $program_risks['MEDEX'] = intval($dataItem['MEDEX']);
                    }
                    if (!empty($dataItem['ACCIDENT'])) {
                        $program_risks['ACCIDENT'] = intval($dataItem['ACCIDENT']);
                    }
                    if (!empty($dataItem['TICKET'])) {
                        $program_risks['TICKET'] = intval($dataItem['TICKET']);
                    }
                    $model = PolicyTravelProgram::findOne($condition) ?:
                        new PolicyTravelProgram([
                            'ins_id' => $ins_id,
                            $name_field => $ins_name,
                            'weight' => $key_r,
                            'status' => PolicyTravelProgram::STATUS_ACTIVE,
                        ]);

                    $model->$name_field = $ins_name;
                    if ($model->isNewRecord || $model->isAttributeChanged($name_field) || 1) {
                        if ($model->save()) {
                            $changed = false;
                            foreach ($program_risks as $index_p => $risk_value) {
                                $modelTravelRisk = PolicyTravelRisk::findOne(['key' => $index_p]);
                                if (!empty($modelTravelRisk->id)) {
                                    $condition = ['policy_travel_program_id' => $model->id, 'policy_travel_risk_id' => $modelTravelRisk->id];
                                    $modelPR = PolicyTravelProgramToRisk::findOne($condition) ?:
                                        new PolicyTravelProgramToRisk([
                                            'policy_travel_risk_id' => $modelTravelRisk->id,
                                            'policy_travel_program_id' => $model->id,
                                            'value' => $risk_value,
                                        ]);

                                    $modelPR->value = $risk_value;
                                    if ($modelPR->isNewRecord || $modelPR->isAttributeChanged('value')) {
                                        if (!$modelPR->save()) {
                                            $title = "CheckInsController actionHandbookTravelIns PolicyTravelProgramToRisk model saved";
                                            _send_error($title,json_encode($modelPR->errors, JSON_UNESCAPED_UNICODE));
                                            echo json_encode($modelPR->errors);
                                        }
                                        $changed =true;
                                    }
                                }
                            }

                            if ($changed) {
                                $counter++;
                            }
                        } else {
                            $title = "CheckInsController actionHandbookTravelIns ABROAD_PROGRAMS model saved";
                            _send_error($title,json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                            echo json_encode($model->errors);
                        }
                    }
                }

            }
            if ($counter) {
                $message .="<b>{$counter}</b> travel ABROAD_PROGRAMS items updated\n";
            }
        }


        // GET TRAVEL_COUNTRIES
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_GET);
        $handBookService->setMethod(HandBookIns::METHOD_GET_TRAVEL_COUNTRIES);
        $handBookService->setLanguage('uz');

        $data = $handBookService->sendRequestIns();
        if (!empty($data) && is_array($data) && (empty($data['error']) || empty($data['result']))) {
            $name_field = 'name_en';
            $counter = 0;
            foreach ($data as $key_r => $dataItem) {
                $dataItem = array_change_key_case($dataItem,CASE_UPPER);
                if (isset($dataItem['ID']) && !is_null($dataItem['ID'])) {
                    $suffix = ', SCHENGEN';
                    switch ('en') {
                        case 'en' : $suffix = ', SHENGEN';
                            break;
                        case 'ru' : $suffix = ', ШЕНГЕН';
                            break;
                    }
                    $ins_id = $dataItem['ID'];
                    $ins_name = trim($dataItem['NAME']);
                    $country_programs = !empty($dataItem['PROGRAMS']) ? $dataItem['PROGRAMS'] : [];
                    $condition = ['ins_id' => $ins_id];
                    $is_shengen = false;
                    if (!empty($dataItem['SCHENGEN'])) {
                        $is_shengen = true;
                        $ins_name .= $suffix;
                    }
                    $model = HandbookCountry::findOne($condition) ?:
                        new HandbookCountry([
                            'ins_id' => $ins_id,
                            $name_field => $ins_name,
                            'is_shengen' => $is_shengen,
                            'status' => HandbookCountry::STATUS_ACTIVE,
                        ]);

                    if (!empty($model)) {
                        $model->is_shengen = $is_shengen;
                        $model->$name_field = $ins_name;
                        if ($model->isNewRecord || $model->isAttributeChanged($name_field) || $model->isAttributeChanged('is_shengen')) {
                            if ($model->save()) {
                                if (!empty($country_programs)) {
                                    foreach ($country_programs as $index_p => $program_id) {
                                        $modelTravelProgram = PolicyTravelProgram::findOne(['ins_id' => $program_id]);
                                        if (!empty($modelTravelProgram->id)) {
                                            $condition = ['policy_travel_program_id' => $modelTravelProgram->id, 'country_id' => $model->id];
                                            $modelPC = PolicyTravelProgramToCountry::findOne($condition);
                                            if (empty($modelPC)) {
                                                $modelPC = new PolicyTravelProgramToCountry([
                                                    'country_id' => $model->id,
                                                    'policy_travel_program_id' => $modelTravelProgram->id,
                                                ]);
                                                if (!$modelPC->save()) {
                                                    $title = "CheckInsController actionHandbookTravelIns PolicyTravelProgramToCountry model saved";
                                                    _send_error($title,json_encode($modelPC->errors, JSON_UNESCAPED_UNICODE));
                                                    echo json_encode($modelPC->errors);
                                                }
                                            }
                                        }
                                    }
                                }
                                $counter++;
                            } else {
                                $title = "CheckInsController actionHandbookTravelIns TRAVEL_COUNTRIES model saved";
                                _send_error($title,json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                                echo json_encode($model->errors);
                            }
                        }
                    }

                }

            }
            if ($counter) {
                $message .="<b>{$counter}</b> TRAVEL_COUNTRIES items updated\n";
            }
        }


        if ($message) {
            $message_full .= $message;
//            sendTelegramData('sendMessage', [
//                'chat_id' => CHAT_ID_ME,
//                'text' => $message_full,
//                'parse_mode' => 'HTML'
//            ]);
        }
        echo $message_full;
        return 0;
    }

    public function actionHandbookUpdaterSport()
    {

        $appName = Yii::$app->name;
        $date=date('d.m.Y H:i:s');
        $message_full = "{$appName}\nCRON job worked at <b>{$date}</b>\n";
        $message = null;

        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl(EBASE_URL_INS_V1);
        $handBookService->setBearer(EBASE_URL_INS_V1_TOKEN);

        $langs = ['ru', 'uz'];

        // GET SPORT PROGRAMS
        $handBookService->setMethod(HandBookIns::METHOD_GET_ACCIDENT_SPORT_PROGRAM);
        $data_all_programs = [];
        
        foreach ($langs as $lang) {
            $handBookService->setLanguage($lang);
            $data = $handBookService->sendRequestIns();
            if (!empty($data) && is_array($data) && empty($data['ERROR'])) {
                foreach ($data as $key_r => $dataItem) {
                    if (isset($dataItem['ID']) && !is_null($dataItem['ID'])) {
                        $ins_id = $dataItem['ID'];
                        $data_all_programs[$ins_id]['ID'] = $ins_id;
                        $data_all_programs[$ins_id]['name_' . $lang] = trim($dataItem['NAME']);
                        $data_all_programs[$ins_id]['weight'] = $key_r;
                    }
                }
            }
        }

        if (!empty($data_all_programs)) {
            $counter = 0;
            foreach ($data_all_programs as $ins_id => $names) {
                $condition = ['ins_id' => $ins_id];
                $model = PolicySportProgram::findOne($condition) ?: new PolicySportProgram(['ins_id' => $ins_id]);

                $changed = false;
                if ($model->isNewRecord) {
                    $model->status = PolicySportProgram::STATUS_ACTIVE;
                    $model->weight = $names['weight'];
                    $changed = true;
                }

                foreach ($langs as $lang) {
                    $field = 'name_' . $lang;
                    if (!empty($names[$field])) {
                        if ($model->$field != $names[$field]) {
                            $model->$field = $names[$field];
                            $changed = true;
                        }
                    }
                }

                if ($changed) {
                    if ($model->save()) {
                        $counter++;
                    } else {
                        $title = "CheckInsController actionHandbookUpdaterSport SPORT PROGRAMS model not saved";
                        _send_error($title,json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                        echo json_encode($model->errors);
                    }
                }
            }
            if ($counter) {
                $message .="<b>{$counter}</b> Accident SPORT PROGRAMS items updated\n";
            }
        }

        // GET SPORT LIST
        $handBookService->setMethod(HandBookIns::METHOD_GET_ACCIDENT_SPORT_LIST);
        $data_all_list = [];
        
        foreach ($langs as $lang) {
            $handBookService->setLanguage($lang);
            $data = $handBookService->sendRequestIns();
            if (!empty($data) && is_array($data) && empty($data['ERROR'])) {
                foreach ($data as $key_r => $dataItem) {
                    if (isset($dataItem['ID']) && !is_null($dataItem['ID'])) {
                        $ins_id = $dataItem['ID'];
                        $data_all_list[$ins_id]['ID'] = $ins_id;
                        $data_all_list[$ins_id]['name_' . $lang] = trim($dataItem['NAME']);
                        $data_all_list[$ins_id]['PROGRAM_ID'] = $dataItem['PROGRAM_ID'];
                        $data_all_list[$ins_id]['weight'] = $key_r;
                    }
                }
            }
        }

        if (!empty($data_all_list)) {
            $counter = 0;
            foreach ($data_all_list as $ins_id => $names) {
                $modelProgram = PolicySportProgram::findOne(['ins_id' => $names['PROGRAM_ID']]);
                $condition = ['ins_id' => $ins_id];
                $model = PolicySportList::findOne($condition) ?: new PolicySportList(['ins_id' => $ins_id]);

                $changed = false;
                if ($model->isNewRecord) {
                    $model->status = PolicySportList::STATUS_ACTIVE;
                    $model->weight = $names['weight'];
                    $model->program_id = $modelProgram->id ?? null;
                    $changed = true;
                }

                if ($model->program_id != ($modelProgram->id ?? $model->program_id)) {
                    $model->program_id = $modelProgram->id ?? $model->program_id;
                    $changed = true;
                }

                foreach ($langs as $lang) {
                    $field = 'name_' . $lang;
                    if (!empty($names[$field])) {
                        if ($model->$field != $names[$field]) {
                            $model->$field = $names[$field];
                            $changed = true;
                        }
                    }
                }

                if ($changed) {
                    if ($model->save()) {
                        $counter++;
                    } else {
                        $title = "CheckInsController actionHandbookUpdaterSport SPORT LIST model not saved";
                        _send_error($title,json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                        echo json_encode($model->errors);
                    }
                }

            }
            if ($counter) {
                $message .="<b>{$counter}</b> Accident SPORT LIST items updated\n";
            }
        }

        // GET SPORT RATE
        $handBookService->setMethod(HandBookIns::METHOD_GET_ACCIDENT_SPORT_RATE);
        $handBookService->setLanguage($this->lang);
        $data = $handBookService->sendRequestIns();
        if (!empty($data) && is_array($data) && empty($data['ERROR'])) {
            $counter = 0;
            foreach ($data as $key_r => $dataItem) {
                if (isset($dataItem['ID']) && !is_null($dataItem['ID'])) {
                    $ins_id = $dataItem['ID'];
                    $modelProgram = PolicySportProgram::findOne(['ins_id' => $dataItem['PROGRAM_ID']]);
                    $condition = ['ins_id' => $ins_id];
                    $model = PolicySportRate::findOne($condition) ?:
                        new PolicySportRate([
                            'ins_id' => $ins_id,
                            'program_id' => $modelProgram->id ?? null,
                            'insurance_prem' => floatval(trim($dataItem['PREM'])),
                            'insurance_sum' => floatval(trim($dataItem['OTV'])),
                            'weight' => $key_r,
                            'status' => PolicySportRate::STATUS_ACTIVE,
                        ]);

                    $model->program_id = $modelProgram->id ?? $model->program_id;
                    $model->insurance_prem = floatval(trim($dataItem['PREM'])) ?? $model->insurance_prem;
                    $model->insurance_sum = floatval(trim($dataItem['OTV'])) ?? $model->insurance_sum;

                    if ($model->isNewRecord || $model->isAttributeChanged('insurance_prem') || $model->isAttributeChanged('insurance_sum') || $model->isAttributeChanged('program_id')) {
                        if ($model->save()) {
                            $counter++;
                        } else {
                            $title = "CheckInsController actionHandbookUpdaterSport SPORT RATE model not saved";
                            _send_error($title,json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                            echo json_encode($model->errors);
                        }
                    }
                }

            }
            if ($counter) {
                $message .="<b>{$counter}</b> Accident SPORT RATE items updated\n";
            }
        }


        if ($message) {
            $message_full .= $message;
            sendTelegramData('sendMessage', [
                'chat_id' => CHAT_ID_ME,
                'text' => $message_full,
                'parse_mode' => 'HTML'
            ]);
        }
        echo $message_full;
        return 0;
    }

    public function actionHandbookUpdaterOkedList()
    {

        $appName = Yii::$app->name;
        $date=date('d.m.Y H:i:s');
        $message_full = "{$appName}\nCRON job worked at <b>{$date}</b>\n";
        $message = null;

        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl(EBASE_URL_INS_V1);
        $handBookService->setBearer(EBASE_URL_INS_V1_TOKEN);

        // GET SPORT PROGRAMS
        $handBookService->setMethod(HandBookIns::METHOD_OSGOR_GET_OKED_LIST);

        $langs = ['ru', 'uz'];
        $data_all = [];

        foreach ($langs as $lang) {
            $handBookService->setLanguage($lang);
            $data = $handBookService->sendRequestIns();
            if (!empty($data) && is_array($data) && empty($data['ERROR'])) {
                foreach ($data as $dataItem) {
                    if (isset($dataItem['ID']) && !is_null($dataItem['ID'])) {
                        $ins_id = $dataItem['ID'];
                        $data_all[$ins_id]['ID'] = $ins_id;
                        $data_all[$ins_id]['name_' . $lang] = trim($dataItem['NAME']);
                    }
                }
            }
        }

        if (!empty($data_all)) {
            $counter = 0;
            foreach ($data_all as $ins_id => $names) {
                $condition = ['ins_id' => $ins_id];
                $model = HandbookOked::findOne($condition) ?: new HandbookOked(['ins_id' => $ins_id]);

                $changed = false;
                if ($model->isNewRecord) {
                    $model->status = HandbookOked::STATUS_ACTIVE;
                    $changed = true;
                }

                foreach ($langs as $lang) {
                    $field = 'name_' . $lang;
                    if (!empty($names[$field])) {
                        if ($model->$field != $names[$field]) {
                            $model->$field = $names[$field];
                            $changed = true;
                        }
                    }
                }

                if ($changed) {
                    if ($model->save()) {
                        $counter++;
                    } else {
                        $title = "CheckInsController actionHandbookUpdaterOkedList HANDBOOK OKED model not saved";
                        _send_error($title, json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                        echo json_encode($model->errors);
                    }
                }

            }
            if ($counter) {
                $message .="<b>{$counter}</b> HANDBOOK OKED items updated\n";
            }
        }

        if ($message) {
            $message_full .= $message;
            sendTelegramData('sendMessage', [
                'chat_id' => CHAT_ID_ME,
                'text' => $message_full,
                'parse_mode' => 'HTML'
            ]);
        }
        echo $message_full;
        return 0;
    }
    public function actionHandbookUpdaterEaiRegion()
    {

        $appName = Yii::$app->name;
        $date=date('d.m.Y H:i:s');
        $message_full = "{$appName}\nCRON job worked at <b>{$date}</b>\n";
        $message = null;

        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl('https://erp.eai.uz/api/');

        $handBookService->setHeaders([
            ['key' => 'Authorization', 'value' => 'P57xG7u4Ns53Mf7TKxSOKSVv0kiLsC'],
        ]);

        // GET REGIONS
        $handBookService->setLanguage('uz');
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_GET);
        $handBookService->setMethod(HandBookIns::METHOD_POST_LOOKUP_REGIONS);
        $data = $handBookService->sendRequestIns();
        if (!empty($data) && is_array($data) && !empty($data['success']) && !empty($data['data'])) {
            $counter = 0;
            /* @var $model HandbookFondRegion */
            foreach ($data['data'] as $key_r => $dataItem) {
                if (isset($dataItem['external_id']) && !is_null($dataItem['external_id'])) {
                    $ins_id = $dataItem['external_id'];
                    $ins_uuid = trim($dataItem['id']);
                    $condition = ['ins_id' => $ins_id];
                    $model = HandbookFondRegion::findOne($condition);

                    if (!empty($model)) {
                        $model->eai_uuid = $ins_uuid;
                        if ($model->save()) {
                            $counter++;

                            $handBookServiceDis = new HandBookIns();
                            $handBookServiceDis->setBaseUrl('https://erp.eai.uz/api/');

                            $handBookServiceDis->setMethod(HandBookIns::METHOD_POST_LOOKUP_DISTRICTS);
                            $handBookServiceDis->setHeaders([
                                ['key' => 'Authorization', 'value' => 'P57xG7u4Ns53Mf7TKxSOKSVv0kiLsC'],
                            ]);

                            $handBookServiceDis->setParams([
                                'regionId' => $ins_uuid,
                            ]);

                            // GET REGIONS
                            $handBookServiceDis->setLanguage('uz');
                            $handBookServiceDis->setMethodRequest(HandBookIns::METHOD_REQUEST_GET);
                            $dataDis = $handBookServiceDis->sendRequestIns();
                            if (!empty($dataDis) && is_array($dataDis) && !empty($dataDis['success']) && !empty($dataDis['data'])) {
                                $counterDis = 0;
                                /* @var $model HandbookFondRegion */
                                foreach ($dataDis['data'] as $key_d => $dataItemDis) {
                                    if (isset($dataItemDis['external_id']) && !is_null($dataItemDis['external_id'])) {
                                        $ins_id_dis = $dataItemDis['external_id'];
                                        $ins_uuid = trim($dataItemDis['id']);
                                        $condition = ['ins_id' => $ins_id_dis];
                                        $model = HandbookFondRegion::findOne($condition);

                                        if (!empty($model)) {
                                            $model->eai_uuid = $ins_uuid;
                                            if ($model->save()) {
                                                $counterDis++;

                                            } else {
                                                $title = "CheckInsController actionHandbookUpdaterEAIRegion HANDBOOK DISTRICT model not saved";
                                                _send_error($title,json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                                                echo json_encode($model->errors);
                                            }
                                        }
                                    }

                                }
                                if ($counterDis) {
                                    $message .="<b>{$counterDis}</b> HANDBOOK DISTRICT items updated on {$ins_id}\n";
                                }
                            }

                        } else {
                            $title = "CheckInsController actionHandbookUpdaterEAIRegion HANDBOOK REGIONS model not saved";
                            _send_error($title,json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                            echo json_encode($model->errors);
                        }
                    }
                }

            }
            if ($counter) {
                $message .="<b>{$counter}</b> HANDBOOK REGION items updated\n";
            }
        }

        if ($message) {
            $message_full .= $message;
            sendTelegramData('sendMessage', [
                'chat_id' => CHAT_ID_ME,
                'text' => $message_full,
                'parse_mode' => 'HTML'
            ]);
        }
        echo $message_full;
        return 0;
    }

}
