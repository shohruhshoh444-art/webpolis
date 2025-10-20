<?php

namespace console\jobs;

use backend\models\post\Posts;
use common\models\User;
use yii\base\BaseObject;
use yii\queue\JobInterface;

/**
 * Pushes one Telegram announcement for ONE post to ONE chunk of chat-ids.
 * The caller (console command / controller) is responsible for chunking.
 */
class SendTelegramAnnouncementJob extends BaseObject implements JobInterface
{
    /** @var int */
    public $postId;

    /** @var array 50 chat_ids (or whatever chunk size you like) */
    public $chatIds;

    public function execute($queue)
    {
        $post = Posts::findOne($this->postId);
        if (!$post) {
            \Yii::warning("Post {$this->postId} not found – job terminated.", 'queue-telegram');
            return;
        }

        $botToken = \Yii::$app->params['tg.botTokenRobot']
            ?? '7757461180:AAGaHYi9B5zI6pv3CxiV_X5h4dAL6wtg14c';

        $text = "<b>{$post->title}</b>\n\n{$post->body}";

        foreach ($this->chatIds as $chatId) {
            if (YII_ENV_PROD) {
                \Yii::info("DRY-RUN Telegram to {$chatId}", 'queue-telegram');
            } else {
                sendTelegramData(
                    'sendMessage',
                    [
                        'chat_id'                  => 5555876379,
                        'text'                     => $text,
                        'parse_mode'               => 'HTML',
                        'disable_web_page_preview' => true,
                    ],
                    $botToken,
                    'bot_admin_message'
                );
            }
        }
        \Yii::info('Telegram chunk done. Post ' . $this->postId . ' → ' . count($this->chatIds) . ' users.', 'queue-telegram');
    }
}
