<?php

namespace backend\modules\handbook\models;

use backend\modules\policy\models\PolicyAccident;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\PolicyTravel;
use backend\modules\translatemanager\models\Language;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\db\Expression;
use yii\web\Cookie;

/**
 * This is the model class for table "{{%ins_agent}}".
 *
 * @property int $id
 * @property int|null $user_id
 * @property string|null $login
 * @property string|null $promo_code
 * @property int|null $promo_count
 * @property string|null $promo_code_tr
 * @property int|null $promo_count_tr
 * @property string|null $promo_code_ac
 * @property int|null $promo_count_ac
 * @property string|null $promo_code_dc
 * @property int|null $promo_count_dc
 * @property string|null $promo_code_st
 * @property int|null $promo_count_st
 * @property string|null $promo_code_op
 * @property int|null $promo_count_op
 * @property string|null $promo_code_or
 * @property int|null $promo_count_or
 * @property string|null $promo_code_gs
 * @property int|null $promo_count_gs
 * @property string|null $promo_code_km
 * @property int|null $promo_count_km
 * @property string|null $promo_code_ku
 * @property int|null $promo_count_ku
 * @property string|null $promo_code_kx
 * @property int|null $promo_count_kx
 * @property string|null $promo_code_kp
 * @property int|null $promo_count_kp
 * @property string|null $promo_code_al
 * @property int|null $promo_count_al
 * @property int|null $division_id
 * @property string|null $division_name
 * @property string|null $phone
 * @property string|null $token
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property InsAgentLog[] $insAgentLogs
 */
