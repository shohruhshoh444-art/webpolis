<?php

use yii\helpers\Html;
use yii\widgets\DetailView;
use common\models\User;
use backend\modules\user\models\UserProduct;
use backend\models\insurance\InsuranceProduct;
use backend\modules\policy\models\Company;

/* @var $this yii\web\View */
/* @var $model common\models\User */
/* @var $userCards backend\modules\user\models\UserCard[] */

$this->title = $model->first_name . ' ' . $model->last_name . ' - Agent';
$this->params['breadcrumbs'][] = ['label' => 'Mening Agentlarim', 'url' => ['my-agents']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);

// Agent product ma'lumotlarini olish
$userProducts = UserProduct::find()->where(['user_id' => $model->id])->all();
$products = InsuranceProduct::find()->where(['status' => InsuranceProduct::STATUS_ACTIVE])->all();
$companies = Company::find()->where(['status' => Company::STATUS_ACTIVE])->all();

// ⭐ User role tekshirish
$isAdmin = Yii::$app->user->can('accessAdmin');
$isCurator = Yii::$app->user->can('accessCurator') && !$isAdmin;
?>

<div class="agent-view box box-info">
    <div class="box-body">
        <p class="btn-group">
            <?php if ($isCurator): // ⭐ FAQAT kurator yangilay oladi 
            ?>
                <?= Html::a('<i class="fa fa-edit"></i> Yangilash', ['update-agent', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
            <?php endif; ?>
            <?= Html::a('<i class="fa fa-building"></i> ' . Yii::t('backend', 'Manage Companies'), ['agent-companies', 'agent_id' => $model->id], ['class' => 'btn btn-info']) ?>
            <!-- ⭐ DELETE TUGMASI BUTUNLAY O'CHIRILDI! -->
            <?= Html::a('<i class="fa fa-arrow-left"></i> Orqaga', ['my-agents'], ['class' => 'btn btn-default']) ?>
        </p>
        <!-- ⭐ ROLE-BASED WARNING MESSAGES -->
        <?php if ($isAdmin): ?>
            <div class="alert alert-info">
                <strong><i class="fa fa-info-circle"></i> Administrator rejimi</strong><br>
                Siz ushbu agentni faqat ko'ra olasiz. Yangilash va o'chirish faqat kurator tomonidan amalga oshiriladi.
            </div>
        <?php elseif ($isCurator): ?>
            <div class="alert alert-warning">
                <strong><i class="fa fa-exclamation-triangle"></i> Eslatma</strong><br>
                Agentlarni o'chirish xavfsizlik sabablariga ko'ra taqiqlangan. Faqat ma'lumotlarni yangilash mumkin.
            </div>
        <?php endif; ?>
        <div class="alert alert-success">
            <strong><i class="fa fa-user"></i> Agent ma'lumotlari</strong>
            <?php if ($model->user_id): ?>
                <?php $curator = User::findOne($model->user_id); ?>
                <?php if ($curator): ?>
                    <br><small class="text-muted">
                        Kurator: <?= Html::encode($curator->first_name . ' ' . $curator->last_name) ?>
                        <?php if ($isAdmin): ?>
                            <?= Html::a('<i class="fa fa-external-link"></i>', ['/user/curator/view', 'id' => $curator->id], [
                                'title' => 'Kuratorni ko\'rish',
                                'target' => '_blank'
                            ]) ?>
                        <?php endif; ?>
                    </small>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?= DetailView::widget([
            'model' => $model,
            'attributes' => [
                [
                    'attribute' => 'phone',
                    'format' => 'raw',
                    'value' => function (User $model) {
                        if (!empty($model->phone)) {
                            $full_str = '+' . $model->phone;
                            return mask_to_phone_format($full_str);
                        }
                        return '<span class="text-muted">Telefon raqami kiritilmagan</span>';
                    },
                ],
                'first_name',
                'last_name',
                'middle_name',
                'birth_date',
                'address',
                'pass_series',
                'pass_number',
                'username',
                [
                    'attribute' => 'status',
                    'format' => 'raw',
                    'value' => $model->getStatusName(),
                ],
                'created_at:datetime',
                'updated_at:datetime',
            ],
        ]) ?>

        <!-- ⭐ MAHSULOT FOIZLARI QOSHILDI -->
        <?php if (!empty($products) && !empty($companies)): ?>
            <div class="row mt-4">
                <div class="col-12">
                    <h4><i class="fa fa-percent"></i> Махсулот фоизлари</h4>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead class="bg-primary text-white">
                                <tr>
                                    <th>Махсулот</th>
                                    <?php foreach ($companies as $company): ?>
                                        <th class="text-center"><?= Html::encode($company->name) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): ?>
                                    <tr>
                                        <td>
                                            <strong><?= Html::encode($product->title . ' - ' . $product->subtitle) ?></strong>
                                        </td>
                                        <?php foreach ($companies as $company): ?>
                                            <?php
                                            $userProduct = null;
                                            foreach ($userProducts as $up) {
                                                if ($up->product_id == $product->id && $up->company_id == $company->id) {
                                                    $userProduct = $up;
                                                    break;
                                                }
                                            }
                                            $percent = $userProduct ? $userProduct->agent_percent : '0';
                                            ?>
                                            <td class="text-center">
                                                <?php if ($percent > 0): ?>
                                                    <span class="badge badge-success">
                                                        <?= $percent ?>% <!-- ⭐ YAHLIT FOIZ -->
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary text-muted">
                                                        –
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Kartalar -->
        <?php if (!empty($userCards)): ?>
            <div class="row mt-4">
                <div class="col-12">
                    <h4><i class="fa fa-credit-card"></i> Kartalar</h4>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Karta raqami</th>
                                    <th>Karta nomi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($userCards as $card): ?>
                                    <tr>
                                        <td><?= Html::encode($card->getMaskedNumber()) ?></td>
                                        <td><?= Html::encode($card->card_name ?: 'Nomsiz karta') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-warning mt-4">
                <i class="fa fa-info-circle"></i> Hech qanday karta ma'lumoti topilmadi.
            </div>
        <?php endif; ?>

    </div>
</div>

<style>
    .badge-success {
        background-color: #28a745 !important;
    }

    .badge-secondary {
        background-color: #6c757d !important;
    }

    .table th.bg-primary {
        background-color: #007bff !important;
    }
</style>
