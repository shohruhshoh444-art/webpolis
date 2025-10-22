<?php

namespace frontend\models;

use common\library\payment\models\PaymentTransaction;
use Yii;
use yii\base\Model;

/**
 * CommentForm is the model behind the contact form.
 *
 * @property integer $payment_type
 */
class PaymentForm extends Model
{
    public $payment_type;

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['payment_type'], 'required', 'message' => Yii::t('policy', 'To\'lov usulini tanlash shart')],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'payment_type' => Yii::t('frontend', 'To\'lov usulini tanlang'),
        ];
    }

    public function getPaymentList()
    {
        return PaymentTransaction::getPaymentTypeImgArray();
    }

}
