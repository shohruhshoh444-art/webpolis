<?php

namespace console\jobs;

use backend\modules\policy\models\CheckPolicy;
use Yii;
use yii\base\BaseObject;
use yii\queue\JobInterface;

class CheckAnketaStatusJob extends BaseObject implements JobInterface
{
    public $hash;

    public function execute($queue)
    {
        $response = CheckPolicy::_checkPayment($this->hash);

        if (!empty($response['status'])) {
            Yii::info("Policy ID {$this->hash} updated successfully", 'queue');
        }
    }
}
