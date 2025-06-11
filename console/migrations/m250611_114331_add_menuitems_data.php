<?php

use backend\models\menu\MenuItems;
use backend\models\post\PostCategories;
use yii\db\Migration;

//class m250611_114331_add_menuitems_data extends Migration
//{
//    /**
//     * {@inheritdoc}
//     */
//    public function safeUp()
//    {
//        $this->batchInsert(MenuItems::tableName(),
//            ['menu_id', 'parent_id', 'label', 'url', 'class', 'icon', 'description', 'weight', 'status', 'created_at', 'updated_at'],
//            [
//                [1, NULL, 'Video materiallar qo\'shish', '/post/view?id=33', 'fa fa-video', '', '', -2, MenuItems::STATUS_ACTIVE, time(), time()],
//                [1, NULL, 'Agentlar uchun videomateriallar', '/post/view?id=34', 'fa fa-file-video', '', '', -1, MenuItems::STATUS_ACTIVE, time(), time()],
//            ]
//        );
//
//        $this->batchInsert(PostCategories::tableName(),
//            ['slug', 'key', 'name', 'url', 'meta_title', 'image', 'status', 'created_at', 'updated_at'],
//            [
//                ['elon', 'elon', 'Elonlar joylash', '', '', '', 1, time(), time()], //ID 32
//                ['add_video', 'add_video', 'Video materiallar qo\'shish', '', '', '', 1, time(), time()], //ID 33
//                ['video_for_agent', 'video_for_agent', 'Agentlar uchun videomateriallar', '', '', '', 1, time(), time()], //ID 34
//            ]
//        );
//
//    }
//
//    /**
//     * {@inheritdoc}
//     */
//    public function safeDown()
//    {
//        $this->delete(MenuItems::tableName(), ['url' => '/post/view?id=33']);
//        $this->delete(MenuItems::tableName(), ['url' => '/post/view?id=34']);
//    }
//
//}
