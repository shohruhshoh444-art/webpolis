<?php
namespace common\components;

use yii\base\Component;

class Utils extends Component {
  public static function printAsError($text, $die = true)
  {
    echo '<pre>';
    var_dump($text);
    echo '</pre>';
    if ($die) die;
  }
}