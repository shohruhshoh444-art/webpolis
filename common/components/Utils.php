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

  public static function safe_get($array, $key, $default = null)
  {
    return isset($array[$key]) ? $array[$key] : $default;
  }

}