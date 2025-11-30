<?php

use backend\models\post\PostCategories;
use yii\db\Migration;

class m251130_160328_update_post_categories_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {

        if ($this->db->driverName == 'pgsql') {
            $sqlSequence = "SELECT setval('public.post_categories_id_seq', 40, false);";
            $commandSequence = Yii::$app->db->createCommand($sqlSequence);
            $commandSequence->execute();
        }

        // post categories seed
        $row_data = [
            ['update_user', 'update_user', 'Agentlarni perekit qilish', '', 'Agentlarni perekit qilish', 1, time(), time()],
        ];

        $this->batchInsert('post_categories',
            ['slug', 'key', 'name', 'description', 'meta_title', 'status', 'created_at', 'updated_at'],
            $row_data
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Qo'shilgan menu itemlarni o'chirish
        $this->delete(PostCategories::tableName(), [
            'key' => ['update_user', ],
        ]);
    }

}
