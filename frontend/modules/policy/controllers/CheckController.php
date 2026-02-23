<?php

namespace frontend\modules\policy\controllers;

use backend\modules\policy\models\CheckPolicy;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyOsgo;
use common\library\payment\models\PaymentTransaction;
use backend\modules\policy\models\HandBookIns;
use Yii;
use yii\helpers\Html;
use yii\web\Controller;

/**
 * Default controller for the `policy` module
 */
class CheckController extends Controller
{

    /**
     * @return array
     */
    public function actions()
    {
        return [
            'error' => [
                'class' => 'yii\web\ErrorAction',
            ],
            'captcha' => [
                'class' => 'yii\captcha\CaptchaAction',
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
            ],
        ];
    }

    /**
     * Renders the index view for the module
     * @return string
     */
    public function actionIndex($sery=null,$number=null)
    {
        $model = new CheckPolicy([
            'scenario' => CheckPolicy::SCENARIO_SITE,
        ]);
        if (!empty($sery) && !empty($number)) {
            $model = new CheckPolicy([
                'policy_series' => $sery,
                'policy_number' => Html::encode($number),
            ]);
            $model->policy_series = $sery;
            $model->policy_number = Html::encode($number);
        }
        $response = null;
        if (($model->load(Yii::$app->request->post()) || ( !empty($model->policy_series) && !empty($model->policy_number) )) && $model->validate()) {
            $response = $model->getPolicyInfo();
            if (isset($response['status']) && empty($response['status'])) {
                Yii::$app->session->addFlash('error',Yii::t('policy','Policy not found'));
            }
        }
        return $this->render('index',[
            'model' => $model,
            'response' => $response,
        ]);
    }

    public function actionStatus($h)
    {
        $id_model = _model_decrypt($h);
        if (!empty($id_model['id']) && !empty($id_model['formName'])) {
            Yii::$app->queue->priority(70)->push(new \console\jobs\CheckAnketaStatusJob([
                'hash' => $h,
            ]));
            $modelClassName = 'backend\modules\policy\models\\'.$id_model['formName'];
            $model = $modelClassName::findOne($id_model['id']);
            /* @var $model PolicyOsgo */
            if (!empty($model->policyOrder)) {
                return $this->render('status',[
                    'model' => $model,
                    'h' => $h,
                ]);
            }
        }
        Yii::$app->session->addFlash('error', Yii::t('policy','Order not found'));
        return $this->goBack();
    }

    public function actionTmp()
    {
        $request = file_get_contents('php://input');
        $request = json_decode($request, true);
        $params = [
            'php_input' => $request,
            'post' => Yii::$app->request->post(),
            'get' => Yii::$app->request->get(),
        ];
        _send_error('actionTmp', json_encode($params));
        return json_encode($params);
    }

    public function actionCheckPayment($h=null)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $response = [
            'status' => false,
            'message' => Yii::t('frontend','Transaction not found'),
        ];

        if (Yii::$app->request->post() || Yii::$app->request->getRawBody()) {
            $post = Yii::$app->request->post();
            if (empty($post)) {
                $post = json_decode(Yii::$app->request->getRawBody(), true);
            }
            $_h = !empty($post['h']) ? $post['h'] : '';
            $id_model = _model_decrypt($_h);
            if (!empty($id_model['id']) && !empty($id_model['formName'])) {
                $modelClassName = 'backend\modules\policy\models\\'.$id_model['formName'];
                $model = $modelClassName::findOne($id_model['id']);
                /* @var $model PolicyOsgo */
                if (!empty($model->policyOrder) && ($model->policyOrder->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID)) {
                    $response['status'] = true;
                    $response['message'] = Yii::t('frontend','Transaction success');
                } else {
                    Yii::$app->queue->priority(70)->push(new \console\jobs\CheckAnketaStatusJob([
                        'hash' => $h,
                    ]));
                }

            }

        }

        return $response;
    }


    public function actionDownloadp($h)
    {
        if (!empty($h)) {

            $id_model = _model_decrypt($h);
            if (!empty($id_model['id']) && !empty($id_model['formName'])) {
                $modelClassName = 'backend\modules\policy\models\\'.$id_model['formName'];
                $model = $modelClassName::findOne($id_model['id']);
            } else {
                $model = PolicyOsgo::findOne(['uuid_fond' => $h]);
            }

            if (!empty($model)) {
                // PolicyAccident and PolicyTravel: use download_url from their table
                if (($model->formName() == 'PolicyAccident' || $model->formName() == 'PolicyTravel') && !empty($model->download_url)) {
                    return $this->redirect($model->download_url);
                }

                // TODO disable reklama polis pdf
                if (method_exists($model, 'getDownloadPolicyFondUrlView') && !empty($model->getDownloadPolicyFondUrlView())) {
                    return $this->redirect($model->getDownloadPolicyFondUrlView());
                }

                if (method_exists($model, 'getDownloadPolicyFondUrl') && !empty($model->getDownloadPolicyFondUrl())) {
                    return $this->redirect($model->getDownloadPolicyFondUrl());
                }

                if (method_exists($model, 'getDownloadedPolicyPdf') && ($path = $model->getDownloadedPolicyPdf())) {
                    return Yii::$app->response->sendFile($path, $model->fullFileName . '.pdf');
                } else {
                    if (!empty($model->policyOrder)) {
                        \console\jobs\DownloadPolicyPdfJob::pushUnique($model->id);
                        sleep(3);
                        $model->refresh();
                        if (method_exists($model, 'getDownloadedPolicyPdf') && ($path = $model->getDownloadedPolicyPdf())) {
                            return Yii::$app->response->sendFile($path, $model->fullFileName . '.pdf');
                        } else {
                            if (method_exists($model, 'getDownloadPolicyFondUrl') && !empty($model->getDownloadPolicyFondUrl())) {
                                return $this->redirect($model->getDownloadPolicyFondUrl());
                            }
                            Yii::$app->session->addFlash('info', Yii::t('policy', "Polis PDF generatsiya bo'lish jarayonida. Iltimos yana bir bor yuklab ko'ring!"));
                            return $this->render('status', [
                                'model' => $model,
                                'h' => $h,
                            ]);
                        }
                    }
                }
            }

            throw new \yii\web\NotFoundHttpException(Yii::t('policy', 'Policy is not found!'));
        }

        throw new \yii\web\NotFoundHttpException(Yii::t('policy', 'Policy is not found!'));
    }


}
