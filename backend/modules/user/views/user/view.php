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

            if (Helper::checkRoute('update-products'))
                echo Html::a(Yii::t('policy', 'Update Products'), ['update-products', 'id' => $model->id], ['class' => 'btn btn-primary']);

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
                        $full_str = '+' . $model->phone;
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
                    'label' => Yii::t('backend','Files'),
                    'format' => 'raw',
                    'value' => function ($model) {
                        $files = $model->userFiles;

                        if (empty($files)) {
                            return '(no files)';
                        }

                        $html = '';
                        foreach ($files as $file) {
                            $url = Yii::getAlias('/' . ltrim($file->file_path, '/'));

                            $html .= Html::a(Html::encode($file->file_name), $url, [
                                'target' => '_blank',
                            ]) . '<br>';
                        }

                        return $html;
                    },
                ],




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
                // YANDEX MAP QATORI
                [
                    'label' => Yii::t('model', 'Map'),
                    'format' => 'raw',
                    'value' => function ($model) {
                        if (empty($model->latitude) || empty($model->longitude)) {
                            return '<span class="text-muted"><i class="fa fa-info-circle"></i> Joylashuv ma\'lumoti mavjud emas</span>';
                        }

                        $mapId = 'user-map-' . $model->id;
                        $lat = floatval($model->latitude);
                        $lng = floatval($model->longitude);

                        // Foydalanuvchi ismini olish
                        $userName = trim($model->first_name . ' ' . $model->last_name);
                        if (empty($userName)) {
                            $userName = $model->username ? clear_phone_full($model->username) : 'Foydalanuvchi';
                        }

                        $html = '<div class="map-container">';
                        $html .= '<div class="map-info" style="margin-bottom: 10px; padding: 8px; background: #f8f9fa; border-radius: 5px; font-size: 12px;">';
                        $html .= '<div style="margin-bottom: 5px;"><i class="fa fa-user text-primary"></i> <strong>' . Html::encode($userName) . '</strong></div>';
                        $html .= '<span><i class="fa fa-map-marker text-danger"></i> <strong>Koordinatalar: ' . $lat . ', ' . $lng . '</strong></span>';
                        $html .= '</div>';
                        $html .= '<div id="' . $mapId . '" style="width: 100%; height: 300px; border-radius: 8px; border: 1px solid #ddd;"></div>';
                        $html .= '</div>';

                        // JavaScript kodi (Geocoding-siz)
                        $html .= '<script>
                        document.addEventListener("DOMContentLoaded", function() {
                            if (typeof ymaps === "undefined") {
                                console.error("Yandex Maps API yuklanmagan");
                                document.getElementById("' . $mapId . '").innerHTML = 
                                    \'<div style="text-align:center;padding:50px;color:#666;">Xarita yuklanmadi</div>\';
                                return;
                            }
                            
                            ymaps.ready(function() {
                                try {
                                    var map = new ymaps.Map("' . $mapId . '", {
                                        center: [' . $lat . ', ' . $lng . '],
                                        zoom: 15,
                                        controls: ["zoomControl", "fullscreenControl", "searchControl"]
                                    });

                                    var placemark = new ymaps.Placemark([' . $lat . ', ' . $lng . '], {
                                        balloonContentHeader: "<strong>👤 ' . Html::encode($userName) . '</strong>",
                                        balloonContentBody: "<b>Koordinatalar:</b><br>Lat: ' . $lat . '<br>Lng: ' . $lng . '",
                                        balloonContentFooter: "<small>Karta ustida bosing</small>"
                                    }, {
                                        preset: "islands#redDotIcon",
                                        iconColor: "#e74c3c"
                                    });

                                    map.geoObjects.add(placemark);
                                    
                                    // Marker-ni ochiq holda ko\'rsatish
                                    placemark.balloon.open();

                                    // Width muammosini hal qilish
                                    setTimeout(function() {
                                        var mapContainer = document.querySelector("#' . $mapId . ' [class*=\'ymaps-2-1\'][class*=\'-map\']");
                                        if (mapContainer) {
                                            mapContainer.style.width = "100%";
                                            var children = mapContainer.children;
                                            for (var i = 0; i < children.length; i++) {
                                                children[i].style.width = "100%";
                                            }
                                            map.container.fitToViewport();
                                        }
                                    }, 1000);
                                    
                                    // Map click event
                                    map.events.add("click", function (e) {
                                        var coords = e.get("coords");
                                        console.log("Bosilgan joy:", [coords[0].toFixed(6), coords[1].toFixed(6)]);
                                    });
                                    
                                } catch (error) {
                                    console.error("Xarita yaratishda xato:", error);
                                    document.getElementById("' . $mapId . '").innerHTML = 
                                        \'<div style="text-align:center;padding:50px;color:#e74c3c;border:1px dashed #ddd;">❌ Xarita yuklanmadi<br><small>API kalit sozlamalarini tekshiring</small></div>\';
                                }
                            });
                        });
                        </script>';

                        return $html;
                    },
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
                [
                    'attribute' => 'can_use_api',
                    'format' => 'boolean',
                ],
                [
                    'label' => 'Coin Balance',
                    'format' => 'raw',
                    'visible' => User::checkIsAgent(),
                    'value' => function ($model) {
                        $coinBalance = \backend\modules\user\models\AgentCoinTransaction::getUserCurrentCoins($model->id);
                        return '<div style="padding: 10px; background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%); border-radius: 8px; text-align: center;">'
                            . '<i class="fa fa-coins" style="font-size: 24px; color: white; margin-bottom: 5px;"></i><br>'
                            . '<strong style="font-size: 24px; color: white;">' . number_format($coinBalance, 0, '', ' ') . '</strong><br>'
                            . '<span style="color: rgba(255,255,255,0.9); font-size: 12px;">Total Coins</span>'
                            . '</div>';
                    },
                ],
                'created_at:datetime',
                'updated_at:datetime',
            ],
        ]) ?>

        <?php if (!empty($model->getItemsDataProvider())): ?><h3
                class="mt-3"><?= Yii::t('policy', 'Products') ?></h3>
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
                                if (!$data->company) {
                                    return null;
                                }
                                $full_str = $data->company->name;
                                return $full_str;
                            },
                        ],
                        [
                            'attribute' => 'agent_percent',
                            'format' => 'raw',
                        ],
                        [
                            'attribute' => 'region_id',
                            'format' => 'raw'
                        ]
                    ],
                ]); ?>

            </div>
        <?php endif; ?>
    </div>
