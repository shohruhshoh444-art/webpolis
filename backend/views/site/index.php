<?php

/* @var $this yii\web\View */
/* @var $data array */

$this->title = Yii::$app->name;
?>
<div class="site-index">

    <div class="jumbotron">
        <div class="container">
            <div class="row row-gap-4 d-none" style="display: none">
                <div class="col-xl-5 col-md-5">
                    <div class="d-flex align-items-center justify-content-center w-100 h-100">
                        <canvas id="doughnutChart"></canvas>
                    </div>
                </div>
                <div class="col-xl-7 col-md-7">
                    <div class="d-flex align-items-center justify-content-center w-100 h-100">
                        <canvas id="stackedBarChart"></canvas>
                    </div>
                </div>
                <div class="col-xl-4 d-none" style="display: none !important;">
                    <div class="d-flex align-items-center justify-content-center w-100 h-100">
                        <canvas id="lineChart"></canvas>
                    </div>
                </div>
                <input type="hidden" id="chart_pie_label" value="<?php echo Yii::t('menu_items', "Policy")?>">
                <input type="hidden" id="chart_bar_label" value="<?php echo Yii::t('frontend', "6 oylik")?>">
                <input type="hidden" id="chart_pie_label_text" value="<?php echo Yii::t('frontend', "Sotildi")?>">
                <input type="hidden" id="chart_pie_type_label" value='<?php echo json_encode($data['pie_labels'])?>'>
                <input type="hidden" id="chart_pie_type_value" value='<?php echo json_encode($data['pie_values'])?>'>
                <input type="hidden" id="chart_bar_type_label" value='<?php echo json_encode($data['bar']['labels'])?>'>
                <input type="hidden" id="chart_bar_type_value" value='<?php echo json_encode($data['bar']['items'])?>'>
            </div>
        </div>

    </div>

</div>
