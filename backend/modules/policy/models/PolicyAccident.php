<?php

namespace backend\modules\policy\models;

use backend\models\page\SourceCounter;
use backend\modules\handbook\models\HandbookDocType;
use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\handbook\models\HandbookLegalType;
use backend\modules\handbook\models\InsAgent;
use backend\modules\telegram\models\BotUser;
use common\components\behaviors\AuthorBehavior;
use common\library\payment\models\PaymentTransaction;
use common\models\Settings;
use common\models\User;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;
use yii\web\BadRequestHttpException;

/**
 * This is the model class for table "{{%policy_accident}}".
 *
 * @property int $id
 * @property int $company_id
 * @property string|null $start_date
 * @property string|null $end_date
 * @property string|null $policy_series
 * @property string|null $policy_number
 * @property int|null $tariff_id
 * @property int|null $type
 * @property float|null $amount_uzs
 * @property float|null $amount_usd
 * @property float|null $amount_otv_uzs
 * @property float|null $amount_otv_usd
 * @property int|null $region_id
 * @property int|null $district_id
 * @property string|null $app_first_name
 * @property string|null $app_last_name
 * @property string|null $app_middle_name
 * @property string|null $app_birthday
 * @property string|null $app_pinfl
 * @property string|null $app_pass_sery
 * @property string|null $app_pass_num
 * @property string|null $app_pass_issued_by
 * @property string|null $app_pass_issue_date
 * @property string|null $app_phone
 * @property string|null $app_email
 * @property string|null $app_address
 * @property string|null $app_gender
 * @property string|null $doc_type
 * @property int|null $source
 * @property int|null $bot_user_id
 * @property int|null $ins_anketa_id
 * @property int|null $ins_agent_id
 * @property int|null $ins_policy_id
 * @property string|null $uuid_ins
 * @property string|null $ins_log
 * @property int|null $status
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int|null $deleted_by
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property string|null $download_url
 *
 * @property string|null $osgo_id
 *
 * @property string $fullPolicyNumber
 * @property string $appFullName
 * @property string $appFullPassNumber
 * @property string $bot_group_chat_id
 * @property string $baseDownloadUrl
 * @property string $downloadPolicyFondUrl
 *
 * @property int $_use_territory_id
 * @property int $_policy_price_uzs
 * @property int $_policy_price_usd
 * @property int $_ins_amount
 * @property int $offer
 * @property int $minDriverLimit
 * @property int $sport_type
 * @property int $sport_list
 *
 * @property int $sub_agent
 *
 * @property BotUser $botUser
 * @property HandbookFondRegion $region
 * @property HandbookFondRegion $district
 * @property PolicyAccidentTariff $prem
 * @property PolicyAccidentTariff $tariff
 * @property PolicyOrder $policyOrder
 * @property PolicyOsgo $policyOsgo
 * @property SourceCounter $source0
 * @property User $createdBy
 * @property User $updatedBy
 * @property User $refUser
 * @property PolicyAccidentInsurer[] $policyAccidentInsurers
 *
 * @property bool $insured_is_applicant
 * @property string $insured_pinfl
 * @property string $insured_pass_sery
 * @property string $insured_pass_num
 * @property string $insured_birthday
 * @property string $insured_last_name
 * @property string $insured_first_name
 * @property string $insured_middle_name
 * /
 */
class PolicyAccident extends ActiveRecord
{
    const PRODUCT_ACCIDENT = 'baxtsiz_accident';
    const PRODUCT_SPORT = 'sport_insurance';
    const PRODUCT_ECO = 'eco_accident';
    const PRODUCT_DOCUMENT = 'hujjat_accident';
    const PRODUCT_TEZKOR = 'tezkor_accident';
    const PRODUCT_UZTRAVEL = 'sayohat_accident';
    const PRODUCT_PERSONAL = 'personal_accident';
    const SCENARIO_SITE_STEP_CALC = 'site_step_calc';
    const SCENARIO_SITE_STEP_FORM = 'site_step_form';

    const MIN_SUM_INSURANCE = 15000;
    const START_SUM_INSURANCE = 35000;
    const MAX_SUM_INSURANCE = 50000;

    const MIN_SUM_INSURANCE_SPORT = 10000;
    const START_SUM_INSURANCE_SPORT = 35000;
    const MAX_SUM_INSURANCE_SPORT = 350000;

    const ACCIDENT_POLICY_ENABLED = true;
    const INSURANCE_SUM_TIMES = 200;

    const START_DAY_MIN = 0;
    const START_DAY_MAX = 60;

    public $bot_group_chat_id = CHAT_ID_ME; // Online Sale NS group id
    public $bot_group_chat_id_me = CHAT_ID_ME; // Online Sale NS chat id id

    public $_use_territory_id;
    public $_policy_price_uzs;
    public $_policy_price_usd;
    public $_ins_amount;
    public $_tmp_message;
    public $days;
    public $_persons_count = 1;
    public $offer;
    public $sport_type;
    public $sport_list;

    public $sub_agent;
    public $_calculated = false;

