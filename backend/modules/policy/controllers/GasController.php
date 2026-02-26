<?php

namespace backend\modules\policy\controllers;

use Yii;

/**
 * GasController implements actions for Gas product type using PolicyOsgo model.
 */
class GasController extends PolicyOsgoController
{
    /**
     * Lists all Policy Gas models.
     * @return mixed
     */
    public function actionIndex($product_type = 'gas')
    {
        return parent::actionIndex($product_type);
    }
}
