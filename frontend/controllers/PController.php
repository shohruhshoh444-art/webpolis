<?php

namespace frontend\controllers;

use backend\models\page\SourceCounter;
use backend\modules\handbook\models\InsAgent;
use common\models\User;
use Yii;
use yii\web\Controller;

class PController extends Controller
{

    /**
     * @param $id
     * @param $module
     * @param $config
     */
    public function __construct($id, $module, $config = [])
    {
        if (is_mobile_app()) {
            $this->layout = '@frontend/themes/v1/layouts/webview';
        }
        parent::__construct($id, $module, $config);
    }

    /**
     * Displays about page.
     * @return mixed
     */
    public function actionIndex($p='')
    {
        $lang = Yii::$app->request->get('l') ? Yii::$app->request->get('l') : null;
        $full_url = User::counterSource($p, $lang);
        return $this->redirect($full_url, 301);
    }

}
