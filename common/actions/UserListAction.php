<?php

namespace common\actions;

use yii\base\Action;
use yii\db\Query;
use common\models\User;
use Yii;
class UserListAction extends Action
{
    public function run($q = null, $id = null): array
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];

        $fullName = "CONCAT_WS(' ', COALESCE(last_name, ''), COALESCE(first_name, ''), COALESCE(middle_name, ''))";
        if (!is_null($q)) {
            $query = (new Query())
                ->select(['id', "text" => new \yii\db\Expression($fullName)])
                ->from('user')
                ->andWhere(['not between', 'id', 1, 4]);

            // 1. To'liq ism qidiruvi (eng yuqori priority)

            $searchWords = preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY);

            if (!empty($searchWords)) {
                $conditions = ['OR'];

                // 1. To'liq ism qidiruvi (eng yuqori priority)
                $conditions[] = ['ILIKE', new \yii\db\Expression($fullName), '%' . $q . '%', false];

                // 2. Har bir word uchun qidirish
                foreach ($searchWords as $word) {
                    $word = trim($word);
                    if (strlen($word) >= 2) { // 2 harfdan kam bo'lsa ignore
                        $conditions[] = ['ILIKE', 'first_name', '%' . $word . '%', false];
                        $conditions[] = ['ILIKE', 'last_name', '%' . $word . '%', false];
                        $conditions[] = ['ILIKE', 'username', '%' . $word . '%', false];
                    }
                }

                $query->andWhere($conditions);
            }
            $data = $query
                ->limit(10)
                ->orderBy([
                    'first_name' => SORT_ASC,
                    'last_name' => SORT_ASC
                ])
                ->all();

            $out['results'] = array_values($data);
        } elseif ($id > 0) {
            $out['results'] = ['id' => $id, 'text' => User::find($id)->username];
        } else {
            $data = (new Query())
                ->select(['id', "text" => new \yii\db\Expression($fullName)])
                ->from('user')
                ->where(['not between', 'id', 1, 4])
                ->orderBy(['id' => SORT_DESC])
                ->limit(10)
                ->all();
            $out['results'] = array_values($data);
        }

        return $out;
    }
}