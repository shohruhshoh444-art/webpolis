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

        Yii::warning("QUEUE run for {$this->hash}", 'queue');
        if (!empty($response['status'])) {
            Yii::warning("Policy ID {$this->hash} updated successfully", 'queue');
        }
    }
}
