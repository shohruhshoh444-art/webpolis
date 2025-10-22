<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%insurance_product}}`.
 * Has foreign keys to the tables:
 *
 * - `{{%insurance_product}}`
 */
class m240527_025658_create_insurance_product_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {

        $tableOptions = ($this->db->driverName === 'mysql') ? 'CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE=InnoDB' : null;

        $this->createTable('{{%insurance_product}}', [
            'id' => $this->primaryKey(),
            'title' => $this->string(),
            'subtitle' => $this->string(),
            'slug' => $this->string(),
            'summary' => $this->text(),
            'description' => $this->text(),
            'parent_id' => $this->bigInteger()->null(),
            'image' => $this->string(),
            'icon' => $this->string(),
            'calc_link' => $this->string(),
            'for_agent' => $this->smallInteger()->null()->defaultValue(0),
            'is_main' => $this->smallInteger()->null(),
            'is_online' => $this->smallInteger()->null(),
            'is_online_tg' => $this->smallInteger()->null(),
            'meta_title' => $this->string(),
            'meta_keywords' => $this->string(),
            'meta_description' => $this->text(),
            'views' => $this->integer()->defaultValue(0),
            'weight' => $this->integer()->defaultValue(0),
            'status' => $this->integer()->defaultValue(1),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        // creates index for column `parent_id`
        $this->createIndex(
            '{{%idx-insurance_product-parent_id}}',
            '{{%insurance_product}}',
            'parent_id'
        );

        // add foreign key for table `{{%insurance_product}}`
        $this->addForeignKey(
            '{{%fk-insurance_product-parent_id}}',
            '{{%insurance_product}}',
            'parent_id',
            '{{%insurance_product}}',
            'id',
            'SET NULL'
        );


        $row_data = [
            ['ОСГО ВТС (OSAGO)', 'osgo_vts', 1, 'OSAGO (VIP - г.Ташкент и Ташкентская область)', '', 'bx bxs-car-crash fs-1', null, 'ОСГО ВТС', '/policy/osgo/form',  -200, 1, time(), time()],

            ['Страхование  выезжающих за рубеж (ВЗР)', 'travel', 0, 'TRAVEL', '', 'bx bxs-plane-take-off fs-1', null, null, '/policy/travel/calculate',  -100, 0, time(), time()],

            ['Страхование спортсменов', 'accident_insurance', 0, 'SPORT', '', 'bx bx-run fs-1', null, null, '/policy/sport/calculate',  -50, 0, time(), time()],

            ['Страхование от несчастных случаев', 'accident_insurance', 0, 'Несчастных случаев', '', 'bx bx-handicap fs-1', null, null, '/policy/accident/calculate',  0, 0, time(), time()],

            ['ОСГОР (Страхование гражданской ответственности работодателя)', 'osgor', 0, 'ОСГОР', '', 'bx bx-briefcase-alt-2 fs-1', null, null, '/policy/osgor/calculate',  50, 0, time(), time()],

            ['ОСГОП (Обязательное страхование гражданской ответственности перевозчика)', 'osgop', 0, 'ОСГОП', '', 'bx bx-bus fs-1', null, null, '/policy/osgop/calculate',  100, 0, time(), time()],

            ['КАСКО (Добровольное страхование наземных транспортных средств)', 'kasko', 0, 'КАСКО', '', 'bx bxs-car-crash fs-1', null, null, '#',  200, 0, time(), time()],

        ];

        $this->batchInsert(
            'insurance_product',
            ['title', 'slug', 'is_online', 'subtitle', 'summary',  'icon', 'image', 'meta_title', 'calc_link', 'weight', 'status', 'created_at', 'updated_at'],
            $row_data
        );

        $row_data = [
            ['OSAGO (VIP - Другие регионы)', 'OSAGO (VIP - Другие регионы)', 'osgo_other', 0, null, '', 'bx bxs-car-crash fs-1', null, 'OSAGO', null,  -190, 1, time(), time()],

            ['OSAGO (Ограничено - г.Ташкент и Ташкентская область)', 'OSAGO (Ограничено - г.Ташкент и Ташкентская область)', 'osgo_limit_city', 0, null, '', 'bx bxs-car-crash fs-1', null, 'OSAGO', null,  -180, 1, time(), time()],
            ['OSAGO (Ограничено - Другие регионы)', 'OSAGO (Ограничено - Другие регионы)', 'osgo_limit_other', 0, null, '', 'bx bxs-car-crash fs-1', null, 'OSAGO', null,  -170, 1, time(), time()],

        ];

        $this->batchInsert(
            'insurance_product',
            ['title', 'subtitle', 'slug', 'is_online', 'summary', 'description', 'icon', 'image', 'meta_title', 'calc_link', 'weight', 'status', 'created_at', 'updated_at'],
            $row_data
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // drops foreign key for table `{{%insurance_product}}`
        $this->dropForeignKey(
            '{{%fk-insurance_product-parent_id}}',
            '{{%insurance_product}}'
        );

        // drops index for column `parent_id`
        $this->dropIndex(
            '{{%idx-insurance_product-parent_id}}',
            '{{%insurance_product}}'
        );

        $this->dropTable('{{%insurance_product}}');
    }
}