class InsAgent extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%ins_agent}}';
    }

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::className(),
                'value' => _date_current(),
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['user_id'], 'default', 'value' => null],
            [['user_id'], 'integer'],
            [['promo_code'], 'unique'],
            [['promo_code', 'token', 'promo_code_tr', 'promo_code_ac', 'promo_code_dc', 'promo_code_st', ], 'string'],
            [['created_at', 'updated_at', 'promo_count', 'division_id', 'division_name', 'promo_count_tr',
                'promo_count_ac',
                'promo_count_dc',
                'promo_count_st',
                'promo_code_op',
                'promo_count_op',
                'promo_code_or',
                'promo_count_or',
                'promo_code_gs',
                'promo_count_gs',
                'promo_code_km',
                'promo_count_km',
                'promo_code_ku',
                'promo_count_ku',
                'promo_code_kx',
                'promo_count_kx',
                'promo_code_kp',
                'promo_count_kp',
                'promo_code_al',
                'promo_count_al',
                'phone',
                ], 'safe'],
            [['login'], 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('agent', 'ID'),
            'user_id' => Yii::t('agent', 'User ID'),
            'login' => Yii::t('agent', 'Login'),
            'promo_code' => Yii::t('agent', 'Promo code'),
            'promo_count' => Yii::t('agent', 'Promo count'),
            'division_id' => Yii::t('agent', 'Division id'),
            'division_name' => Yii::t('agent', 'Division name'),
            'token' => Yii::t('agent', 'Token'),
            'created_at' => Yii::t('agent', 'Created At'),
            'updated_at' => Yii::t('agent', 'Updated At'),
        ];
    }

    /**
     * Gets query for [[InsAgentLogs]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getInsAgentLogs()
    {
        return $this->hasMany(InsAgentLog::className(), ['ins_agent_id' => 'id']);
    }

    public static function _getPromoPrefixList()
    {
        $list = [
            'tr' => '/policy/travel/calculate',
            'ac' => '/policy/accident/form',
            'dc' => '/policy/document/form',
            'st' => '/policy/sport/form',
            'op' => '/policy/osgop/form',
        ];
        return $list;
    }

    public static function _getPromoPrefixName()
    {
        $list = [
            'tr' => 'Travel',
            'ac' => 'Baxtsiz hodisa',
            'dc' => 'Shahsiy hujjat',
            'st' => 'Sportchi sug\'urtasi',
            'op' => 'E-OSGOP (Tashuvchi)',
        ];
        return $list;
    }

    public static function _getPolicySoldCount($id)
    {
        $null = new Expression('NULL');
        $list = [
            'os' => PolicyOsgo::find()
                ->where(['is not', 'ins_anketa_id', $null])
                ->andWhere(['is not', 'policy_series', $null])
                ->andWhere(['status' => PolicyOsgo::STATUS_GIVEN])
                ->andWhere(['product_type' => PolicyOsgo::PRODUCT_TYPE_OSGO])
                ->andWhere(['ins_agent_id' => $id])
                ->count(),
            'op' => PolicyOsgo::find()
                ->where(['is not', 'ins_anketa_id', $null])
                ->andWhere(['is not', 'policy_series', $null])
                ->andWhere(['status' => PolicyOsgo::STATUS_GIVEN])
                ->andWhere(['product_type' => PolicyOsgo::PRODUCT_TYPE_OSGOP])
                ->andWhere(['ins_agent_id' => $id])
                ->count(),
            'tr' => PolicyTravel::find()
                ->where(['is not', 'ins_anketa_id', $null])
                ->andWhere(['is not', 'policy_series', $null])
                ->andWhere(['status' => PolicyOsgo::STATUS_GIVEN])
                ->andWhere(['ins_agent_id' => $id])
                ->count(),
            'ac' => PolicyAccident::find()
                ->where(['is not', 'ins_anketa_id', $null])
                ->andWhere(['is not', 'policy_series', $null])
                ->andWhere(['status' => PolicyOsgo::STATUS_GIVEN])
                ->andWhere(['ins_agent_id' => $id])
                ->andWhere(['type' => PolicyAccident::TYPE_ACCIDENT])
                ->count(),
            'dc' => PolicyAccident::find()
                ->where(['is not', 'ins_anketa_id', $null])
                ->andWhere(['is not', 'policy_series', $null])
                ->andWhere(['status' => PolicyOsgo::STATUS_GIVEN])
                ->andWhere(['ins_agent_id' => $id])
                ->andWhere(['type' => PolicyAccident::TYPE_DOCUMENT])
                ->count(),
            'st' => PolicyAccident::find()
                ->where(['is not', 'ins_anketa_id', $null])
                ->andWhere(['is not', 'policy_series', $null])
                ->andWhere(['status' => PolicyOsgo::STATUS_GIVEN])
                ->andWhere(['ins_agent_id' => $id])
                ->andWhere(['type' => PolicyAccident::TYPE_SPORT])
                ->count(),
        ];
        return $list;
    }

    /**
     * @param $length
     * @return false|string
     */
    public static function couponCodeGenerator()
    {
        $coupon_generated = randomString();
        if ((self::findOne(['promo_code' => $coupon_generated])) != null) {
            $coupon_generated = self::couponCodeGenerator();
        }
        return $coupon_generated;
    }

    /**
     * @return false|string|null
     */
    public function promoGenerate()
    {
        if (empty($this->promo_code)) {
            $promo = self::couponCodeGenerator();
        } else {
            $promo = $this->promo_code;
        }
        $this->promo_code = $promo;
        $prefix_list = self::_getPromoPrefixList();
        if (!empty($prefix_list)) {
            foreach ($prefix_list as $prefix => $link) {
                $prop_name = 'promo_code_'.$prefix;
                $promo_tmp = mb_strtoupper($prefix.$promo);
                $this->$prop_name = $promo_tmp;
            }
        }
        if (!$this->save()) {
            Yii::warning($this->errors);
            _send_error('InsAgent promo not saved', json_encode($this->errors, JSON_UNESCAPED_UNICODE));
        }

        return $this->promo_code;
    }


    /**
     * @param $code
     * @return array
     */
    public static function counterSource($code)
    {
        $length = mb_strlen($code);
        $prefix = null;
        if ($length>5) {
            $prefix = mb_substr($code,0,2);
            $code = mb_substr($code,2);
        }
        Yii::warning("\n\n\nINS AGENT counterSource\n\n\n");
        Yii::warning($prefix);
        Yii::warning($code);
        $code_ar = explode('p-', $code);
        if (!empty($code_ar[1]) && is_numeric(trim($code_ar[1]))) {
            $code = trim($code_ar[1]);
        }
        Yii::warning("\n\n\nINS AGENT counterSource CODE\n\n\n");
        Yii::warning($code);
        $column_name = 'promo_count';
        $url = '/policy/osgo/form';
        if (!empty($prefix)) {
            $column_name .='_'.$prefix;
            $prefix_list = InsAgent::_getPromoPrefixList();
            if (!empty($prefix_list)) {
                foreach ($prefix_list as $prefix_i => $link) {
                    if ($prefix_i == mb_strtolower($prefix)) {
                        $url = $link;
                    }
                }
            }
        }
        $column_name = mb_strtolower($column_name);
        $sourceModel = (is_numeric($code)) ? self::findOne(['id' => $code]) : self::findOne(['promo_code' => $code]);
        $sid = null;
        if (!empty($sourceModel)) {
            $sourceModel->updateCounters([$column_name => 1]);
            $sid = $sourceModel->id;
            $session = Yii::$app->session;
            $session['source_promo_id'] = [
                'number' => $sid,
                'lifetime' => 3600*24*365*10,
            ];
            $cookie = new Cookie([
                'name' => 'source_promo_id',
                'domain' => '',
                'value' => $sid,
                'expire' => time() + 86400 * 365 * 10
            ]);
            Yii::$app->response->cookies->add($cookie);
        }
        Yii::warning("\n\n\nINS AGENT counterSource SID\n\n\n");
        Yii::warning($code);
        $response = [
            $url,
            's_p_id' => $sid,
        ];
        return $response;
    }

}
