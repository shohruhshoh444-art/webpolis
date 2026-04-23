<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\grid\GridView;

$this->title = 'Mening profilim';
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card shadow-sm border-0">
                <div class="d-flex align-items-center">
                    <div>
                        <h5 class="mb-0 fw-bold"><?= Html::encode($model->firstname . ' ' . $model->lastname) ?></h5>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<!-- 2. Barcha sug'urta turlari uchun Tablar -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-white">
        <ul class="nav nav-tabs card-header-tabs" id="insuranceTabs" role="tablist">
            <li class="nav-item">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#osago">OSAGO</button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#kasko">KASKO</button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle= "tab" data-bs-target="#travel">Sayohat</button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#other">Boshqa</button>
            </li>
        </ul>
    </div>
    <div class="card-body p-0">
        <div class="tab-content">

            <!-- OSAGO Jadvali -->
            <div class="tab-pane fade show active" id="osago">
                <?= $this->render('_insurance_grid', ['dataProvider' => $osagoProvider, 'type' => 'osgo']) ?>
            </div>

            <!-- KASKO Jadvali -->
            <div class="tab-pane fade" id="kasko">
                <?= $this->render('_insurance_grid', ['dataProvider' => $kaskoProvider, 'type' => 'kasko']) ?>
            </div>

            <!-- Sayohat Jadvali -->
            <div class="tab-pane fade" id="travel">
                <?= $this->render('_insurance_grid', ['dataProvider' => $travelProvider, 'type' => 'travel']) ?>
            </div>

        </div>
    </div>
</div>
</div>
<div style="position: absolute; margin-top: -470px; margin-left: 87%;">

    <?= Html::beginForm(['/site/logout'], 'post', ['class' => 'd-inline']) ?>
    <?= Html::submitButton(
        '<i class="fas fa-sign-out-alt me-2"></i> Tizimdan chiqish',
        ['class' => 'btn btn-outline-danger rounded-pill px-4']
        ) ?>
<?= Html::endForm() ?>
</div>