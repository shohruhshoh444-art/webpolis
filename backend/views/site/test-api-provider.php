<?php

use yii\helpers\Html;
use yii\helpers\Url;
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>API-provider test</title>
    <style>
        label {
            display: block;
            margin: 6px 0
        }

        textarea {
            width: 100%;
            height: 200px
        }
    </style>
</head>

<body>

    <h3>API-provider test</h3>

    <form method="post" action="<?= Url::to(['']) ?>">
        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

        <label>Gov. number <input type="text" name="govnumber" required></label>
        <label>Passport series <input type="text" name="passport_series" required></label>
        <label>Passport number <input type="text" name="passport_number" required></label>
        <label>Tech-passport series <input type="text" name="tech_pass_series" required></label>
        <label>Tech-passport number <input type="text" name="tech_pass_number" required></label>

        <button type="submit">Run test</button>
    </form>

    <?php if ($errorStep): ?>
        <hr>
        <h4 style="color:red">Chain broken</h4>
        <p><?= Html::encode($errorStep) ?></p>
    <?php elseif ($result): ?>
        <hr>
        <h4>Full result (raw)</h4>
        <textarea><?= Html::encode(print_r($result, true)) ?></textarea>
    <?php endif; ?>

</body>

</html>
