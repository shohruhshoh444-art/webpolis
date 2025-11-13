<?php

namespace console\jobs;

use Yii;
use yii\base\BaseObject;
use yii\queue\JobInterface;
use yii\httpclient\Client;
use Throwable;

class SendTelegramJob extends BaseObject implements JobInterface
{
    public $route;
    public $params = [];
    public $bot_token;

    public function execute($queue)
    {
        try {
            $base_url = 'https://api.telegram.org/bot' . $this->bot_token . '/' . $this->route;

            $client = new Client(['baseUrl' => $base_url]);
            $response = $client->createRequest()
                ->setFormat(Client::FORMAT_JSON)
                ->setMethod('POST')
                ->addHeaders([
                    'Content-type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->setData($this->params)
                ->send();

            set_history($base_url, [$response->data], $this->route.'_after_send_tg',$this->params);

            if (empty($response->data['ok'])) {
                Yii::warning("Telegram message not sent: " . json_encode([
                        'params' => $this->params,
                        'response' => $response->data,
                    ]), 'queue');
            }

        } catch (Throwable $e) {
            Yii::error("SendTelegramJob error: " . $e->getMessage(), 'queue');
        }
    }
}