    public static $_tariffs = null;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%policy_accident}}';
    }

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        $behaviors = [
            [
                'class' => TimestampBehavior::className(),
                'value' => _date_current(),
            ],
        ];
        if ((Yii::$app->id != 'app-console')) {
            $behaviors[] = [
                'class' => AuthorBehavior::className(),
                'value' => function ($event) {
                    $session = Yii::$app->session;
                    if (!empty($session['source_promo_id']['number'])) {
                        return $session['source_promo_id']['number'];
                    }

                    $cookie = Yii::$app->request->cookies->get('source_promo_id');
                    if ($cookie !== null) {
                        return $cookie->value;
                    }

                    /* @var $model self */
                    $model = $event->sender; // Bu sizning ActiveRecord modelingiz (masalan, Lead, Request, Order va h.k.)
                    if (!empty($model->bot_user_id)) {
                        // BotUser modelini topamiz
                        $botUser = BotUser::findOne($model->bot_user_id);

                        if (!empty($botUser->phone)) {
                            // User modelidan phone va username bir xil bo'lganini topamiz
                            /* @var $user User */
                            $user = User::find()
                                ->where(['username' => clear_phone_full($botUser->phone)])
                                ->andWhere(['status' => User::STATUS_ACTIVE])
                                ->one();
                            if ($user) {
                                return $user->id;
                            }
                        }
                    }

                    return Yii::$app->user->id; // fallback agar session/cookie yo‘q bo‘lsa
                },
            ];
        }

        return $behaviors;
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        $start_day_min = self::START_DAY_MIN;
        $start_day_max = self::START_DAY_MAX;
        $begin_Date = ($this->isNewRecord) ? date('d.m.Y',strtotime("+{$start_day_min} day", time())) : date('d.m.Y', strtotime($this->start_date));
        $end_Date = ($this->isNewRecord) ? date('d.m.Y',strtotime("+{$start_day_max} days", time())) : date('d.m.Y', strtotime($this->end_date));

        return [
            [['start_date', 'end_date', 'app_birthday', 'app_pass_issue_date','insured_birthday','app_pinfl', 'created_at', 'updated_at', 'deleted_at'], 'safe'],
            [['tariff_id', 'region_id', 'district_id', 'source', 'bot_user_id', 'ins_anketa_id', 'ins_agent_id', 'ins_policy_id', 'status', 'created_by', 'updated_by'], 'default', 'value' => null],
            [['tariff_id', 'region_id', 'district_id', 'source', 'bot_user_id', 'ins_anketa_id', 'ins_agent_id', 'ins_policy_id', 'days', 'status', 'created_by', 'updated_by'], 'integer'],
            [['start_date', 'app_birthday', 'app_pass_sery', 'app_pass_num', 'app_pinfl', 'app_first_name', 'app_last_name', 'region_id', 'district_id', 'app_address', 'amount_uzs',], 'required', 'on' => self::SCENARIO_SITE_STEP_FORM, 'message' => Yii::t('validation','Необходимо заполнить') ],
            [['amount_otv_uzs', '_persons_count'], 'required', 'on' => self::SCENARIO_SITE_STEP_CALC, 'message' => Yii::t('validation','Необходимо заполнить') ],
            [['start_date', 'days'], 'required', 'on' => self::SCENARIO_SITE_STEP_CALC, 'when' => function($model) {
                return $model->type != self::TYPE_UZTRAVEL;
            }, 'message' => Yii::t('validation','Необходимо заполнить') ],
            [
                ['start_date', ], 'date', 'format' => 'dd.MM.yyyy',
                'min' => $begin_Date, 'tooSmall' => Yii::t('validation', 'Дата начала страхования не соответствует требованиям'),
                'max' => $end_Date, 'tooBig' => Yii::t('validation', 'Дата начала страхования не соответствует требованиям'),
            ],
            [['doc_type', ], 'required', 'on' => self::SCENARIO_SITE_STEP_FORM, 'when' => function($model) {
                return $model->type == self::TYPE_DOCUMENT;
            }, 'message' => Yii::t('validation','Необходимо заполнить')],
            [['amount_uzs', 'amount_usd', 'amount_otv_uzs', 'amount_otv_usd'], 'number'],
            [['app_phone'], 'match', 'pattern' => '/^\+998 \((\d{2})\) (\d{3})-(\d{2})-(\d{2})$/',
                'on' => self::SCENARIO_SITE_STEP_FORM, 'message' => Yii::t('validation','Неверный формат телефона')
            ],
            [['ins_log'], 'string'],
            [['doc_type', 'type', 'sport_type', 'sport_list', 'osgo_id', 'download_url'], 'safe'],
            [['policy_series', 'policy_number', 'app_first_name', 'app_last_name', 'app_middle_name', 'app_pinfl', 'app_pass_sery', 'app_pass_num', 'app_pass_issued_by', 'app_phone', 'app_email', 'app_address', 'app_gender', 'uuid_ins', 'insured_pinfl', 'insured_pass_sery', 'insured_pass_num', 'insured_birthday', 'insured_last_name', 'insured_first_name', 'insured_middle_name'], 'string', 'max' => 255],
            [['insured_is_applicant'], 'boolean'],
            ['end_date', 'compare', 'compareAttribute' => 'start_date', 'operator' => '>=', 'enableClientValidation' => true, 'when' => function($model) {
                return !empty($model->start_date) && !empty($model->end_date);
            }, 'message' => Yii::t('validation', 'Дата окончания не может быть раньше даты начала')],
            [['insured_pinfl', 'insured_pass_sery', 'insured_pass_num', 'insured_birthday', 'insured_last_name', 'insured_first_name'], 'required', 'on' => self::SCENARIO_SITE_STEP_FORM, 'when' => function($model) {
                return $model->type != self::TYPE_DOCUMENT && $model->type != self::TYPE_ECO && $model->type != self::TYPE_TEZKOR && $model->type != self::TYPE_UZTRAVEL && $model->type != self::TYPE_PERSONAL && !$model->insured_is_applicant;
            },
 'whenClient' => "function (attribute, value) {
                return !$('#policyaccident-insured_is_applicant').is(':checked');
            }", 'message' => Yii::t('validation','Необходимо заполнить')],            [['bot_user_id'], 'exist', 'skipOnError' => true, 'targetClass' => BotUser::className(), 'targetAttribute' => ['bot_user_id' => 'id']],
            [['region_id'], 'exist', 'skipOnError' => true, 'targetClass' => HandbookFondRegion::className(), 'targetAttribute' => ['region_id' => 'ins_id']],
            [['district_id'], 'exist', 'skipOnError' => true, 'targetClass' => HandbookFondRegion::className(), 'targetAttribute' => ['district_id' => 'ins_id']],
            [['tariff_id'], 'exist', 'skipOnError' => true, 'targetClass' => PolicySportRate::className(), 'targetAttribute' => ['tariff_id' => 'id'], 'when' => function($model) {
                return $model->type == self::TYPE_SPORT;
            }],
            [['tariff_id'], 'exist', 'skipOnError' => true, 'targetClass' => PolicyAccidentTariff::className(), 'targetAttribute' => ['tariff_id' => 'id'], 'when' => function($model) {
                return $model->type != self::TYPE_SPORT;
            }],
            [['source'], 'exist', 'skipOnError' => true, 'targetClass' => SourceCounter::className(), 'targetAttribute' => ['source' => 'id']],
            [['osgo_id'], 'exist', 'skipOnError' => true, 'targetClass' => PolicyOsgo::className(), 'targetAttribute' => ['osgo_id' => 'id']],
            [['created_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::className(), 'targetAttribute' => ['created_by' => 'id']],
            [['updated_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::className(), 'targetAttribute' => ['updated_by' => 'id']],
            [['deleted_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::className(), 'targetAttribute' => ['deleted_by' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('policy', 'ID'),
            'start_date' => Yii::t('policy', 'Start Date'),
            'end_date' => Yii::t('policy', 'End Date'),
            'days' => Yii::t('policy', 'Days'),
            'policy_series' => Yii::t('policy', 'Policy Series'),
            'policy_number' => Yii::t('policy', 'Policy Number'),
            'tariff_id' => Yii::t('policy', 'Prem ID'),
            'sport_type' => Yii::t('policy', 'Sport type'),
            'sport_list' => Yii::t('policy', 'Sport list'),
            'type' => Yii::t('policy', 'Insurance type'),
            'amount_uzs' => Yii::t('policy', 'Amount Uzs'),
            'amount_usd' => Yii::t('policy', 'Amount Usd'),
            'amount_otv_uzs' => Yii::t('policy', 'Amount Otv Uzs'),
            'amount_otv_usd' => Yii::t('policy', 'Amount Otv Usd'),
            'region_id' => Yii::t('policy', 'Region ID'),
            'district_id' => Yii::t('policy', 'District'),
            'app_first_name' => Yii::t('policy', 'App First Name'),
            'app_last_name' => Yii::t('policy', 'App Last Name'),
            'app_middle_name' => Yii::t('policy', 'App Middle Name'),
            'app_birthday' => Yii::t('policy', 'App Birthday'),
            'app_pinfl' => Yii::t('policy', 'App Pinfl'),
            'app_pass_sery' => Yii::t('policy', 'App Pass Sery'),
            'app_pass_num' => Yii::t('policy', 'App Pass Num'),
            'app_pass_issued_by' => Yii::t('policy', 'App Pass Issued By'),
            'app_pass_issue_date' => Yii::t('policy', 'App Pass Issue Date'),
            'app_phone' => Yii::t('policy', 'App Phone'),
            'app_email' => Yii::t('policy', 'App Email'),
            'app_address' => Yii::t('policy', 'App Address'),
            'app_gender' => Yii::t('policy', 'App Gender'),
            'doc_type' => Yii::t('policy', 'Doc type'),
            'source' => Yii::t('policy', 'Source'),
            'bot_user_id' => Yii::t('policy', 'Bot User ID'),
            'ins_anketa_id' => Yii::t('policy', 'Ins Anketa ID'),
            'ins_agent_id' => Yii::t('policy', 'Ins Agent ID'),
            'ins_policy_id' => Yii::t('policy', 'Ins Policy ID'),
            'uuid_ins' => Yii::t('policy', 'Uuid Ins'),
            'ins_log' => Yii::t('policy', 'Ins Log'),
            'status' => Yii::t('policy', 'Status'),
            'offer' => Yii::t('policy', 'Я прочитал и принимаю'),
            'created_by' => Yii::t('policy', 'Created By'),
            'updated_by' => Yii::t('policy', 'Updated By'),
            'deleted_by' => Yii::t('policy', 'Deleted By'),
            'created_at' => Yii::t('policy', 'Created At'),
            'updated_at' => Yii::t('policy', 'Updated At'),
            'deleted_at' => Yii::t('policy', 'Deleted At'),
            'insured_birthday' => Yii::t('policy', 'Insured Birthday'),
            'insured_last_name' => Yii::t('policy', 'Insured Last Name'),
            'insured_first_name' => Yii::t('policy', 'Insured First Name'),
            'insured_middle_name' => Yii::t('policy', 'Insured Middle Name'),
            'insured_pinfl' => Yii::t('policy', 'Insured Pinfl'),
            'insured_pass_num' => Yii::t('policy', 'Insured Pass Num'),
            'insured_pass_sery' => Yii::t('policy', 'Insured Pass Sery'),
            'insured_is_applicant' => Yii::t('policy', 'Insured Is Applicant'),

        ];
    }

    /**
     * @return false
     */
    public function beforeDelete()
    {
        if (!parent::beforeDelete()) {
            return false;
        }
        $this->status = self::STATUS_DELETED;
        $this->deleted_at = _date_current();
        $this->deleted_by = Yii::$app->getUser()->getId();
        $this->save(false);
        return false;
    }

    /**
     * @return void
     */
    public function _loadDefaultValues()
    {
        $phone_def = '+998';
        if (!empty(Yii::$app->session->get('b_u_id'))) {
            $bot_user_id = Yii::$app->session->get('b_u_id');
            $botModel = BotUser::findOne($bot_user_id);
            if (!empty($botModel->phone)) {
                $phone_def = '+'.clear_phone_full($botModel->phone);
            }
        }
        if (empty($this->company_id)) {
            $this->company_id = Company::COMPANY_KS;
        }
        $this->amount_uzs = ($this->type == self::TYPE_ACCIDENT) ? self::START_SUM_INSURANCE : 0;
        if ($this->type != self::TYPE_UZTRAVEL) {
            $this->start_date = date('d.m.Y', time());
            $this->setEndDate();
            $this->end_date = date('d.m.Y', strtotime($this->end_date));
        }

        $this->app_phone = $phone_def;

    }

    /**
     * Status
     */
    const STATUS_DELETED = -1;
    const STATUS_NEW = 0;
    const STATUS_ACTIVE = 1;
    const STATUS_GIVEN = 2;
    const STATUS_BRACKED = 3;

    /**
     * Status Array
     * @param integer|null $status
     * @return array|string
     */
    public static function getStatusArray($status = null)
    {
        $array = [
            self::STATUS_NEW => Yii::t('policy', 'New'),
            self::STATUS_GIVEN => Yii::t('policy', 'Given'),
            self::STATUS_BRACKED => Yii::t('policy', 'Bracked'),
        ];
        if(Yii::$app->user->can('administrator')) {
            $array[self::STATUS_DELETED] = Yii::t('policy', 'Deleted');
        }

        return $status === null ? $array : $array[$status];
    }

    /**
     * Status Name
     * @return string
     */
    public function getStatusName()
    {
        $array = [
            self::STATUS_NEW => '<span class="text-bold text-warning">' . self::getStatusArray(self::STATUS_NEW) . '</span>',
            self::STATUS_GIVEN => '<span class="text-bold text-green">' . self::getStatusArray(self::STATUS_GIVEN) . '</span>',
            self::STATUS_BRACKED => '<span class="text-bold text-red">' . self::getStatusArray(self::STATUS_BRACKED) . '</span>',
        ];

        if(Yii::$app->user->can('administrator')) {
            $array[self::STATUS_DELETED] = '<span class="text-bold text-red">' . self::getStatusArray(self::STATUS_DELETED) . '</span>';
        }

        return isset($array[$this->status]) ? $array[$this->status] : $this->status;
    }


    /**
     * Status
     */
    const TYPE_ACCIDENT = 261;
    const TYPE_DOCUMENT = 252;
    const TYPE_SPORT = 262;
    const TYPE_ECO = 263;
    const TYPE_TEZKOR = 264;
    const TYPE_UZTRAVEL = 265;
    const TYPE_PERSONAL = 266;

    /**
     * Status Array
     * @param integer|null $status
     * @return array|string
     */
    public static function getTypeArray($status = null)
    {
        $array = [
            self::TYPE_ACCIDENT => Yii::t('policy', 'Baxtsiz hodisa'),
            self::TYPE_DOCUMENT => Yii::t('policy', 'Shaxsiy hujjat'),
            self::TYPE_SPORT => Yii::t('policy', 'SPORT'),
            self::TYPE_ECO => Yii::t('policy', 'ECO'),
            self::TYPE_TEZKOR => Yii::t('policy', 'TEZKOR'),
            self::TYPE_UZTRAVEL => Yii::t('policy', 'UZTRAVEL'),
            self::TYPE_PERSONAL => Yii::t('policy', 'Shaxsiy'),
        ];

        return $status === null ? $array : $array[$status];
    }

    /**
     * Type Name
     * @return string
     */
    public function getTypeName()
    {
        $array = [
            self::TYPE_ACCIDENT => '<span class="text-bold text-warning">' . self::getTypeArray(self::TYPE_ACCIDENT) . '</span>',
            self::TYPE_DOCUMENT => '<span class="text-bold text-green">' . self::getTypeArray(self::TYPE_DOCUMENT) . '</span>',
            self::TYPE_SPORT => '<span class="text-bold text-red">' . self::getTypeArray(self::TYPE_SPORT) . '</span>',
            self::TYPE_ECO => '<span class="text-bold text-info">' . self::getTypeArray(self::TYPE_ECO) . '</span>',
            self::TYPE_TEZKOR => '<span class="text-bold text-primary">' . self::getTypeArray(self::TYPE_TEZKOR) . '</span>',
            self::TYPE_UZTRAVEL => '<span class="text-bold text-success">' . self::getTypeArray(self::TYPE_UZTRAVEL) . '</span>',
            self::TYPE_PERSONAL => '<span class="text-bold text-warning">' . self::getTypeArray(self::TYPE_PERSONAL) . '</span>',
        ];

        return isset($array[$this->type]) ? $array[$this->type] : $this->type;
    }

    /**
     * @return string
     */
    public function getAppFullName()
    {
        return $this->app_last_name . ' ' . $this->app_first_name .' ' . $this->app_middle_name;
    }

    /**
     * @return string
     */
    public function getFullPolicyNumber()
    {
        $policy_number = $this->policy_series ?: null;
        $policy_number .= (!empty($this->policy_number)) ? ' '.$this->policy_number : null;
        return $policy_number;
    }

    /**
     * @return string
     */
    public function getAppFullPassNumber()
    {
        $full_string = $this->app_pass_sery ?: null;
        $full_string .= (!empty($this->app_pass_num)) ? ' '.$this->app_pass_num : null;
        return $full_string;
    }

    /**
     * @return ActiveQuery
     */
    public function getPolicyOrder()
    {
        return $this->hasOne(PolicyOrder::className(), ['revision_id' => 'id'])->onCondition(['revision_model' => $this->formName()]);
    }

    /**
     * @return ActiveQuery
     */
    public function getPolicyOsgo()
    {
        return $this->hasOne(PolicyOsgo::className(), ['accident_id' => 'id']);
    }

    /**
     * Gets query for [[BotUser]].
     *
     * @return ActiveQuery
     */
    public function getBotUser()
    {
        return $this->hasOne(BotUser::className(), ['id' => 'bot_user_id']);
    }

    /**
     * Gets query for [[Region]].
     *
     * @return ActiveQuery
     */
    public function getRegion()
    {
        return $this->hasOne(HandbookFondRegion::className(), ['ins_id' => 'region_id']);
    }

    /**
     * Gets query for [[District0]].
     *
     * @return ActiveQuery
     */
    public function getDistrict()
    {
        return $this->hasOne(HandbookFondRegion::className(), ['ins_id' => 'district_id']);
    }

    /**
     * Gets query for [[Prem]].
     *
     * @return ActiveQuery
     */
    public function getPrem()
    {
        return $this->hasOne(PolicySportRate::className(), ['id' => 'tariff_id']);
    }

    /**
     * Gets query for [[Tariff]].
     *
     * @return ActiveQuery
     */
    public function getTariff()
    {
        if ($this->type == self::TYPE_SPORT) {
            return $this->hasOne(PolicySportRate::className(), ['id' => 'tariff_id']);
        }
        return $this->hasOne(PolicyAccidentTariff::className(), ['id' => 'tariff_id']);
    }

    /**
     * Gets query for [[AccidentTariff]].
     *
     * @return ActiveQuery
     */
    public function getAccidentTariff()
    {
        return $this->hasOne(PolicyAccidentTariff::className(), ['id' => 'tariff_id']);
    }

    /**
     * Gets query for [[Source0]].
     *
     * @return ActiveQuery
     */
    public function getSource0()
    {
        return $this->hasOne(SourceCounter::className(), ['id' => 'source']);
    }

    /**
     * Gets query for [[CreatedBy]].
     *
     * @return ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::className(), ['id' => 'created_by']);
    }

    /**
     * Gets query for [[UpdatedBy]].
     *
     * @return ActiveQuery
     */
    public function getUpdatedBy()
    {
        return $this->hasOne(User::className(), ['id' => 'updated_by']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getRefUser()
    {
        return $this->hasOne(User::className(), ['id' => 'ref_user_id']);
    }

    /**
     * Gets query for [[PolicyAccidentInsurers]].
     *
     * @return ActiveQuery
     */
    public function getPolicyAccidentInsurers()
    {
        return $this->hasMany(PolicyAccidentInsurer::className(), ['policy_accident_id' => 'id']);
    }

    /**
     * @return void
     */
    public function setEndDate()
    {
        $startDate = !empty($this->start_date) ? $this->start_date : date('Y-m-d');
        if ($this->type == self::TYPE_UZTRAVEL) {
            if (!empty($this->days)) {
                $days = (int)$this->days;
                $this->end_date = date('Y-m-d', strtotime("+{$days} days", strtotime($startDate)));
                $this->end_date = date('Y-m-d', strtotime("-1 day", strtotime($this->end_date)));
            } elseif (!empty($this->end_date)) {
                $start = strtotime($startDate);
                $end = strtotime($this->end_date);
                if ($start && $end) {
                    $diff = $end - $start;
                    $this->days = ($diff >= 0) ? round($diff / (60 * 60 * 24)) + 1 : 1;
                }
            } else {
                $this->end_date = date('Y-m-d', strtotime("+1 year", strtotime($startDate)));
                $this->end_date = date('Y-m-d', strtotime("-1 day", strtotime($this->end_date)));
                $this->days = 365;
            }
        } else {
            $this->end_date = date('Y-m-d', strtotime("+1 year", strtotime($startDate)));
            $this->end_date = date('Y-m-d', strtotime("-1 day", strtotime($this->end_date)));
        }
    }

    /**
     * @return string|null
     */
    public function getUuid_fond()
    {
        return $this->uuid_ins;
    }

    /**
     * @param $value
     */
    public function setUuid_fond($value)
    {
        $this->uuid_ins = $value;
    }

    /**
     * @return void
     */
    public function setRegion()
    {
        if (!empty($this->region_id)) {
            $handbookRegionModel = HandbookFondRegion::find()->where(['ins_id' => $this->region_id])->one();
            if (!empty($handbookRegionModel->handbookFondRegion)) {
                $districts = ArrayHelper::map($handbookRegionModel->handbookFondRegions, 'ins_id', 'ins_id');
                if (is_array($districts)) {
                    if (!in_array($this->district_id, $districts)){
                        $this->district_id = $handbookRegionModel->handbookFondRegion->ins_id;
                    }
                } else {
                    $this->district_id = $handbookRegionModel->handbookFondRegion->ins_id;
                }
            }
        } else {
            $car_number_prefix = '01';
            $region_list_info = HandbookFondRegion::_getAllModelsList();

            foreach ($region_list_info as $_key => $region) {
                if (in_array($car_number_prefix, explode(',',$region->car_number_prefixes))) {
                    $this->region_id = $region->ins_id; /*Setting $this->region_id id by car number*/
                    $this->district_id = $region->handbookFondRegion->ins_id; /*Setting $this->district_id id by car number*/
                    break;
                }
            }
        }

    }

    /**
     * @return void
     */
    public function setAppPhone()
    {
        if (empty($this->app_phone)) {
            $this->app_phone = '+998';
        }
    }


    /**
     * @return array|mixed
     */
    public function calculatePremPrice($rate_id=0)
    {
        if ($this->type == self::TYPE_SPORT) {
            return $this->calculatePremPriceSport($rate_id);
        }

        if ($this->type == self::TYPE_DOCUMENT || $this->type == self::TYPE_ECO || $this->type == self::TYPE_TEZKOR || $this->type == self::TYPE_UZTRAVEL || $this->type == self::TYPE_PERSONAL) {
            return $this->calculatePremPriceDocument($rate_id);
        }

        if ($this->company_id == Company::COMPANY_KS) {
            return $this->calculatePremPriceKs($rate_id);
        }

        if ($this->company_id == Company::COMPANY_MY) {
            return $this->calculatePremPriceMy();
        }

        return $this->calculatePremPriceOther($rate_id);
    }

    /**
     * @return array|int[]
     * @throws BadRequestHttpException
     */
    public function calculatePremPriceKs($rate_id=0)
    {
        $prem = 0;
        $sum = 0;
        $range_list = [];
        $min = 0;
        $max = 0;
        
        $tariffs = self::_getAccidentTariffs(Company::COMPANY_KS);

        if (!empty($tariffs) && empty($this->sport_type) && empty($this->doc_type)) {
            // Find the tariff matching current amount_otv_uzs (Coverage Sum) STRICTLY
            $selectedTariff = null;
            $selectedIndex = 0;
            foreach ($tariffs as $index => $tariff) {
                if ((int)$tariff['insurance_otv'] == (int)$this->amount_otv_uzs) {
                    $selectedTariff = $tariff;
                    $selectedIndex = $index;
                    break;
                }
            }
            
            if ($selectedTariff) {
                $prem = (int)$selectedTariff['insurance_premium'] * (int)$this->_persons_count;
                $sum = (int)$selectedTariff['insurance_otv'];
                $this->tariff_id = $selectedTariff['id'];
                $supported = true;
            } else {
                return [
                    'supported' => false,
                ];
            }
            
            $this->amount_uzs = $prem;
            $this->amount_otv_uzs = $sum;

            return [
                'prem' => $prem,
                'sum' => $sum,
                'supported' => true,
                'tariff_id' => $this->tariff_id
            ];
        }

        // Handle Sport and Doc types if they fall under KS (legacy logic moved here)
        return $this->calculatePremPriceOther($rate_id);
    }

    /**
     * @param int $rate_id
     * @return array
     */
    public function calculatePremPriceSport($rate_id = 0)
    {
        /*if ($this->company_id == Company::COMPANY_KS) {
            return $this->calculatePremPriceKsSport($rate_id);
        }*/

        if ($this->company_id == Company::COMPANY_MY) {
            return $this->calculatePremPriceMySport();
        }

        return [
            'supported' => false,
        ];
    }

    /**
     * @param int $rate_id
     * @return array
     */
    public function calculatePremPriceKsSport($rate_id = 0)
    {
        $tariffs = self::_getAccidentTariffsSport(Company::COMPANY_KS);
        $sumInsured = (int)$this->amount_otv_uzs;
        
        $selectedTariff = null;
        if (!empty($tariffs)) {
            foreach ($tariffs as $tariff) {
                if ((int)$tariff['insurance_otv'] == $sumInsured) {
                    $selectedTariff = $tariff;
                    break;
                }
            }
        }

        if ($selectedTariff) {
            $prem = (int)$selectedTariff['insurance_premium'] * (int)$this->_persons_count;
            $this->amount_uzs = $prem;
            $this->amount_otv_uzs = (int)$selectedTariff['insurance_otv'];
            $this->tariff_id = $selectedTariff['id'];
            
            return [
                'prem' => $prem,
                'sum' => $this->amount_otv_uzs,
                'supported' => true,
                'tariff_id' => $this->tariff_id
            ];
        }

        return [
            'supported' => false,
        ];
    }

    /**
     * @return array
     */
    public function calculatePremPriceMySport()
    {
        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl(EBASE_URL_MYINSURANCE);

        $handBookService->setLogin(Yii::$app->params['myInsuranceLogin']);
        $handBookService->setPassword(Yii::$app->params['myInsurancePassword']);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        $handBookService->setMethod(HandBookIns::METHOD_ACCIDENT_POST_CALC);
        
        $sumInsured = (int)$this->amount_otv_uzs;
        $productCode = self::PRODUCT_SPORT;

        $personsCount = (int)$this->_persons_count ?: 1;
        $persons = [];
        for ($i = 0; $i < $personsCount; $i++) {
            $persons[] = [
                'sumInsured' => (string)$sumInsured
            ];
        }

        $data = [
            'details' => [
                'productCode' => $productCode
            ],
            'persons' => $persons
        ];

        $handBookService->setParams($data);
        $responseData = $handBookService->sendRequestIns();

        $response = [
            'prem' => 0,
            'sum' => $sumInsured * $personsCount,
            'supported' => false
        ];

        if (!empty($responseData['premiumAmount'])) {
            $response['prem'] = (int)$responseData['premiumAmount'];
            $response['supported'] = true;
        } elseif (!empty($responseData['cost']['insurancePremium'])) {
            $response['prem'] = (int)$responseData['cost']['insurancePremium'];
            $response['supported'] = true;
        }

        if ($response['supported']) {
            $this->amount_uzs = $response['prem'];
            $this->amount_otv_uzs = $sumInsured;

            // Set tariff_id from the matching PolicyAccidentTariff record
            $tariffModel = PolicyAccidentTariff::find()
                ->where(['status' => 1, 'name' => $productCode])
                ->andWhere(['>=', 'premium', $sumInsured])
                ->andWhere(['<=', 'value', $sumInsured])
                ->one();
            if ($tariffModel) {
                $this->tariff_id = $tariffModel->id;
                $response['tariff_id'] = $tariffModel->id;
            }
        }

        return $response;
    }

    /**
     * Legacy/Default calculation logic
     * @param int $rate_id
     * @return array
     * @throws BadRequestHttpException
     */
    public function calculatePremPriceOther($rate_id=0)
    {
        $prem = 0;
        $sum = 0;
        $range_list = [];
        $min = 0;
        $max = 0;

        if(!empty($this->tariff_id) && ($this->type == self::TYPE_SPORT)) {
            $rateModel = PolicySportRate::findOne(['id' => $this->tariff_id]);
            $prem = !empty($rateModel->insurance_prem) ? $rateModel->insurance_prem : 0;
            $sum = !empty($rateModel->insurance_sum) ? $rateModel->insurance_sum : 0;
            $range_list = PolicySportRate::_getItemsListByInsParam($this->tariff_id);
            $min = array_key_first($range_list);
            $max = array_key_last($range_list);

        } elseif (!empty($this->doc_type) && is_array($this->doc_type) && empty($this->sport_type)) {
            $items = HandbookDocType::find()->where(['in', 'id', $this->doc_type])->all();
            if (!empty($items)) {
                foreach ($items as $item) {
                    $sum += $item->insurance_sum;
                    $prem += $item->insurance_prem;
                }
            }
        } elseif(!empty($this->sport_type)) {
            $rateModel = !empty(PolicySportRate::findOne(['id' => $rate_id , 'program_id' => $this->sport_type])) ? PolicySportRate::findOne(['id' => $rate_id , 'program_id' => $this->sport_type]) : PolicySportRate::findOne(['program_id' => $this->sport_type]);
            $prem = !empty($rateModel->insurance_prem) ? $rateModel->insurance_prem : 0;
            $sum = !empty($rateModel->insurance_sum) ? $rateModel->insurance_sum : 0;
            $range_list = PolicySportRate::_getItemsListByInsParam($this->sport_type);
            $min = array_key_first($range_list);
            $max = array_key_last($range_list);
            $rate_id = $rateModel->id;
        } else {
            $prem = !empty($this->amount_uzs) ? $this->amount_uzs : 0;
            $sum = ($prem * (self::INSURANCE_SUM_TIMES));
        }

        $this->amount_uzs = $prem ?: 0;
        $this->amount_otv_uzs = $sum ?: 0;
        
        return [
            'prem' => $prem,
            'sum' => $sum,
            'range_list' => $range_list,
            'min' => $min,
            'max' => max(0, $max),
            'rate_id' => $rate_id,
            'tariff_id' => $this->tariff_id
        ];
    }



    /**
     * @return array|int[]
     * @throws BadRequestHttpException
     */
    public function calculatePremPriceMy()
    {
        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl(EBASE_URL_MYINSURANCE);

        $handBookService->setLogin(Yii::$app->params['myInsuranceLogin']);
        $handBookService->setPassword(Yii::$app->params['myInsurancePassword']);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        $handBookService->setMethod(HandBookIns::METHOD_ACCIDENT_POST_CALC);
        
        $sumInsured = (int)$this->amount_otv_uzs;
        $tariffs = self::_getAccidentTariffs(Company::COMPANY_MY);
        $productCode = null;

        if (empty($productCode)) {
            // Pick a default product code if no range matches locally
            $productCode = !empty($tariffs) ? $tariffs[0]['product_code'] : self::PRODUCT_ACCIDENT;
            foreach ($tariffs as $tariff) {
                if ($tariff['product_code'] == self::PRODUCT_ACCIDENT) {
                    $productCode = $tariff['product_code'];
                    break;
                }
            }
        }

        $personsCount = (int)$this->_persons_count ?: 1;
        $persons = [];
        for ($i = 0; $i < $personsCount; $i++) {
            $persons[] = [
                'sumInsured' => (string)$sumInsured
            ];
        }

        $data = [
            'details' => [
                'productCode' => $productCode
            ],
            'persons' => $persons
        ];

        $handBookService->setParams($data);
        $responseData = $handBookService->sendRequestIns();
//        dd($responseData);
        $response = [
            'prem' => 0,
            'sum' => $sumInsured * $personsCount,
            'range_list' => [],
            'min' => 0,
            'max' => 0,
            'rate_id' => 0,
            'tariff_id' => $this->tariff_id,
            'supported' => false // Default to false, set to true if premium found
        ];

        if (!empty($responseData['premiumAmount'])) {
            $response['prem'] = (int)$responseData['premiumAmount'];
            $response['supported'] = true;
        } elseif (!empty($responseData['cost']['insurancePremium'])) {
            $response['prem'] = (int)$responseData['cost']['insurancePremium'];
            $response['supported'] = true;
        }
        if ($response['supported'] === false) {
             return [
                 'supported' => false,
             ];
        }

        $this->amount_uzs = $response['prem'];
        $this->amount_otv_uzs = $sumInsured;

        // Set tariff_id from the matching PolicyAccidentTariff record
        $tariffModel = PolicyAccidentTariff::find()
            ->where(['status' => 1, 'name' => $productCode])
            ->andWhere(['>=', 'premium', $sumInsured]) // premium = liability_max
            ->andWhere(['<=', 'value', $sumInsured])    // value = liability_min
            ->one();
        if ($tariffModel) {
            $this->tariff_id = $tariffModel->id;
            $response['tariff_id'] = $tariffModel->id;
        }

        return $response;
    }


    /**
     * @param $item
     * @return array|mixed|string|string[]
     * @throws BadRequestHttpException
     */
    public static function _getDidoxTinData($item=null)
    {
        $response = [];
        if (1) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(BASE_URL_DIDOX_API);
            $handBookService->setMethod(HandBookIns::METHOD_DIDOX_GET_PROFILE.$item);

            $data = $handBookService->sendRequestIns();
            if (!empty($data) && is_array($data)) {
                $response = $data;
            } else {
                $data = $handBookService->sendRequestIns();
                if (!empty($data) && is_array($data)) {
                    $response = $data;
                } else {
                    $data = $handBookService->sendRequestIns();
                    if (!empty($data) && is_array($data)) {
                        $response = $data;
                    }

                }

            }

        }

        return $response;
    }

    /**
     * @param $items
     * @return array|mixed|string|string[]
     * @throws BadRequestHttpException
     */
    public static function _getPassBirthdayData($items=null)
    {
        $response = [];
        if (1) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V1);
            $handBookService->setBearer(EBASE_URL_INS_V1_TOKEN);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handBookService->setMethod(HandBookIns::METHOD_OSGO_POST_PASSPORT_BIRTH_DATE);

            $handBookService->setParams([
                'birthDate' => !empty($items['birthday']) ? $items['birthday'] : '',
                'passportSeries' => !empty($items['pass_series']) ? $items['pass_series'] : '',
                'passportNumber' => !empty($items['pass_number']) ? $items['pass_number'] : '',
            ]);

            $data = $handBookService->sendRequestIns();
            if (!empty($data) && is_array($data) && empty($data['ERROR'])) {
                $response = $data;
                $response['FULL_NAME_TMP'] = !empty($response['LAST_NAME']) ? $response['LAST_NAME'] : '';
                $response['FULL_NAME_TMP'] .= !empty($response['FIRST_NAME']) ? " ".$response['FIRST_NAME'] : '';
                $response['FULL_NAME_TMP'] .= !empty($response['MIDDLE_NAME']) ? " ".$response['MIDDLE_NAME'] : '';
                if (!empty($data['PINFL'])) {
                    $response['PINFL'] = trim($data['PINFL']);
                    $items['pinfl'] = trim($data['PINFL']);
                }else {
                    $response['PINFL'] = null;
                }
                if (!empty($data['ADDRESS'])) {
                    $response['ADDRESS'] = trim($data['ADDRESS']);
                }else {
                    $response['ADDRESS'] = null;
                }

            } else {
                $data = $handBookService->sendRequestIns();

                if (!empty($data) && is_array($data) && empty($data['ERROR'])) {
                    $response = $data;
                    $response['FULL_NAME_TMP'] = !empty($response['LAST_NAME']) ? $response['LAST_NAME'] : '';
                    $response['FULL_NAME_TMP'] .= !empty($response['FIRST_NAME']) ? " ".$response['FIRST_NAME'] : '';
                    $response['FULL_NAME_TMP'] .= !empty($response['MIDDLE_NAME']) ? " ".$response['MIDDLE_NAME'] : '';
                    if (!empty($data['PINFL'])) {
                        $response['PINFL'] = trim($data['PINFL']);
                        $items['pinfl'] = trim($data['PINFL']);
                    }else {
                        $response['PINFL'] = null;
                    }
                    if (!empty($data['ADDRESS'])) {
                        $response['ADDRESS'] = trim($data['ADDRESS']);
                    }else {
                        $response['ADDRESS'] = null;
                    }

                } else {
                    $data = $handBookService->sendRequestIns();

                    if (!empty($data) && is_array($data) && empty($data['ERROR'])) {
                        $response = $data;
                        $response['FULL_NAME_TMP'] = !empty($response['LAST_NAME']) ? $response['LAST_NAME'] : '';
                        $response['FULL_NAME_TMP'] .= !empty($response['FIRST_NAME']) ? " ".$response['FIRST_NAME'] : '';
                        $response['FULL_NAME_TMP'] .= !empty($response['MIDDLE_NAME']) ? " ".$response['MIDDLE_NAME'] : '';
                        if (!empty($data['PINFL'])) {
                            $response['PINFL'] = trim($data['PINFL']);
                            $items['pinfl'] = trim($data['PINFL']);
                        }else {
                            $response['PINFL'] = null;
                        }
                        if (!empty($data['ADDRESS'])) {
                            $response['ADDRESS'] = trim($data['ADDRESS']);
                        }else {
                            $response['ADDRESS'] = null;
                        }

                    } else {
                        $response = $data;
                    }
                }
            }

        }

        return $response;
    }


    /**
     * @param $items
     * @return array|mixed|string|string[]
     * @throws BadRequestHttpException
     */
    public static function _getPassPersonalIDData($items=null)
    {
        $response = [];
        if (1) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V1);
            $handBookService->setBearer(EBASE_URL_INS_V1_TOKEN);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handBookService->setMethod(HandBookIns::METHOD_OSGO_POST_PASSPORT_PERSONAL_ID);

            $handBookService->setParams([
                'pinfl' => !empty($items['pinfl']) ? $items['pinfl'] : '',
                'passportSeries' => !empty($items['pass_series']) ? $items['pass_series'] : '',
                'passportNumber' => !empty($items['pass_number']) ? $items['pass_number'] : '',
            ]);

            $data = $handBookService->sendRequestIns();
            if (!empty($data) && is_array($data) && empty($data['ERROR'])) {
                $response = $data;
            } elseif (!empty($data['ERROR'])) {
                $response['ERROR'] = $data['ERROR'];
                $response['ERROR_MESSAGE'] = !empty($data['ERROR_MESSAGE']) ? $data['ERROR_MESSAGE'] : Yii::t('policy','Data not found by pinfl');
            } else {
                $data = $handBookService->sendRequestIns();
                if (!empty($data) && is_array($data) && empty($data['ERROR'])) {
                    $response = $data;
                } elseif (!empty($data['ERROR'])) {
                    $response['ERROR'] = $data['ERROR'];
                    $response['ERROR_MESSAGE'] = !empty($data['ERROR_MESSAGE']) ? $data['ERROR_MESSAGE'] : Yii::t('policy','Data not found by pinfl');
                } else {
                    $data = $handBookService->sendRequestIns();
                    if (!empty($data) && is_array($data) && empty($data['ERROR'])) {
                        $response = $data;
                    } elseif (!empty($data['ERROR'])) {
                        $response['ERROR'] = $data['ERROR'];
                        $response['ERROR_MESSAGE'] = !empty($data['ERROR_MESSAGE']) ? $data['ERROR_MESSAGE'] : Yii::t('policy','Data not found by pinfl');
                    } else {
                        $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                        _send_error("_getPassPersonalIDData - ".$title, json_encode($data,JSON_UNESCAPED_UNICODE));
                        $response['ERROR'] = 422;
                        $response['ERROR_MESSAGE'] = $title;
                    }
                }
            }

        }

        return $response;
    }

    /**
     * @param $items
     * @return array|mixed|string|string[]
     * @throws BadRequestHttpException
     */
    public static function _getIsPensionerData($items=null)
    {
        $response = [];
        if (1) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V1);
            $handBookService->setBearer(EBASE_URL_INS_V1_TOKEN);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handBookService->setMethod(HandBookIns::METHOD_OSGO_POST_IS_PENSIONER);

            $handBookService->setParams([
                'pinfl' => !empty($items['pinfl']) ? $items['pinfl'] : '',
                'passportSeries' => !empty($items['pass_series']) ? $items['pass_series'] : '',
                'passportNumber' => !empty($items['pass_number']) ? $items['pass_number'] : '',
            ]);

            $data = $handBookService->sendRequestIns();
            if (!empty($data) && is_array($data) && empty($data['ERROR'])) {
                $response = $data;
            } elseif (!empty($data['ERROR'])) {
                $response['ERROR'] = $data['ERROR'];
                $response['ERROR_MESSAGE'] = !empty($data['ERROR_MESSAGE']) ? $data['ERROR_MESSAGE'] : Yii::t('policy','Data not found by pinfl');
            } else {
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                _send_error("_getIsPensioner - ".$title, json_encode($data,JSON_UNESCAPED_UNICODE));
                $response['ERROR'] = 422;
                $response['ERROR_MESSAGE'] = $title;
            }

        }

        return $response;
    }

    /**
     * @param $items
     * @return array|mixed|string|string[]
     * @throws BadRequestHttpException
     */
    public static function _getProvidedDiscountsData($items=null)
    {
        $response = [];
        if (1) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V1);
            $handBookService->setBearer(EBASE_URL_INS_V1_TOKEN);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handBookService->setMethod(HandBookIns::METHOD_OSGO_POST_PROVIDED_DISCOUNTS);

            $handBookService->setParams([
                'pinfl' => !empty($items['pinfl']) ? $items['pinfl'] : '',
                'govNumber' => !empty($items['govNumber']) ? $items['govNumber'] : '',
            ]);

            $data = $handBookService->sendRequestIns();
            if (!empty($data) && is_array($data) && empty($data['ERROR'])) {
                $response = $data;
            } elseif (!empty($data['ERROR'])) {
                $response['ERROR'] = $data['ERROR'];
                $response['ERROR_MESSAGE'] = !empty($data['ERROR_MESSAGE']) ? $data['ERROR_MESSAGE'] : Yii::t('policy','Data not found by pinfl');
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
     *
     */
    public function confirmPayment()
    {
        $this->sendNewPolicyInfoMessage();
    }

    /**
     *
     */
    public function cancelPayment()
    {
//        $this->sendCancelPolicyInfoMessage();
    }

    /**
     *
     */
    public function sendNewPolicyInfoMessage($message_id=null, $only_bot=false)
    {
        $policy_number = !empty($this->fullPolicyNumber) ? $this->fullPolicyNumber : '<b>'.Yii::t('policy', 'Polis nomer topilmadi.').'</b>';
        if (!empty($this->download_url)) {
            $policy_link = '<a href="'.$this->download_url.'">'.$policy_number.'</a>';
            $policy_link_dw = '<a href="'.$this->download_url.'"><b>'.Yii::t('policy','Download policy').'</b></a>';
        } else {
            $policy_link = !empty($this->ins_policy_id) ? '<a href="https://openapi.ksc.uz/p/'.$this->ins_policy_id.'/'.$this->ins_anketa_id.'">'.$policy_number.'</a>' : '<b>'.Yii::t('policy', 'Xatolik!!! Polis uuid berilmadi.').'</b>';
            $policy_link_dw = !empty($this->ins_policy_id) ? '<a href="https://openapi.ksc.uz/p/'.$this->ins_policy_id.'/'.$this->ins_anketa_id.'"><b>'.Yii::t('policy','Download policy').'</b></a>' : '<b>'.Yii::t('policy', 'Xatolik!!! Polis uuid berilmadi.').'</b>';
        }
        $text = Yii::t('policy',"🌐 {website}.\n E-{type}{buy_message}.\n Telefon: {phone}.\n Summasi: {amount_uzs} UZS.\n To`lov turi: {payment_type}. \n Polis: {policy}.\n Vaqti: {time}\n",[
            'website' => Yii::$app->name,
            'type' => self::getTypeArray($this->type),
            'buy_message' => $only_bot ? '' : ' '.Yii::t('policy', 'sotib olindi'),
            'phone' => mask_to_phone_format($this->app_phone),
            'amount_uzs' => number_format($this->amount_uzs,'0','.',' '),
            'payment_type' => !empty($this->policyOrder->payment_type) ? mb_strtoupper($this->policyOrder->payment_type) : '<b> topilmadi!!!</b>',
            'policy' => $policy_link,
            'id' => $this->ins_anketa_id,
            'time' => $this->updated_at,
        ]);
        if (!empty($this->botUser)) {
            $text_bot_user = $text;
            $bot_token = !empty(Yii::$app->params['tg.botTokenRobot']) ? Yii::$app->params['tg.botTokenRobot'] : null;
            if (!empty($policy_link)) {
                $text_bot_user .= "\n💾 {$policy_link_dw}";
            }
            $res = sendTelegramData('sendMessage', [
                'chat_id' => $this->botUser->t_id,
                'text' => $text_bot_user,
                'parse_mode' => 'HTML'
            ],$bot_token,'policy_buy_osgo_bot_user');
            $_name = !empty($this->botUser->first_name) ? trim($this->botUser->first_name) : $this->botUser->t_id;
            $t_id = $this->botUser->t_id;
            $t_link = "<a href='tg://user?id={$t_id}'>{$_name}</a>";
            if (!empty($this->botUser->phone)) {
                $phone = $this->botUser->phone;
                $t_link = "<a href='https://t.me/+{$phone}'>{$_name}</a>";
            }
            $full_str = !empty($this->botUser->t_username) ? "@".$this->botUser->t_username : $t_link;
            $text .= "\n🌐 {$full_str}";
        }

        /*if (!empty($this->ins_agent_id) && ($insAgentModel = InsAgent::findOne(['id' => $this->ins_agent_id])) != null) {
            $source_name = $insAgentModel->user_id;
            $text .= "\n🆔 Agent: {$source_name}";
        } else*/if (!empty($this->source0)) {
        $source_name=$this->source0->name;
        $text .= "\n📲  {$source_name}";
    }


        if (!empty($message_id)) {
            $chat_id = $this->bot_group_chat_id;
            $res = sendTelegramData('editMessageText', [
                'chat_id' => $chat_id,
                'message_id' => $message_id,
                'text' => $text,
                'parse_mode' => 'HTML'
            ],BOT_TOKENT_SALE,'policy_buy_accident');

        } elseif (!$only_bot) {
            $chat_id = $this->bot_group_chat_id;
            $res = sendTelegramData('sendMessage', [
                'chat_id' => $chat_id,
                'text' => $text,
                'parse_mode' => 'HTML'
            ],BOT_TOKENT_SALE,'policy_buy_accident');
        }
    }

    /**
     *
     */
    public function sendCancelPolicyInfoMessage()
    {
        $text = Yii::t('policy','❌ Polis to`lovi bekor qilindi. Telefon: {phone}. Summasi: {amount_uzs} UZS. To`lov turi: {payment_type}. Polis: {policy}',[
            'phone' => '+'.$this->app_phone,
            'amount_uzs' => number_format($this->amount_uzs,'0','.',' '),
            'payment_type' => !empty($this->policyOrder->payment_type) ? mb_strtoupper($this->policyOrder->payment_type) : 'topilmadi!!!',
            'policy' => !empty($this->fullPolicyNumber) ? '<a href="'.$this->downloadPolicyFondUrl.'?id='.$this->uuid_ins.'">'.$this->fullPolicyNumber.'</a>' : '<b>'.Yii::t('policy', 'Xatolik!!! Polis berilmadi.').'</b>',
        ]);

        Yii::warning("\n\n$text\n");

        $res = sendTelegramData('sendMessage', [
            'chat_id' => $this->bot_group_chat_id,
            'text' => $text,
            'parse_mode' => 'HTML'
        ],BOT_TOKENT_SALE,'policy_buy_travel');

    }

    /**
     * @return bool
     * @throws BadRequestHttpException
     */
    public function saveInsAnketa()
    {
        // Dispatch to correct method based on company
        if ($this->company_id == Company::COMPANY_MY) {
            return $this->saveInsAnketaMy();
        }

        if ($this->company_id == Company::COMPANY_KS) {
            return $this->saveInsAnketaKs();
        }
        
        return false;
    }

    /**
     * Save insurance anketa for Company KS
     * @return bool
     * @throws BadRequestHttpException
     */
    public function saveInsAnketaKs()
    {
        if (empty($this->ins_anketa_id) && empty($this->policy_number)) {
            $data = [
                'program_id' => !empty($this->tariff_id) ? $this->tariff_id : 1,
                'start_date' => date('Y-m-d',strtotime($this->start_date)),
                'owner' => [
                    'pinfl' => $this->app_pinfl,
                    'pass_sery' => $this->app_pass_sery,
                    'pass_num' => $this->app_pass_num,
                    'date_birth' => date('Y-m-d',strtotime($this->app_birthday)),
                    'last_name' => $this->app_last_name,
                    'first_name' => $this->app_first_name,
                    'patronym_name' => $this->app_middle_name,
                    'oblast' => $this->region_id,
                    'rayon' => $this->district_id,
                    'phone' => clear_phone_full($this->app_phone),
                    'address' => $this->app_address,
                    'gender' => true,
                ],
            ];
            if ($this->insured_is_applicant) {
                $data['insured'] = [
                    "pinfl" => $this->app_pinfl,
                    "pass_sery" => $this->app_pass_sery,
                    "pass_num" => $this->app_pass_num,
                    "date_birth" => !empty($this->app_birthday) ? date('Y-m-d', strtotime($this->app_birthday)) : null,
                    "last_name" => $this->app_last_name,
                    "first_name" => $this->app_first_name,
                    "patronym_name" => $this->app_middle_name,
                ];
            } else {
                $data['insured'] = [
                    "pinfl" => $this->insured_pinfl,
                    "pass_sery" => $this->insured_pass_sery,
                    "pass_num" => $this->insured_pass_num,
                    "date_birth" => !empty($this->insured_birthday) ? date('Y-m-d', strtotime($this->insured_birthday)) : null,
                    "last_name" => $this->insured_last_name,
                    "first_name" => $this->insured_first_name,
                    "patronym_name" => $this->insured_middle_name,
                ];
            }

            if (!empty($this->policyAccidentInsurers)) {
                $insurer = [];
                foreach ($this->policyAccidentInsurers as $accidentInsurer) {
                    $insurer[]= [
                        'passery' => $accidentInsurer->pass_sery,
                        'pasnumber' => $accidentInsurer->pass_num,
                        'last_name' => $accidentInsurer->last_name,
                        'first_name' => $accidentInsurer->first_name,
                        'middle_name' => $accidentInsurer->middle_name,
                    ];
                }
                $data['insured_list'] = $insurer;
            }
            $companyModel = Company::findOne($this->company_id);

            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V2);
            $handBookService->setLogin($companyModel->login);
            $handBookService->setPassword($companyModel->password);
            $handBookService->setMethod(HandBookIns::METHOD_ACCIDENT_POST_CREATE_ANKETA_KS);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);

            if (!empty($this->ins_agent_id) && (!empty(Settings::getValueByKey(Settings::KEY_REFERRAL_AGENT)))) {
                $insAgentModel = InsAgent::findOne(['id' => $this->ins_agent_id]);
                if (!empty($insAgentModel->token)) {
                    $handBookService->setBearer(trim($insAgentModel->token));
                }
            }

            if (!empty($data)) {
                $handBookService->setParams($data);
                $data = $handBookService->sendRequestIns();
                if (!empty($data['result']) && !empty($data['result_message']) && ($data['result_message'] == 'Authorization incorrect')) {
                    $this->ins_agent_id = 63;
                    $insAgentModel = InsAgent::findOne(['id' => $this->ins_agent_id]);
                    if (!empty($insAgentModel->token)) {
                        $handBookService->setBearer(trim($insAgentModel->token));
                    } else {
                        $handBookService->setBearer(null);
                    }
                    $data = $handBookService->sendRequestIns();
                }
                if (!empty($data['anketa_id'])) {
                    $response = $data;
                    $this->ins_log = json_encode($data);
                    $this->ins_anketa_id = $response['anketa_id'] ?: null;
                    $this->uuid_ins = isset($response['uuid']) ? $response['uuid'] : null;
                    if (!$this->save(false)) {
                        _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive) $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                    return true;
                } else {
                    $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                    $titleLog = Yii::t('policy', 'KS Company API - Anketa saqlashda xatolik');
                    $this->_tmp_message = $title;
                    _send_error($titleLog, json_encode($data,JSON_UNESCAPED_UNICODE));

                    $session = Yii::$app->session;
                    if (!$session->isActive) $session->open();

                    if (!empty($data['error_text']) && !empty($data['error_code'])) {
                        $session->addFlash('error', $data['error_text']);
                    } else {
                        $session->addFlash('error', $title);
                    }
                    $this->ins_log = json_encode($data);
                    $this->save(false);
                }
            }
        }

        return false;
    }


    /**
     * Save insurance anketa for Company MY (formerly NEO) using different API structure
     * @return bool
     * @throws BadRequestHttpException
     */
    public function saveInsAnketaMy()
    {
        if (empty($this->ins_anketa_id) && empty($this->policy_number)) {
            $productCode = null;
            $sumInsured = (int)$this->amount_otv_uzs;
            
            if ($this->type == self::TYPE_SPORT) {
                $productCode = self::PRODUCT_SPORT;
            } elseif ($this->type == self::TYPE_DOCUMENT) {
                $productCode = self::PRODUCT_DOCUMENT;
            } elseif ($this->type == self::TYPE_ECO) {
                $productCode = self::PRODUCT_ECO;
            } elseif ($this->type == self::TYPE_TEZKOR) {
                $productCode = self::PRODUCT_TEZKOR;
            } elseif ($this->type == self::TYPE_UZTRAVEL) {
                $productCode = self::PRODUCT_UZTRAVEL;
            } elseif ($this->type == self::TYPE_PERSONAL) {
                $productCode = self::PRODUCT_PERSONAL;
            } else {
                $tariffs = self::_getAccidentTariffs(Company::COMPANY_MY);

                // Find matching product by range (same as calculatePremPriceMy)
                $matchingProducts = [];
                foreach ($tariffs as $tariff) {
                    if ($sumInsured >= (int)$tariff['liability_min'] && $sumInsured <= (int)$tariff['liability_max']) {
                        $matchingProducts[] = $tariff;
                    }
                }

                if (!empty($matchingProducts)) {
                    // Prioritize 'baxtsiz_accident'
                    $selectedProduct = $matchingProducts[0];
                    foreach ($matchingProducts as $product) {
                        if ($product['product_code'] == self::PRODUCT_ACCIDENT) {
                            $selectedProduct = $product;
                            break;
                        }
                    }
                    $productCode = $selectedProduct['product_code'];
                }

                if (empty($productCode)) {
                    $productCode = self::PRODUCT_ACCIDENT; // Fallback
                }
            }

            $data = [
                'applicant' => [
                    'person' => [
                        'passportData' => [
                            'pinfl' => $this->app_pinfl,
                            'seria' => $this->app_pass_sery,
                            'number' => $this->app_pass_num,
                            'issuedBy' => !empty($this->app_pass_issued_by) ? $this->app_pass_issued_by : ('УВД ' . mb_strtoupper(!empty($this->region) ? $this->region->name_uz : 'TOSHKENT')),
                            'issueDate' => !empty($this->app_pass_issue_date) ? date('Y-m-d', strtotime($this->app_pass_issue_date)) : date('Y-m-d', strtotime($this->app_birthday))
                        ],
                        'fullName' => [
                            'firstname' => $this->app_first_name,
                            'lastname' => $this->app_last_name,
                            'middlename' => $this->app_middle_name
                        ],
                        'residentType' => 1,
                        'phone' => clear_phone_full($this->app_phone),
                        'birthDate' => date('Y-m-d', strtotime($this->app_birthday)),
                        'address' => $this->app_address,
                        'countryId' => 210, // Uzbekistan
                        'regionId' => (int)$this->region_id,
                        'districtId' => (int)$this->district_id
                    ]
                ],
                'details' => [
                    'startDate' => date('Y-m-d', strtotime($this->start_date)),
                    'endDate' => date('Y-m-d', strtotime($this->end_date)),
                    'productCode' => $productCode
                ],
                'cost' => [
                    'insurancePremium' => (int)$this->amount_uzs,
                    'sumInsured' => (int)$this->amount_otv_uzs
                ],
                'persons' => []
            ];

            if ($this->type == self::TYPE_UZTRAVEL) {
                $this->setEndDate();
                $data['details']['startDate'] = date('Y-m-d', strtotime($this->start_date));
                $data['details']['endDate'] = date('Y-m-d', strtotime($this->end_date));
                $data['details']['days'] = (int)$this->days;
            }

            // Add insured persons
            if ($this->insured_is_applicant || $this->type == self::TYPE_DOCUMENT || $this->type == self::TYPE_ECO || $this->type == self::TYPE_TEZKOR || $this->type == self::TYPE_UZTRAVEL || $this->type == self::TYPE_PERSONAL) {
                $data['persons'][] = [
                    'residentType' => 1,
                    'passportData' => [
                        'pinfl' => $this->app_pinfl,
                        'seria' => $this->app_pass_sery,
                        'number' => $this->app_pass_num,
                        'issuedBy' => !empty($this->app_pass_issued_by) ? $this->app_pass_issued_by : ('УВД ' . mb_strtoupper(!empty($this->region) ? $this->region->name_uz : 'TOSHKENT')),
                        'issueDate' => !empty($this->app_pass_issue_date) ? date('Y-m-d', strtotime($this->app_pass_issue_date)) : date('Y-m-d', strtotime($this->app_birthday))
                    ],
                    'fullName' => [
                        'firstname' => $this->app_first_name,
                        'lastname' => $this->app_last_name,
                        'middlename' => $this->app_middle_name
                    ],
                    'phone' => clear_phone_full($this->app_phone),
                    'birthDate' => date('Y-m-d', strtotime($this->app_birthday)),
                    'address' => $this->app_address,
                    'countryId' => 210,
                    'regionId' => (int)$this->region_id,
                    'districtId' => (int)$this->district_id,
                    'insurancePremium' => (int)($this->amount_uzs / ($this->_persons_count ?: 1)),
                    'sumInsured' => (int)$this->amount_otv_uzs
                ];
            } else {
                // Add separate insured person
                $data['persons'][] = [
                    'residentType' => 1,
                    'passportData' => [
                        'pinfl' => $this->insured_pinfl,
                        'seria' => $this->insured_pass_sery,
                        'number' => $this->insured_pass_num,
                        'issuedBy' => 'УВД ' . mb_strtoupper(!empty($this->region) ? $this->region->name_uz : 'TOSHKENT'),
                        'issueDate' => !empty($this->insured_pass_issue_date) ? date('Y-m-d', strtotime($this->insured_pass_issue_date)) : date('Y-m-d', strtotime($this->insured_birthday))
                    ],
                    'fullName' => [
                        'firstname' => $this->insured_first_name,
                        'lastname' => $this->insured_last_name,
                        'middlename' => $this->insured_middle_name
                    ],
                    'phone' => clear_phone_full($this->app_phone),
                    'birthDate' => date('Y-m-d', strtotime($this->insured_birthday)),
                    'address' => $this->app_address,
                    'countryId' => 210,
                    'regionId' => (int)$this->region_id,
                    'districtId' => (int)$this->district_id,
                    'insurancePremium' => (int)($this->amount_uzs / ($this->_persons_count ?: 1)),
                    'sumInsured' => (int)$this->amount_otv_uzs
                ];
            }

            // Add additional insured persons if any
            if (!empty($this->policyAccidentInsurers)) {
                foreach ($this->policyAccidentInsurers as $insurer) {
                    $data['persons'][] = [
                        'residentType' => 1,
                        'passportData' => [
                            'pinfl' => $insurer->pinfl ?? '',
                            'seria' => $insurer->pass_sery,
                            'number' => $insurer->pass_num,
                            'issuedBy' => !empty($insurer->pass_issued_by) ? $insurer->pass_issued_by : 'УВД TOSHKENT',
                            'issueDate' => !empty($insurer->pass_issue_date) ? date('Y-m-d', strtotime($insurer->pass_issue_date)) : date('Y-m-d')
                        ],
                        'fullName' => [
                            'firstname' => $insurer->first_name,
                            'lastname' => $insurer->last_name,
                            'middlename' => $insurer->middle_name
                        ],
                        'phone' => clear_phone_full($insurer->phone ?: $this->app_phone),
                        'birthDate' => !empty($insurer->birthday) ? date('Y-m-d', strtotime($insurer->birthday)) : date('Y-m-d'),
                        'address' => !empty($insurer->address) ? $insurer->address : $this->app_address,
                        'countryId' => 210,
                        'regionId' => (int)$this->region_id,
                        'districtId' => (int)$this->district_id,
                        'insurancePremium' => (int)($this->amount_uzs / ($this->_persons_count ?: 1)),
                        'sumInsured' => (int)$this->amount_otv_uzs
                    ];
                }
            }

            $companyModel = Company::findOne($this->company_id);

            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_MYINSURANCE);
            $handBookService->setLogin(Yii::$app->params['myInsuranceLogin']);
            $handBookService->setPassword(Yii::$app->params['myInsurancePassword']);
            $handBookService->setMethod(HandBookIns::METHOD_ACCIDENT_POST_SALE);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);

            if (!empty($this->ins_agent_id) && (!empty(Settings::getValueByKey(Settings::KEY_REFERRAL_AGENT)))) {
                $insAgentModel = InsAgent::findOne(['id' => $this->ins_agent_id]);
                if (!empty($insAgentModel->token)) {
                    $handBookService->setBearer(trim($insAgentModel->token));
                }
            }

            if (!empty($data)) {
                $handBookService->setParams($data);
                $responseData = $handBookService->sendRequestIns();
                
                if (!empty($responseData['result']) && !empty($responseData['result_message']) && ($responseData['result_message'] == 'Authorization incorrect')) {
                    $this->ins_agent_id = 63;
                    $insAgentModel = InsAgent::findOne(['id' => $this->ins_agent_id]);
                    if (!empty($insAgentModel->token)) {
                        $handBookService->setBearer(trim($insAgentModel->token));
                    } else {
                        $handBookService->setBearer(null);
                    }
                    $responseData = $handBookService->sendRequestIns();
                }

                // Handle response - looking for contract_id, policyId, id, or anketa_id
                if (!empty($responseData['contract_id']) || (isset($responseData['result']) && (string)$responseData['result'] === '0') || !empty($responseData['policyId']) || !empty($responseData['id']) || !empty($responseData['anketa_id'])) {
                    $response = $responseData;
                    $this->ins_log = json_encode($responseData);
                    $this->ins_anketa_id = $response['contract_id'] ?? $response['policyId'] ?? $response['id'] ?? $response['anketa_id'] ?? null;
                    $this->amount_uzs = !empty($response['amount']) ? (float)$response['amount'] : $this->amount_uzs;
                    $this->uuid_ins = isset($response['uuid']) ? $response['uuid'] : null;
                    $this->download_url = isset($response['url']) ? $response['url'] : null;
                    
                    if (!$this->save(false)) {
                        _send_error('Policy Accident model save error (Second Company)', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive) $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }

                    if (!empty($this->policyOrder)) {
                        $this->policyOrder->total_amount = $this->amount_uzs;
                        $this->policyOrder->save(false);
                    }

                    return true;
                } else {
                    $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                    $titleLog = Yii::t('policy', 'Second Company API - Anketa saqlashda xatolik');
                    $this->_tmp_message = $title;
                    _send_error($titleLog, json_encode($responseData, JSON_UNESCAPED_UNICODE));

                    $session = Yii::$app->session;
                    if (!$session->isActive) $session->open();

                    if (!empty($responseData['error_text']) && !empty($responseData['error_code'])) {
                        $session->addFlash('error', $responseData['error_text']);
                    } elseif (!empty($responseData['message'])) {
                        $session->addFlash('error', $responseData['message']);
                    } else {
                        $session->addFlash('error', $title);
                    }
                    
                    $this->ins_log = json_encode($responseData);
                    if (!$this->save(false)) {
                        _send_error('Policy Accident model save error (Second Company)', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive) $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                }
            }
        }

        return false;
    }

    /**
     * @param string $sery
     * @param null $number
     * @return array
     */
    public static function checkPolicy($sery = 'EKSL', $number= null)
    {
        $result = [
            'status' => false,
            'response' => null,
        ];

        $policy_number = intval($number);

        $length = strlen($policy_number);

        $policy_number_gen = '';
        if($length < 7) {
            for($i = 0; $i < 7-$length; $i++) {
                $policy_number_gen .= '0';
            }
            $policy_number_gen .= $policy_number;
        } else {
            $policy_number_gen = $policy_number;
        }
        $model = self::findOne(['policy_series' => $sery, 'policy_number' => $policy_number_gen]);
        if (!empty($model)) {
            if (!empty($model->policyOrder) && $model->policyOrder->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID) {
                $result['response'] = [
                    'policy_number' => $model->fullPolicyNumber,
                    'begin_date' => $model->start_date,
                    'end_date' => $model->end_date,
                    'payment' => $model->amount_uzs,
                    'address' => $model->app_address,
                ];
                $result['status'] = true;
            }
        }

        return $result;
    }


    /**
     * @inheritdoc
     */
    public function beforeSave($insert)
    {
        return parent::beforeSave($insert);
    }


    /**
     * @inheritdoc
     */
    public function afterSave($insert, $changedAttributes) {
        parent::afterSave($insert, $changedAttributes);
        if (empty($this->policyOrder)) {
            $model = new PolicyOrder([
                'parent_user_id' => !empty($this->createdBy->parent_user_id) ? $this->createdBy->parent_user_id : $this->created_by,
                'user_id' => $this->created_by,
                'company_id' => $this->company_id,
                'revision_id' => $this->primaryKey,
                'revision_model' => $this->formName(),
                'first_name' => $this->app_first_name,
                'phone' => clear_phone_full($this->app_phone),
                'total_amount' => $this->amount_uzs,
            ]);
            if ($this->type == self::TYPE_ACCIDENT){
                $model->type = PolicyOrder::PRODUCT_TYPE_ACCIDENT;
            } else if ($this->type == self::TYPE_SPORT) {
                $model->type = PolicyOrder::PRODUCT_TYPE_SPORT;
            } else if ($this->type == self::TYPE_DOCUMENT) {
                $model->type = PolicyOrder::PRODUCT_TYPE_DOCUMENT;
            } else if ($this->type == self::TYPE_ECO) {
                $model->type = PolicyOrder::PRODUCT_TYPE_ECO;
            } else if ($this->type == self::TYPE_TEZKOR) {
                $model->type = PolicyOrder::PRODUCT_TYPE_TEZKOR;
            } else if ($this->type == self::TYPE_UZTRAVEL) {
                $model->type = PolicyOrder::PRODUCT_TYPE_UZTRAVEL;
            } else if ($this->type == self::TYPE_PERSONAL) {
                $model->type = PolicyOrder::PRODUCT_TYPE_PERSONAL;
            }
            if (!$model->save()) {
                $title = 'Policy osgo order save error';
                _send_error($title,json_encode(['error' => $model->errors],JSON_UNESCAPED_UNICODE));
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                throw new BadRequestHttpException($title);
            }
        }
        return true;
    }


    /**
     * LegalTypes model to array
     * @return array
     */
    public static function getDocTypeList()
    {
        $name_field = 'name_'._lang();
        return ArrayHelper::map(HandbookDocType::_getItemsList(), 'id', $name_field);
    }

    /**
     * Sport List model to array
     * @return array
     */
    public static function getSportList($program_id=null)
    {
        $name_field = 'name_'._lang();
        return ArrayHelper::map(PolicySportList::_getItemsList($program_id), 'id', $name_field);
    }

    /**
     * Sport Types model to array
     * @return array
     */
    public static function getSportProgramList()
    {
        $name_field = 'name_'._lang();
        return ArrayHelper::map(PolicySportProgram::_getItemsList(), 'id', $name_field);
    }

    /**
     * Status
     */
    const TYPE_SPORT_1 = 1;
    const TYPE_SPORT_2 = 2;

    /**
     * Status Array
     * @param integer|null $status
     * @return array|string
     */
    public static function getTypeSportArray($status = null)
    {
        $array = [
            self::TYPE_SPORT_1 => Yii::t('policy', '1 - группа риска (высокорисковые)'),
            self::TYPE_SPORT_2 => Yii::t('policy', '2 - группа риска (среднего риска)'),
        ];

        return $status === null ? $array : $array[$status];
    }

    /**
     * Type Name
     * @return string
     */
    public function getTypeSportName()
    {
        $array = [
            self::TYPE_SPORT_1 => '<span class="text-bold text-warning">' . self::getTypeArray(self::TYPE_SPORT_1) . '</span>',
            self::TYPE_SPORT_2 => '<span class="text-bold text-green">' . self::getTypeArray(self::TYPE_SPORT_2) . '</span>',
        ];

        return isset($array[$this->type]) ? $array[$this->type] : $this->type;
    }

    /**
     * Gets query for [[Company]].
     *
     * @return ActiveQuery
     */
    public function getCompany()
    {
        return $this->hasOne(Company::className(), ['id' => 'company_id']);
    }

    /**
     * @return bool
     * @throws BadRequestHttpException
     */
    public function savePolicy(): bool
    {
        if (!empty($this->ins_anketa_id) && empty($this->policy_number)) {
            $data = [
                'anketa_id' => $this->ins_anketa_id,
            ];

            $handBookService = new HandBookIns();
            $companyModel = Company::findOne($this->company_id);
            if (!empty($companyModel)) {
                $handBookService->setBearer($companyModel->token_from);
            } else {
                $handBookService->setBearer(EBASE_URL_INS_TOKEN_DD);
            }
            $handBookService->setMethod(HandBookIns::METHOD_ACCIDENT_POST_CREATE_POLICY);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);

            if (!empty($data)) {
                $handBookService->setParams($data);
                $data = $handBookService->sendRequestIns();
                if (!empty($data['anketa_id']) && !empty($response['polis_id'])) {
                    $response = $data;
                    $this->ins_log = json_encode($data);
                    $this->ins_anketa_id = $response['anketa_id'] ?: null;
                    $this->ins_policy_id = $response['polis_id'] ?: null;
                    $this->policy_series = $response['policy_series'] ?: null;
                    $this->policy_number = $response['policy_number'] ?: null;
                    $this->uuid_ins = isset($response['uuid']) ? $response['uuid'] : null;
                    if (!$this->save(false)) {
                        _send_error('Policy Accident model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive) $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                    return true;
                } elseif (!empty($data['anketa_id'])) {
                    $this->ins_log = json_encode($data);
                    if (!$this->save(false)) {
                        _send_error('Policy Accident model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive) $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                    $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                    $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik uuid bosh qaytdi');
                    $this->_tmp_message = $title;
                    _send_error($titleLog, json_encode($data,JSON_UNESCAPED_UNICODE));
                    $session = Yii::$app->session;
                    if (!$session->isActive) $session->open();
                    $session->addFlash('error', $title);
//                    throw new BadRequestHttpException($title);

                } else {
                    $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                    $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik');
                    $this->_tmp_message = $title;
                    _send_error($titleLog, json_encode($data,JSON_UNESCAPED_UNICODE));

                    $session = Yii::$app->session;
                    if (!$session->isActive) $session->open();

                    if (!empty($data['error_text']) && !empty($data['error_code'])) {
                        $session->addFlash('error', $data['error_text']);
                    } else {
                        $session->addFlash('error', $title);
                    }
                    $this->ins_log = json_encode($data);
                    if (!$this->save(false)) {
                        _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive) $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }

                }
            }
        }

        return false;
    }


    /**
     * @return string
     */
    public function getBaseDownloadUrl()
    {
        return "https://openapi.ksc.uz/p/";
    }

    /**
     * @return string
     */
    public function getDownloadPolicyFondUrl()
    {
        return $this->baseDownloadUrl."{$this->ins_policy_id}/{$this->ins_anketa_id}";
    }

    /**
     * @return int|string
     * @throws \yii\base\Exception
     */
    public function getDownloadPolicyPdfLocalUrl()
    {
        return $this->downloadPolicyFondUrl;
    }

    /**
     * @param int $company_id
     * @return array|mixed
     * @throws BadRequestHttpException
     */
    public static function _getAccidentTariffs($company_id = Company::COMPANY_KS)
    {
        if ($company_id == Company::COMPANY_MY) {
            return self::_getAccidentTariffsMy();
        }

        return self::_getAccidentTariffsKs();
    }

    /**
     * @return array|mixed
     * @throws BadRequestHttpException
     */
    public static function _getAccidentTariffsKs()
    {
        $company_id = Company::COMPANY_KS;
        if (self::$_tariffs === null) {
            self::$_tariffs = [];
        }

        if (isset(self::$_tariffs[$company_id]) && self::$_tariffs[$company_id] !== null) {
            return self::$_tariffs[$company_id];
        }

        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl(EBASE_URL_INS_V2);
        $company = Company::findOne($company_id);
        if (!empty($company) && !empty($company->login)) {
            $handBookService->setLogin($company->login);
            $handBookService->setPassword($company->password);
        }
        $handBookService->setMethod('v1/accident');
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_GET);
        $data = $handBookService->sendRequestIns();

        $programs = [];
        if (!empty($data)) {
            if (isset($data['programs']) && is_array($data['programs'])) {
                $programs = $data['programs'];
            } elseif (isset($data['data']) && is_array($data['data'])) {
                $programs = $data['data'];
            } elseif (is_array($data) && isset($data[0]['insurance_otv'])) {
                $programs = $data;
            }
        }



        // Sync to DB if we have new programs
        if (!empty($programs)) {
            // Force schema refresh to recognize the new 'premium' column
            try {
                \Yii::$app->db->getSchema()->refresh();
                \Yii::$app->db->getSchema()->refreshTableSchema('policy_accident_tariff');
            } catch (\Exception $e) {}

            $currentApiIds = [];
            $weight = 0;
            foreach ($programs as $item) {
                $api_id = (int)($item['id'] ?? 0);
                if ($api_id <= 0) continue;
                $currentApiIds[] = $api_id;

                $model = PolicyAccidentTariff::findOne(['ins_id' => $api_id]);
                if (!$model) {
                    $model = new PolicyAccidentTariff();
                    $model->ins_id = $api_id;
                }
                $model->name = 'accident';
                $model->value = (float)($item['insurance_otv'] ?? 0);
                $model->premium = (float)($item['insurance_premium'] ?? 0);
                $model->status = 1;
                $model->weight = ++$weight;
                $model->save();
            }
            // Deactivate others
            if (!empty($currentApiIds)) {
                PolicyAccidentTariff::updateAll(['status' => 0], ['not in', 'ins_id', $currentApiIds]);
            }
        }

        // Always return from DB to be the source of truth, specifically for name 'accident'
        $dbTariffs = PolicyAccidentTariff::find()
            ->where(['status' => 1, 'name' => 'accident'])
            ->orderBy(['weight' => SORT_ASC])
            ->asArray()
            ->all();
        $finalPrograms = [];
        foreach ($dbTariffs as $p) {
            $finalPrograms[] = [
                'id' => $p['ins_id'], // Using API ID as the identifier for calculation
                'insurance_premium' => (int)$p['premium'],
                'insurance_otv' => (int)$p['value'],
                'name' => number_format((int)$p['value'], 0, '.', ' ') . ' UZS',
            ];
        }

        self::$_tariffs[$company_id] = $finalPrograms;
        return $finalPrograms;
    }

    /**
     * @return array|mixed
     * @throws BadRequestHttpException
     */
    public static function _getAccidentTariffsMy()
    {
        $company_id = Company::COMPANY_MY;
        if (self::$_tariffs === null) {
            self::$_tariffs = [];
        }

        if (isset(self::$_tariffs[$company_id]) && self::$_tariffs[$company_id] !== null) {
            return self::$_tariffs[$company_id];
        }

        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl(EBASE_URL_MYINSURANCE);
        $handBookService->setLogin(Yii::$app->params['myInsuranceLogin']);
        $handBookService->setPassword(Yii::$app->params['myInsurancePassword']);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_GET);
        $handBookService->setMethod(HandBookIns::METHOD_ACCIDENT_GET_PRODUCTS);

        $data = $handBookService->sendRequestIns();

        $items = $data['items'] ?? $data; // Handle both direct array and 'items' wrapper

        // Sync ALL items to DB
        if (!empty($items) && is_array($items)) {
            try {
                \Yii::$app->db->getSchema()->refresh();
                \Yii::$app->db->getSchema()->refreshTableSchema('policy_accident_tariff');
            } catch (\Exception $e) {}

            $currentApiIds = [];
            $weight = 0;
            foreach ($items as $item) {
                $productCode = $item['product_code'] ?? ($item['productCode'] ?? '');
                $api_id = (int)($item['product_id'] ?? ($item['id'] ?? 0));
                if ($api_id <= 0) continue;

                $currentApiIds[] = $api_id;

                $model = PolicyAccidentTariff::findOne(['ins_id' => $api_id]);
                if (!$model) {
                    $model = new PolicyAccidentTariff();
                    $model->ins_id = $api_id;
                }
                $model->name = $productCode; // product_code → name
                $model->value = (float)($item['liability_min'] ?? 0); // liability_min → value
                $model->premium = (float)($item['liability_max'] ?? 0); // liability_max → premium
                $model->status = 1;
                $model->weight = ++$weight;
                $model->save();
            }
            // Deactivate others
            if (!empty($currentApiIds)) {
                PolicyAccidentTariff::updateAll(['status' => 0], ['and', ['not in', 'ins_id', $currentApiIds], ['not', ['name' => null]]]);
            }
        }

        // Return from DB filtered by PRODUCT_ACCIDENT for backward compatibility
        $dbTariffs = PolicyAccidentTariff::find()
            ->where(['status' => 1, 'name' => self::PRODUCT_ACCIDENT])
            ->orderBy(['weight' => SORT_ASC])
            ->asArray()
            ->all();
        $finalPrograms = [];
        foreach ($dbTariffs as $p) {
            $finalPrograms[] = [
                'id' => $p['ins_id'],
                'insurance_premium' => 0,
                'insurance_otv' => (int)$p['premium'], // liability_max
                'liability_min' => (int)$p['value'], // liability_min
                'liability_max' => (int)$p['premium'], // liability_max
                'name' => number_format((int)$p['premium'], 0, '.', ' ') . ' UZS',
                'product_code' => $p['name'],
            ];
        }

        self::$_tariffs[$company_id] = $finalPrograms;
        return $finalPrograms;
    }

    /**
     * @param int $company_id
     * @return array|mixed
     * @throws BadRequestHttpException
     */
    public static function _getAccidentTariffsSport($company_id = Company::COMPANY_KS)
    {
        /*if ($company_id == Company::COMPANY_MY) {
        return self::_getAccidentTariffsMySport();
    }

    return self::_getAccidentTariffsKsSport();*/

    if ($company_id == Company::COMPANY_MY) {
        return self::_getAccidentTariffsMySport();
    }

    return [];
    }

    /**
     * @return array|mixed
     * @throws BadRequestHttpException
     */
    public static function _getAccidentTariffsKsSport()
    {
        $company_id = Company::COMPANY_KS;
        if (self::$_tariffs === null) {
            self::$_tariffs = [];
        }

        $cache_key = $company_id . '_sport';
        if (isset(self::$_tariffs[$cache_key]) && self::$_tariffs[$cache_key] !== null) {
            return self::$_tariffs[$cache_key];
        }

        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl(EBASE_URL_INS_V2);
        $company = Company::findOne($company_id);
        if (!empty($company) && !empty($company->login)) {
            $handBookService->setLogin($company->login);
            $handBookService->setPassword($company->password);
        }
        $handBookService->setMethod('v1/accident');
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_GET);
        $data = $handBookService->sendRequestIns();

        $programs = [];
        if (!empty($data)) {
            if (isset($data['programs']) && is_array($data['programs'])) {
                $programs = $data['programs'];
            } elseif (isset($data['data']) && is_array($data['data'])) {
                $programs = $data['data'];
            } elseif (is_array($data) && isset($data[0]['insurance_otv'])) {
                $programs = $data;
            }
        }

        // Sync to DB if we have new programs
        if (!empty($programs)) {
            $currentApiIds = [];
            $weight = 0;
            foreach ($programs as $item) {
                $api_id = (int)($item['id'] ?? 0);
                if ($api_id <= 0) continue;
                
                // For KS, Sport often has specific titles or IDs. 
                // We'll save them with name 'sport' to differentiate.
                // NOTE: If KS has a distinct endpoint for sport, it should be used here.
                
                $currentApiIds[] = $api_id;

                $model = PolicyAccidentTariff::findOne(['ins_id' => $api_id]);
                if (!$model) {
                    $model = new PolicyAccidentTariff();
                    $model->ins_id = $api_id;
                }
                $model->name = 'sport'; // Differentiate from 'accident'
                $model->value = (float)($item['insurance_otv'] ?? 0);
                $model->premium = (float)($item['insurance_premium'] ?? 0);
                $model->status = 1;
                $model->weight = ++$weight;
                $model->save();
            }
        }

        // Return from DB
        $dbTariffs = PolicyAccidentTariff::find()
            ->where(['status' => 1, 'name' => 'sport'])
            ->orderBy(['weight' => SORT_ASC])
            ->asArray()
            ->all();
        
        $finalPrograms = [];
        foreach ($dbTariffs as $p) {
            $finalPrograms[] = [
                'id' => $p['ins_id'],
                'insurance_premium' => (int)$p['premium'],
                'insurance_otv' => (int)$p['value'],
                'name' => number_format((int)$p['value'], 0, '.', ' ') . ' UZS',
            ];
        }

        self::$_tariffs[$cache_key] = $finalPrograms;
        return $finalPrograms;
    }

    /**
     * @return array|mixed
     * @throws BadRequestHttpException
     */
    public static function _getAccidentTariffsMySport()
    {
        $company_id = Company::COMPANY_MY;
        $cache_key = $company_id . '_sport';
        
        if (self::$_tariffs === null) {
            self::$_tariffs = [];
        }

        if (isset(self::$_tariffs[$cache_key]) && self::$_tariffs[$cache_key] !== null) {
            return self::$_tariffs[$cache_key];
        }

        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl(EBASE_URL_MYINSURANCE);
        $handBookService->setLogin(Yii::$app->params['myInsuranceLogin']);
        $handBookService->setPassword(Yii::$app->params['myInsurancePassword']);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_GET);
        $handBookService->setMethod(HandBookIns::METHOD_ACCIDENT_GET_PRODUCTS);

        $data = $handBookService->sendRequestIns();

        $programs = [];
        $items = $data['items'] ?? $data;
        
        if (!empty($items) && is_array($items)) {
            foreach ($items as $item) {
                $productCode = $item['product_code'] ?? ($item['productCode'] ?? '');
                
                // Only take tariffs for 'sport_insurance'
                if ($productCode !== self::PRODUCT_SPORT) {
                    continue;
                }

                $otv_max = $item['liability_max'] ?? ($item['insurance_otv'] ?? ($item['sumInsured'] ?? 0));
                $otv_min = $item['liability_min'] ?? 0;
                
                if ($otv_max > 0) {
                    $programs[] = [
                        'id' => $item['product_id'] ?? ($item['id'] ?? ($item['product_code'] ?? 0)),
                        'name' => $item['product_name_uzb'] ?? ($item['name'] ?? ($item['productName'] ?? '')),
                        'insurance_premium' => $item['insurance_premium'] ?? ($item['premiumAmount'] ?? 0),
                        'insurance_otv' => $otv_max,
                        'liability_min' => $otv_min,
                        'liability_max' => $otv_max,
                        'product_code' => $productCode,
                    ];
                }
            }
        }

        self::$_tariffs[$cache_key] = $programs;
        return self::$_tariffs[$cache_key];
    }
    /**
     * @param int $rate_id
     * @return array
     */
    public function calculatePremPriceDocument($rate_id = 0)
    {
        if ($this->company_id == Company::COMPANY_MY) {
            return $this->calculatePremPriceMyDocument();
        }

        return [
            'supported' => false,
        ];
    }

    /**
     * @return array
     */
    public function calculatePremPriceMyDocument()
    {
        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl(EBASE_URL_MYINSURANCE);

        $handBookService->setLogin(Yii::$app->params['myInsuranceLogin']);
        $handBookService->setPassword(Yii::$app->params['myInsurancePassword']);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        $handBookService->setMethod(HandBookIns::METHOD_ACCIDENT_POST_CALC);
        
        $sumInsured = (int)$this->amount_otv_uzs;
        $productCode = self::PRODUCT_DOCUMENT;
        if ($this->type == self::TYPE_ECO) {
            $productCode = self::PRODUCT_ECO;
        } elseif ($this->type == self::TYPE_TEZKOR) {
            $productCode = self::PRODUCT_TEZKOR;
        } elseif ($this->type == self::TYPE_UZTRAVEL) {
            $productCode = self::PRODUCT_UZTRAVEL;
        } elseif ($this->type == self::TYPE_PERSONAL) {
            $productCode = self::PRODUCT_PERSONAL;
        }

        $personsCount = (int)$this->_persons_count ?: 1;
        $persons = [];
        for ($i = 0; $i < $personsCount; $i++) {
            $persons[] = [
                'sumInsured' => (string)$sumInsured
            ];
        }

        $data = [
            'details' => [
                'productCode' => $productCode
            ],
            'persons' => $persons
        ];

        if ($this->type == self::TYPE_UZTRAVEL) {
            $this->setEndDate();
            $data['details']['startDate'] = !empty($this->start_date) ? date('d.m.Y', strtotime($this->start_date)) : date('d.m.Y');
            $data['details']['endDate'] = !empty($this->end_date) ? date('d.m.Y', strtotime($this->end_date)) : date('d.m.Y', strtotime("+1 year"));
            $data['details']['days'] = (int)$this->days;
        }

        $handBookService->setParams($data);
        $responseData = $handBookService->sendRequestIns();

        $response = [
            'prem' => 0,
            'sum' => $sumInsured * $personsCount,
            'supported' => false
        ];

        if (!empty($responseData['premiumAmount'])) {
            $response['prem'] = (int)$responseData['premiumAmount'];
            $response['supported'] = true;
        } elseif (!empty($responseData['cost']['insurancePremium'])) {
            $response['prem'] = (int)$responseData['cost']['insurancePremium'];
            $response['supported'] = true;
        }

        if ($response['supported']) {
            $this->amount_uzs = $response['prem'];
            $this->amount_otv_uzs = $sumInsured;

            // Set tariff_id from the matching PolicyAccidentTariff record
            $tariffModel = PolicyAccidentTariff::find()
                ->where(['status' => 1, 'name' => $productCode])
                ->andWhere(['>=', 'premium', $sumInsured])
                ->andWhere(['<=', 'value', $sumInsured])
                ->one();
            if ($tariffModel) {
                $this->tariff_id = $tariffModel->id;
                $response['tariff_id'] = $tariffModel->id;
            }
        }

        return $response;
    }

    /**
     * @param int $company_id
     * @return array|mixed
     * @throws BadRequestHttpException
     */
    public static function _getAccidentTariffsDocument($company_id = Company::COMPANY_KS, $product_type = self::PRODUCT_DOCUMENT)
    {
        if ($company_id == Company::COMPANY_MY) {
            return self::_getAccidentTariffsMyDocument($product_type);
        }

        return [];
    }

    /**
     * @return array|mixed
     * @throws BadRequestHttpException
     */
    public static function _getAccidentTariffsMyDocument($product_type = self::PRODUCT_DOCUMENT)
    {
        $company_id = Company::COMPANY_MY;
        if (self::$_tariffs === null) {
            self::$_tariffs = [];
        }

        if (isset(self::$_tariffs[$company_id . '_' . $product_type]) && self::$_tariffs[$company_id . '_' . $product_type] !== null) {
            return self::$_tariffs[$company_id . '_' . $product_type];
        }

        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl(EBASE_URL_MYINSURANCE);
        $handBookService->setLogin(Yii::$app->params['myInsuranceLogin']);
        $handBookService->setPassword(Yii::$app->params['myInsurancePassword']);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_GET);
        $handBookService->setMethod(HandBookIns::METHOD_ACCIDENT_GET_PRODUCTS);

        $data = $handBookService->sendRequestIns();

        $programs = [];
        $items = $data['items'] ?? $data; // Handle both direct array and 'items' wrapper
        
        if (!empty($items) && is_array($items)) {
            foreach ($items as $item) {
                $productCode = $item['product_code'] ?? ($item['productCode'] ?? '');
                
                // Only take tariffs for the requested product code
                if ($productCode !== $product_type) {
                    continue;
                }

                $otv_max = $item['liability_max'] ?? ($item['insurance_otv'] ?? ($item['sumInsured'] ?? 0));
                $otv_min = $item['liability_min'] ?? 0;
                
                if ($otv_max > 0) {
                    $programs[] = [
                        'id' => $item['product_id'] ?? ($item['id'] ?? ($item['product_code'] ?? 0)),
                        'name' => $item['product_name_uzb'] ?? ($item['name'] ?? ($item['productName'] ?? '')),
                        'insurance_premium' => $item['insurance_premium'] ?? ($item['premiumAmount'] ?? 0),
                        'insurance_otv' => $otv_max,
                        'liability_min' => $otv_min,
                        'liability_max' => $otv_max,
                        'product_code' => $productCode,
                    ];
                }
            }
        }

        self::$_tariffs[$company_id . '_' . $product_type] = $programs;
        return $programs;
    }
}
