<?php
namespace common\components;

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

  public static function safe_set(&$target, $key, $source, $source_key = null)
  {
    $source_key = $source_key ?? $key;

    if (!empty($source[$source_key])) {
      $target[$key] = $source[$source_key];
    }
  }

  public static function safe_get($array, $key, $default = null)
  {
    return isset($array[$key]) ? $array[$key] : $default;
  }

}