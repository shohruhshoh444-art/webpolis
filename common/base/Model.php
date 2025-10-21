<?php

namespace common\base;

use Yii;
use yii\helpers\ArrayHelper;

class Model extends \yii\base\Model
{
    /**
     * Creates and populates a set of models.
     *
     * @param string $modelClass
     * @param array $multipleModels
     * @return array
     */
    public static function createMultiple($modelClass, $multipleModels = [],$scenario = null)
    {
        $model    = new $modelClass;
        $formName = $model->formName();
        $post     = Yii::$app->request->post($formName);
        $models   = [];

        if (!empty($multipleModels)) {

            // Faqat 'id' mavjud bo‘lgan modellarnigina olish
            $filteredModels = array_filter($multipleModels, function ($model) {
                return isset($model['id']);
            });

            $keys = array_keys(ArrayHelper::map($filteredModels, 'id', 'id'));

            // array_combine ni faqat elementlar soni teng bo‘lsa ishlatish
            if (count($keys) === count($filteredModels)) {
                $multipleModels = array_combine($keys, $filteredModels);
            } else {
                // Agar teng bo‘lmasa, oddiy indekslangan massiv holida qoldiramiz
                $multipleModels = $filteredModels;
            }
        }

        if ($post && is_array($post)) {
            foreach ($post as $i => $item) {
                if (isset($item['id']) && !empty($item['id']) && isset($multipleModels[$item['id']])) {
                    $models[] = $multipleModels[$item['id']];
                } else {
                    $models[] = is_null($scenario) ? new $modelClass : new $modelClass(['scenario' => $scenario]);
                }
            }
        }

        unset($model, $formName, $post);

        return $models;
    }
}