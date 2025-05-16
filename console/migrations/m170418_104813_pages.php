<?php

use yii\db\Migration;
use backend\models\page\Pages;
use backend\models\menu\MenuItems;

class m170418_104813_pages extends Migration
{
    public function up()
    {
        $tableOptions = null;
        if ($this->db->driverName === 'mysql') {
            // http://stackoverflow.com/questions/766809/whats-the-difference-between-utf8-general-ci-and-utf8-unicode-ci
            $tableOptions = 'CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE=InnoDB';
        }

        $this->createTable(Pages::tableName(), [
            'id' => $this->primaryKey(),
            'url' => $this->string(32)->notNull()->unique(),
            'name' => $this->string(64)->notNull(),
            'image' => $this->string(),
            'body' => $this->text()->null(),
            'meta_title' => $this->string(64),
            'meta_keywords' => $this->string()->null(),
            'meta_description' => $this->text()->null(),
            'weight' => $this->integer()->defaultValue(1),
            'status' => $this->smallInteger()->notNull()->defaultValue(Pages::STATUS_INACTIVE),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ], $tableOptions);

        $this->batchInsert(Pages::tableName(),
            ['url', 'name', 'body', 'meta_title', 'status', 'created_at', 'updated_at', ],
            [
                ['about', 'О нас', 'О нас', 'О нас', Pages::STATUS_ACTIVE, time(), time(),],
                ['history_company', 'История компании', 'История компании', 'История компании', Pages::STATUS_ACTIVE, time(), time(),],
                ['company_charter', 'Устав компании', 'Устав компании', 'Устав компании', Pages::STATUS_ACTIVE, time(), time(),],
                ['structure', 'Организационная структура', 'Организационная структура', 'Организационная структура', Pages::STATUS_ACTIVE, time(), time(),],
                ['contact', 'Связаться с нами', '
                    <h4>Оставьте нам сообщение</h4>
                    <p>Не стесняйтесь обращаться к нам. Мы ответим вам в ближайшее время.</p>
                    <div class="address">
                        <p><span>Адрес: </span>Ташкент, Юнусабадский р-н, пр. Шарафа Рашидова, дом x</p>
                        <p><span>Номер: </span><a href="tel:+998781505150">(+998) 78-150-51-50</a></p>
                        <p><span>Почта: </span><a href="mailto: email@sitename.uz">email@sitename.uz</a></p>
                    </div>', 'Связаться с нами', Pages::STATUS_ACTIVE, time(), time(),
                ],
                ['insurance-case', 'Страховой случай', 'Страховой случай', 'Страховой случай', Pages::STATUS_ACTIVE, time(), time(),],
                ['privacy', 'Политика конфиденциальности', 'Политика конфиденциальности', 'Политика конфиденциальности', Pages::STATUS_ACTIVE, time(), time(),],
                ['terms_of_service', 'Условия обслуживания', 'Условия обслуживания', 'Условия обслуживания', Pages::STATUS_ACTIVE, time(), time(),],
                ['osgo_calc', 'Оформление полиса ОСГОВТС (ОСАГО)', 'Оформление полиса ОСГОВТС (ОСАГО)', 'Оформление полиса ОСГОВТС (ОСАГО)', Pages::STATUS_ACTIVE, time(), time(),],
                ['osgo_anketa', 'Оформление полиса ОСГОВТС (ОСАГО)', 'Оформление полиса ОСГОВТС (ОСАГО)', 'Оформление полиса ОСГОВТС (ОСАГО)', Pages::STATUS_ACTIVE, time(), time(),],
                ['osgo_approve', 'Онлайн оформление полиса', 'Онлайн оформление полиса', 'Онлайн оформление полиса', Pages::STATUS_ACTIVE, time(), time(),],
                ['about_collegiate', 'Сведения о коллегиальных и совещательных органах', 'Сведения о коллегиальных и совещательных органах', 'Сведения о коллегиальных и совещательных органах', Pages::STATUS_ACTIVE, time(), time(),],

                ['about_bot', '', 'ООО «WEBPOLIS INSURANCE» — первый в Узбекистане лицензированный страховой брокер, защищающий интересы физических и юридических лиц в сфере розничного страхования. 
Приобретая страховую защиту у нас, Вы автоматически становитесь нашим клиентом и получаете возможность гарантированно, без дополнительных плат, воспользоваться услугой по профессиональному комплексному сопровождению на весь срок страховой защиты, и на всех этапах разрешения вопросов по страховым случаям. 
Таким образом Вы получаете не просто страховой полис, а страховой защиту, комфорт и уверенность в своей защищённости!


Все оказываемые нами услуги лицензированы.

1. <a href="https://drive.google.com/file/d/1Z3e4Da_dNqhkL8VvayFXcnbNmH1MdQWk/preview">Свидетельство о государственной регистрации</a>
2. <a href="https://drive.google.com/file/d/1VLnTavVqhnsMp3j_h9im_N-QtlCirmes/preview">Лицензия</a>
', 'О нас', Pages::STATUS_ACTIVE, time(), time(),],
                ['contact_bot', 'Связаться с нами', 'Наш адрес: 100125, Республика Узбекистан, город Ташкент, Мирзо Улугбекский район, улица Мирзо Улугбек, дом 122/1
1. <a href="https://t.me/webpolis_support">Тех. поддержка</a>
2. E-mail: <a href="mailto: t9630600@gmail.com">t9630600@gmail.com</a>
3. Контактные номер: +998(97)434-0435, +998(71)208-8558
', 'Связаться с нами', Pages::STATUS_ACTIVE, time(), time(),
                ],
                ['claim_bot', 'Что делать при страховом случае?', '1. Не передвигайте машину с места ДТП, включите аварийные сигнальные огни и установите знак аварийной остановки.
2. Вызовите сотрудников УБДД для фиксации факта аварии и полученных повреждений.
3. Если есть пострадавшие, вызовите «Скорую помощь» по номеру 103.
4. вызовите аварийных комиссаров страховой компании', 'Что делать при страховом случае?', Pages::STATUS_ACTIVE, time(), time(),],
            ]
        );

        $this->insert(MenuItems::tableName(), [
            'menu_id' => 1,
            'parent_id' => 14,
            'label' => 'Pages',
            'url' => '/pages/index',
            'class' => 'fa fa-list-alt',
            'icon' => '',
            'description' => '',
            'weight' => -50,
            'status' => MenuItems::STATUS_ACTIVE,
            'created_at' => time(),
            'updated_at' => time()
        ]);

    }

    public function down()
    {
        $this->delete(MenuItems::tableName(), ['id' => 17]);
        $this->dropTable(Pages::tableName());
    }
}
