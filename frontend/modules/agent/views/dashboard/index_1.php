<?php

use backend\modules\policy\models\PolicyOrder;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\search\AgentEarningsSearch;
use kartik\daterange\DateRangePicker;
use kartik\export\ExportMenu;
use kartik\form\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\helpers\Json;
use yii\web\View;

/**
 * @var $this yii\web\View
 * @var $role_name string
 */

$this->title = Yii::t('frontend', "Xush kelibsiz <b>{username}</b>",[
    'username' => Yii::$app->user->identity['first_name']. ' '. Yii::$app->user->identity['last_name'],
]);
$this->params['breadcrumbs'][] = $this->title;


/* @var $this yii\web\View */
/* @var $chartData array */
/* @var $range string */

$user = Yii::$app->user->identity;
?>

<!-- Page Header -->
<div class="mt-md-4 mt-2">
    <div class="report-header d-flex justify-content-between">
        <div>
            <h1><?= Html::encode($this->title) ?></h1>
        </div>
    </div>
</div>

<?php

?>
