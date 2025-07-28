<?php
// common/actions/AgentListAction.php - YANGI FAYL yarating

namespace common\actions;

use yii\base\Action;
use yii\db\Query;
use common\models\User;
use Yii;

class AgentListAction extends Action
{
    public function run($q = null, $id = null): array
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];

        // ✅ Faqat agent'lar ID'sini olish
        $agentIds = (new Query())
            ->select('user_id')
            ->from('auth_assignment')
            ->where(['item_name' => 'agent'])
            ->column();

        if (empty($agentIds)) {
            return ['results' => []];
        }

        $fullName = "CONCAT_WS(' ', COALESCE(last_name, ''), COALESCE(first_name, ''), COALESCE(middle_name, ''))";

        if (!is_null($q)) {
            $query = (new Query())
                ->select(['id', "text" => new \yii\db\Expression($fullName)])
                ->from('user')
                ->where(['IN', 'id', $agentIds])  // ✅ Faqat agent'lar
                ->andWhere(['status' => User::STATUS_ACTIVE]); // ✅ Faol agent'lar

            $searchWords = preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY);

            if (!empty($searchWords)) {
                $conditions = ['OR'];

                // 1. To'liq ism qidiruvi
                $conditions[] = ['ILIKE', new \yii\db\Expression($fullName), '%' . $q . '%', false];

                // 2. Har bir word uchun qidirish
                foreach ($searchWords as $word) {
                    $word = trim($word);
                    if (strlen($word) >= 2) {
                        $conditions[] = ['ILIKE', 'first_name', '%' . $word . '%', false];
                        $conditions[] = ['ILIKE', 'last_name', '%' . $word . '%', false];
                        $conditions[] = ['ILIKE', 'username', '%' . $word . '%', false];
                    }
                }

                $query->andWhere($conditions);
            }

            $data = $query
                ->limit(20)  // Agent'lar uchun ko'proq ko'rsatish mumkin
                ->orderBy([
                    'first_name' => SORT_ASC,
                    'last_name' => SORT_ASC
                ])
                ->all();

            $out['results'] = array_values($data);

        } elseif ($id > 0) {
            // Tanlangan agent ma'lumotini qaytarish
            $user = User::findOne($id);
            if ($user && in_array($id, $agentIds)) {
                $fullName = trim($user->first_name . ' ' . $user->last_name);
                $displayName = !empty($fullName) ? $fullName : $user->username;
                $out['results'] = ['id' => $id, 'text' => $displayName];
            }
        } else {
            // Default list - oxirgi agent'lar
            $data = (new Query())
                ->select(['id', "text" => new \yii\db\Expression($fullName)])
                ->from('user')
                ->where(['IN', 'id', $agentIds])
                ->andWhere(['status' => User::STATUS_ACTIVE])
                ->orderBy(['id' => SORT_DESC])
                ->limit(10)
                ->all();

            $out['results'] = array_values($data);
        }

        return $out;
    }
}
?>