<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $agent common\models\User */
/* @var $companies backend\modules\policy\models\Company[] */
/* @var $user_companies_map array */

$this->title = Yii::t('backend', 'Manage Companies for Agent: {username} ', ['username' => $agent->username]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Agents'), 'url' => ['my-agents']];
$this->params['breadcrumbs'][] = ['label' => $agent->username, 'url' => ['view-agent', 'id' => $agent->id]];
$this->params['breadcrumbs'][] = Yii::t('backend', 'Manage Companies');
?>
<div class="agent-companies-form">

    <?php $form = ActiveForm::begin(); ?>

    <table class="table">
        <thead>
            <tr>
                <th><?= Yii::t('backend', 'Company') ?></th>
                <th><?= Yii::t('backend', 'Status') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($companies as $company) : ?>
                <tr>
                    <td><?= Html::encode($company->name) ?></td>
                    <td>
                        <label class="switch">
                            <?= Html::checkbox(
                                'company_status[]',
                                !isset($user_companies_map[$company->id]), // checked if no row in blacklist
                                ['value' => $company->id]
                            ) ?>
                            <span class="slider"></span>
                        </label>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('backend', 'Save'), ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>

<style>
    /* The switch - the box around the slider 
    * Switch from uiverse: https://uiverse.io/namecho/quiet-panther-93
    * */
    .switch {
        --button-width: 3.5em;
        --button-height: 2em;
        --toggle-diameter: 1.5em;
        --button-toggle-offset: calc((var(--button-height) - var(--toggle-diameter)) / 2);
        --toggle-shadow-offset: 10px;
        --toggle-wider: 2.5em;
        --color-grey: #cccccc;
        --color-green: var(--bs-danger);
    }

    .slider {
        display: inline-block;
        width: var(--button-width);
        height: var(--button-height);
        background-color: var(--color-grey);
        border-radius: calc(var(--button-height) / 2);
        position: relative;
        transition: 0.3s all ease-in-out;
    }

    .slider::after {
        content: "";
        display: inline-block;
        width: var(--toggle-diameter);
        height: var(--toggle-diameter);
        background-color: #fff;
        border-radius: calc(var(--toggle-diameter) / 2);
        position: absolute;
        top: var(--button-toggle-offset);
        transform: translateX(var(--button-toggle-offset));
        box-shadow: var(--toggle-shadow-offset) 0 calc(var(--toggle-shadow-offset) * 4) rgba(0, 0, 0, 0.1);
        transition: 0.3s all ease-in-out;
    }

    .switch input[type="checkbox"]:checked+.slider {
        background-color: var(--color-green);
    }

    .switch input[type="checkbox"]:checked+.slider::after {
        transform: translateX(calc(var(--button-width) - var(--toggle-diameter) - var(--button-toggle-offset)));
        box-shadow: calc(var(--toggle-shadow-offset) * -1) 0 calc(var(--toggle-shadow-offset) * 4) rgba(0, 0, 0, 0.1);
    }

    .switch input[type="checkbox"] {
        display: none;
    }

    .switch input[type="checkbox"]:active+.slider::after {
        width: var(--toggle-wider);
    }

    .switch input[type="checkbox"]:checked:active+.slider::after {
        transform: translateX(calc(var(--button-width) - var(--toggle-wider) - var(--button-toggle-offset)));
    }
</style>
