<?php

namespace common\components;

use backend\modules\telegram\models\BotUser;
use console\jobs\SendTelegramAnnouncementJob;
use yii\base\Component;

class Utils extends Component
{
  public static function printAsError($text, $die = true)
  {
    echo '<pre>';
    var_dump($text);
    echo '</pre>';
    if ($die)
      die;
  }

  public static function safe_set(&$target, $key, $source, $source_key = null): void
  {
    $source_key = $source_key ?? $key;

    $value = null;
    if (is_array($source) && !empty($source[$source_key])) {
      $value = $source[$source_key];
    } elseif (is_object($source) && !empty($source->$source_key)) {
      $value = $source->$source_key;
    }

    if ($value !== null) {
      if (is_array($target)) {
        $target[$key] = $value;
      } elseif (is_object($target)) {
        $target->$key = $value;
      } else {
        throw new \InvalidArgumentException('Target must be array or object');
      }
    }
  }

  public static function safe_get($source, $key, $default = null)
  {
    if (is_array($source) && array_key_exists($key, $source)) {
      return $source[$key];
    }

    if (is_object($source) && property_exists($source, $key)) {
      return $source->$key;
    }

    return $default;
  }

  public  static function createTelegramAnnouncementJob($postId, $chunkSize = 50)
  {
    $botUsers = BotUser::find()
      ->select('t_id')
      ->where(['status' => BotUser::STATUS_ACTIVE])
      ->andWhere(['not', ['t_id' => null]])
      ->column();

    if (!$botUsers) {
      return false;
    }

    $chunks = array_chunk($botUsers, $chunkSize);

    foreach ($chunks as $chunk) {
      \Yii::$app->queue->push(new SendTelegramAnnouncementJob([
        'postId'  => $postId,
        'chatIds' => $chunk,
      ]));
    }

    return true;
  }
}

