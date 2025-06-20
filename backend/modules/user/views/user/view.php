<?php

use backend\modules\admin\components\Helper;
use backend\modules\policy\models\search\PolicyOrderSearch;
use backend\modules\user\models\UserProduct;
use common\models\User;
use yii\data\ActiveDataProvider;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $searchModel PolicyOrderSearch */
/* @var $dataProvider ActiveDataProvider */
/* @var $model common\models\User */
/* @var $userCards array */ // BU QATORNI QO'SHING

$this->title = clear_phone_full($model->username);
$this->params['breadcrumbs'][] = ['label' => Yii::t('model', 'Users'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>

<div class="user-view box box-info">
    <div class="box-body">
        <p class="btn-group">
            <?php
            if (Helper::checkRoute('update'))
                echo Html::a(Yii::t('policy', 'Update'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']);

            if (Helper::checkRoute('delete'))
                echo Html::a(Yii::t('policy', 'Delete'), ['delete', 'id' => $model->id], [
                    'class' => 'btn btn-danger',
                    'data' => [
                        'confirm' => Yii::t('views', 'Are you sure you want to delete this item?'),
                        'method' => 'post',
                    ],
                ]); ?>
        </p>
        <?= DetailView::widget([
            'model' => $model,
            'attributes' => [
//                'username',
                [
                    'attribute' => 'phone',
                    'format' => 'raw',
                    'value' => function (User $model) {
                        $full_str = '+'.$model->phone;
                        return mask_to_phone_format($full_str);
                    },
                ],
                'first_name',
                'last_name',
                'middle_name',
                'birth_date',
                'latitude',
                'longitude',
                'address',
                'pass_series',
                'pass_number',
                [
                    'attribute' => 'regionName',
                    'format' => 'raw',
                    'value' => $model->getRegionName(),
                ],
                [
                    'attribute' => 'districtName',
                    'format' => 'raw',
                    'value' => $model->getDistrictName(),
                ],
                [
                    'label' => 'Карталар',
                    'format' => 'raw',
                    'value' => function ($model) use ($userCards) { // USE QO'SHING!
                        if (empty($userCards)) {
                            return '<span class="text-muted"><i class="fa fa-info-circle"></i> Карта қўшилмаган</span>';
                        }

                        $html = '<div class="cards-container">';
                        foreach ($userCards as $index => $card) {
                            // Karta turini aniqlash
                            $cardType = 'Unknown';
                            $badgeClass = 'badge-secondary';
                            $cardNumber = $card->card_number;

                            if (preg_match('/^8600/', $cardNumber)) {
                                $cardType = 'UzCard';
                                $badgeClass = 'badge-primary';
                            } elseif (preg_match('/^9860/', $cardNumber)) {
                                $cardType = 'Humo';
                                $badgeClass = 'badge-info';
                            } elseif (preg_match('/^4/', $cardNumber)) {
                                $cardType = 'Visa';
                                $badgeClass = 'badge-success';
                            } elseif (preg_match('/^5[1-5]/', $cardNumber) || preg_match('/^2[2-7]/', $cardNumber)) {
                                $cardType = 'MasterCard';
                                $badgeClass = 'badge-warning';
                            }

                            // Karta raqamini mask qilish
                            $maskedNumber = substr($cardNumber, 0, 4) . ' **** **** ' . substr($cardNumber, -4);
                            $cardName = $card->card_name ?: 'Номсиз карта';

                            $html .= '<div class="card-item" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 12px; padding: 15px; margin-bottom: 10px; max-width: 320px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);">';

                            // Karta header
                            $html .= '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">';
                            $html .= '<div style="display: flex; align-items: center;">';
                            $html .= '<i class="fa fa-credit-card" style="margin-right: 8px; font-size: 16px;"></i>';
                            $html .= '<span style="font-size: 12px; opacity: 0.9;">Карта ' . ($index + 1) . '</span>';
                            $html .= '</div>';
                            $html .= '<span class="badge ' . $badgeClass . '" style="font-size: 10px; padding: 3px 6px;">' . $cardType . '</span>';
                            $html .= '</div>';

                            // Karta raqami
                            $html .= '<div style="font-family: \'Courier New\', monospace; font-weight: bold; font-size: 16px; letter-spacing: 1px; margin-bottom: 8px;">' . Html::encode($maskedNumber) . '</div>';

                            // Karta nomi
                            $html .= '<div style="font-size: 13px; opacity: 0.8;">' . Html::encode($cardName) . '</div>';
                            $html .= '</div>';
                        }
                        $html .= '</div>';

                        return $html;
                    },
                ],
                [
                    'attribute' => 'status',
                    'format' => 'raw',
                    'value' => $model->getStatusName(),
                ],
                'created_at:datetime',
                'updated_at:datetime',
            ],
        ]) ?>

        <?php if (!empty($model->getItemsDataProvider())):?><h3 class="mt-3"><?= Yii::t('policy','Products')?></h3>
            <div class="table-responsive">
                <?= GridView::widget([
                    'dataProvider' => $model->getItemsDataProvider(),
                    'columns' => [
                        ['class' => 'yii\grid\SerialColumn'],

                        [
                            'attribute' => 'product_id',
                            'label' => Yii::t('policy', 'Name'),
                            'format' => 'raw',
                            'value' => function (UserProduct $data) {
                                $full_str = $data->product->subtitle;
                                return $full_str;
                            },
                        ],
                        [
                            'attribute' => 'company_id',
                            'label' => Yii::t('policy', 'Company'),
                            'format' => 'raw',
                            'value' => function (UserProduct $data) {
                                $full_str = $data->company->name;
                                return $full_str;
                            },
                        ],
                        [
                            'attribute' => 'agent_percent',
                            'format' => 'raw',
                        ],
                    ],
                ]); ?>

            </div>
        <?php endif;?>
    </div>
</div>
<div class="box box-info">
    <div class="box-body">
        <?= $this->render('policy/index',[
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]) ?>
    </div>
</div>
<?php
// CSS stil qo'shish - view.php faylining oxiriga qo'shing
$this->registerCss("
    .badge-primary { background-color: #007bff !important; color: white !important; }
    .badge-info { background-color: #17a2b8 !important; color: white !important; }
    .badge-success { background-color: #28a745 !important; color: white !important; }
    .badge-warning { background-color: #ffc107 !important; color: black !important; }
    .badge-secondary { background-color: #6c757d !important; color: white !important; }
    
    .card-item {
        transition: transform 0.2s ease;
    }
    
    .card-item:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(0,0,0,0.15) !important;
    }
    
    .cards-container {
        max-height: 400px;
        overflow-y: auto;
    }
");
?>