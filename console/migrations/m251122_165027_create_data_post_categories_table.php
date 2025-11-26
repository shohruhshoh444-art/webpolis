<?php

use backend\models\post\PostCategories;
use yii\db\Migration;

/**
 * Handles the creation of table `{{%data_post_categories}}`.
 */
class m251122_165027_create_data_post_categories_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {

        if ($this->db->driverName == 'pgsql') {
            $sqlSequence = "SELECT setval('public.post_categories_id_seq', 38, false);";
            $commandSequence = Yii::$app->db->createCommand($sqlSequence);
            $commandSequence->execute();
        }

        // post categories seed
        $row_data = [
            ['data_vehicle', 'data_vehicle', 'Transport shablon yuklash', '', 'Transport shablon yuklash', 1, time(), time()],
            ['data_person', 'data_person', 'Passport ma\'lumotlar shablonini yuklash', '', 'Passport ma\'lumotlar shablonini yuklash', 1, time(), time()],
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
            'key' => ['data_vehicle', 'data_person'],
        ]);
    }
}