</div>
<div class="box box-info">
    <div class="box-body">
        <?= $this->render('policy/index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]) ?>
    </div>
</div>
<?php

// Faqat bu bo'lishi kerak
$this->registerJsFile('https://api-maps.yandex.ru/2.1/?apikey=ffd3786b-d3bf-43b2-af7b-76c39bf19ff6&lang=uz_UZ', [
    'position' => \yii\web\View::POS_HEAD
]);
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
     /* Yandex Maps styles */
    .map-container {
        max-width: 100%;
    }
    
    .map-info {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-left: 4px solid #28a745;
        transition: all 0.3s ease;
    }
    
    .map-info:hover {
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        transform: translateY(-1px);
    }
    
    .map-info strong {
        color: #495057;
    }
    
    /* Yandex balloon styling */
    .ymaps-2-1-79-balloon__content {
        padding: 10px !important;
    }
    
    /* Yandex width fix */
    [class*='ymaps-2-1'][class*='-map'],
    [class*='ymaps-2-1'][class*='-map'] > * {
        width: 100% !important;
        max-width: 100% !important;
    }
    /* Responsive map */
    @media (max-width: 768px) {
        .map-container div[id*='user-map'] {
            height: 250px !important;
        }
        
        .map-info {
            font-size: 12px !important;
            padding: 8px !important;
        }
    }
");
?>
