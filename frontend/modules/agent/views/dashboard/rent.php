<?php

use backend\models\rent\Rent;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var Rent[] $rents */

$this->title = Yii::t('frontend', 'Mening ijaralarim');
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="container py-5">
    <div class="row">
        <div class="col-12">
            <?php if (!empty($rents)): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped align-middle shadow-sm rounded">
                        <thead style="background-color: rgba(182, 55, 52, 1); color: white; text-align: center;">
                        <tr>
                            <th><?= Yii::t('frontend', 'Mahsulot nomi') ?></th>
                            <th><?= Yii::t('frontend', 'Mahsulot narxi') ?></th>
                            <th><?= Yii::t('frontend', 'Berilgan sana') ?></th>
                            <th><?= Yii::t('frontend', 'Muddati') ?></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($rents as $rent): ?>
                            <tr>
                                <td><?= Html::encode($rent->item_name) ?></td>
                                <td><span class="badge bg-success"><?= Html::encode($rent->item_price) ?><?= Yii::t('frontend', 'so\'m') ?></span></td>
                                <td><?= Yii::$app->formatter->asDate($rent->given_date, 'php:d-m-Y') ?></td>
                                <td><?= Yii::$app->formatter->asDate($rent->due_date, 'php:d-m-Y') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info text-center mt-4">
                    <?= Yii::t('frontend', 'Sizda ijaraga olingan narsa yo‘q.') ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
