<?php

use backend\models\menu\MenuItems;
use yii\db\Migration;

class m171025_052340_posts extends Migration
{
    public function up()
    {
        $tableOptions = ($this->db->driverName === 'mysql') ? 'CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE=InnoDB' : null;

        $this->createTable('post_categories', [
            'id' => $this->primaryKey(),
            'slug' => $this->string()->notNull()->unique(),
            'key' => $this->string()->notNull()->unique(),
            'name' => $this->string()->notNull(),
            'icon' => $this->string()->null(),
            'image' => $this->string()->null(),
            'url' => $this->string()->null(),
            'description' => $this->text()->null(),
            'meta_title' => $this->string()->null(),
            'meta_keywords' => $this->string()->null(),
            'meta_description' => $this->text()->null(),
            'status' => $this->smallInteger()->null()->defaultValue(0),
            'created_by' => $this->bigInteger()->null(),
            'updated_by' => $this->bigInteger()->null(),
            'deleted_by' => $this->bigInteger()->null(),
            'created_at' => $this->integer()->null(),
            'updated_at' => $this->integer()->null(),
            'deleted_at' => $this->integer()->null(),
        ], $tableOptions);

        // creates index for column `created_by`
        $this->createIndex('{{%idx-post_categories-created_by}}', '{{%post_categories}}', 'created_by');
        // add foreign key for table `{{%user}}`
        $this->addForeignKey('{{%fk-post_categories-created_by}}', '{{%post_categories}}', 'created_by', '{{%user}}', 'id', 'SET NULL');
        // creates index for column `updated_by`
        $this->createIndex('{{%idx-post_categories-updated_by}}', '{{%post_categories}}', 'updated_by');
        // add foreign key for table `{{%user}}`
        $this->addForeignKey('{{%fk-post_categories-updated_by}}', '{{%post_categories}}', 'updated_by', '{{%user}}', 'id', 'SET NULL');
        // creates index for column `deleted_by`
        $this->createIndex('{{%idx-post_categories-deleted_by}}', '{{%post_categories}}', 'deleted_by');
        // add foreign key for table `{{%user}}`
        $this->addForeignKey('{{%fk-post_categories-deleted_by}}', '{{%post_categories}}', 'deleted_by', '{{%user}}', 'id', 'SET NULL');


        $this->createTable('posts', [
            'id' => $this->primaryKey(),
            'category_id' => $this->integer()->notNull(),
            'slug' => $this->string()->notNull()->unique(),
            'title' => $this->string()->notNull(),
            'summary' => $this->text()->null(),
            'body' => $this->text()->null(),
            'icon' => $this->string()->null(),
            'image' => $this->string()->null(),
            'svg_code' => $this->text()->null(),
            'file' => $this->string()->null(),
            'url' => $this->string()->null(),
            'source_link' => $this->string()->null(),
            'published_date' => $this->date()->null(),
            'work_position' => $this->string()->null(),
            'work_phone' => $this->string()->null(),
            'work_email' => $this->string()->null(),
            'work_telegram' => $this->string()->null(),
            'work_days' => $this->string()->null(),
            'work_time' => $this->string()->null(),
            'latitude' => $this->float()->null(),
            'longitude' => $this->float()->null(),
            'address' => $this->string()->null(),
            'type' => $this->string()->null(),
            'meta_title' => $this->string()->null(),
            'meta_keywords' => $this->string()->null(),
            'meta_description' => $this->text()->null(),
            'views' => $this->integer()->null()->defaultValue(0),
            'weight' => $this->integer()->null()->defaultValue(0),
            'status' => $this->smallInteger()->null()->defaultValue(0),
            'created_by' => $this->bigInteger()->null(),
            'updated_by' => $this->bigInteger()->null(),
            'deleted_by' => $this->bigInteger()->null(),
            'created_at' => $this->integer()->null(),
            'updated_at' => $this->integer()->null(),
            'deleted_at' => $this->integer()->null(),
        ], $tableOptions);

        // creates index for column `created_by`
        $this->createIndex('{{%idx-posts-created_by}}', '{{%posts}}', 'created_by');
        // add foreign key for table `{{%user}}`
        $this->addForeignKey('{{%fk-posts-created_by}}', '{{%posts}}', 'created_by', '{{%user}}', 'id', 'SET NULL');
        // creates index for column `updated_by`
        $this->createIndex('{{%idx-posts-updated_by}}', '{{%posts}}', 'updated_by');
        // add foreign key for table `{{%user}}`
        $this->addForeignKey('{{%fk-posts-updated_by}}', '{{%posts}}', 'updated_by', '{{%user}}', 'id', 'SET NULL');
        // creates index for column `deleted_by`
        $this->createIndex('{{%idx-posts-deleted_by}}', '{{%posts}}', 'deleted_by');
        // add foreign key for table `{{%user}}`
        $this->addForeignKey('{{%fk-posts-deleted_by}}', '{{%posts}}', 'deleted_by', '{{%user}}', 'id', 'SET NULL');


        $this->createTable('post_file', [
            'post_id' => $this->integer()->notNull(),
            'generate_name' => $this->string(64)->unique()->notNull(),
            'name' => $this->string()->notNull(),
            'path' => $this->string()->notNull(),
            'position' => $this->integer()->notNull()->defaultValue(0),
        ], $tableOptions);

        $this->addForeignKey('fk-posts-category_id', 'posts', 'category_id', 'post_categories', 'id', 'CASCADE', 'NO ACTION');

        $this->addPrimaryKey('pk-post_file', 'post_file', ['post_id', 'generate_name']);
        $this->createIndex('idx-post_file-post_id', 'post_file', 'post_id');
        $this->createIndex('idx-post_file-generate_name', 'post_file', 'generate_name');
        $this->addForeignKey('fk-post_file-post_id', 'post_file', 'post_id', 'posts', 'id', 'CASCADE', 'RESTRICT');

        // post categories seed
        $row_data = [
            ['company_charter', 'company_charter', 'Устав компании и внутренние положения', '', 'Устав компании и внутренние положения', 1, time(), time()],
            ['head', 'head', 'Руководство и управление', '', 'Руководство и управление', 1, time(), time()],
            ['material_facts', 'material_facts', 'Существенные факты', '', 'Существенные факты', 1, time(), time()],
            ['license', 'license', 'Лицензии и сертификаты', '', 'Лицензии и сертификаты', 1, time(), time()],
            ['finance', 'finance', 'Финансовая отчетность', '', 'Финансовая отчетность', 1, time(), time()],
            ['clients', 'clients', 'Mijozlarimiz:', '', 'Mijozlarimiz:', 1, time(), time()],
            ['partners', 'partners', 'Hamkorlarimiz:', '', 'Hamkorlarimiz:', 1, time(), time()],
            ['vacancy', 'vacancy', 'Вакансии', '', 'Вакансии', 1, time(), time()],
            ['news', 'news', 'Новости', '', 'Новости', 1, time(), time()],
            ['events', 'events', 'Мероприятия', '', 'Мероприятия', 1, time(), time()],
            ['gallery', 'gallery', 'Фото из жизни компании', '', 'Фото из жизни компании', 1, time(), time()], //Фотогалерея
            ['laws', 'laws', 'Законы', '', 'Законы', 1, time(), time()],
            ['codex', 'codex', 'Кодексы', '', 'Кодексы', 1, time(), time()],
            ['decree', 'decree', 'Указы и постановления', '', 'Указы и постановления', 1, time(), time()],
            ['position', 'position', 'Положения', '', 'Положения', 1, time(), time()], // 15

            ['why_choose_us', 'why_choose_us', 'Как это работает?', 'Следуйте инструкциям шаг за шагом и легко получите страховку!', 'Как это работает?', 1, time(), time()], // 16
            ['companies_served', 'companies_served', 'Обслуживаемые компании', '', 'Обслуживаемые компании', 1, time(), time()], // 17

            ['branches', 'branches', 'Наши офисы', '', 'Наши офисы', 1, time(), time()], // 18
            ['tenders', 'tenders', 'Тендеры', '', 'Тендеры', 1, time(), time()],
            ['affiliate_list', 'affiliate_list', 'Аффилированные лица', '', 'Аффилированные лица', 1, time(), time()], // 20
            ['valuable_papers', 'valuable_papers', 'Проспекты эмиссии ценных бумаг и решение о выпуске', '', 'Проспекты эмиссии ценных бумаг и решение о выпуске', 1, time(), time()],
            ['paid_dividends', 'paid_dividends', 'Начисленные и выплаченные дивиденды', '', 'Начисленные и выплаченные дивиденды', 1, time(), time()],
            ['faq', 'faq', 'Часто задаваемые вопросы', '', 'Часто задаваемые вопросы', 1, time(), time()],

            ['strategy', 'strategy', 'Стратегия развития', '', 'Стратегия развития', 1, time(), time()],   // ID 24
            ['regulations', 'regulations', 'Нормативные документы', '', 'Нормативные документы', 1, time(), time()],   // ID 25
            ['results_voting', 'results_voting', 'Итоги голосования по принятым на общем собрании акционеров', '', 'Итоги голосования по принятым на общем собрании акционеров', 1, time(), time()],   // ID 26
            ['news_shareholders', 'news_shareholders', 'Новости для акционеров', '', 'Новости для акционеров', 1, time(), time()],   // ID 27
            ['corporate_governance', 'corporate_governance', 'Корпоративное управление', '', 'Корпоративное управление', 1, time(), time()],   // ID 28
            ['information_acquisition', 'information_acquisition', 'Информация о приобретении обществом акций', '', 'Информация о приобретении обществом акций', 1, time(), time()],   // ID 29

        ];

        $this->batchInsert('post_categories',
            ['slug', 'key', 'name', 'description', 'meta_title', 'status', 'created_at', 'updated_at'],
            $row_data
        );
        // post categories seed
        $row_data = [
            ['how_services', 'how_services', 'Закажем вашу первую услугу теперь проще!', '/page/contact', 'Sug’urta polisini qo’lga kiritish qadamlari har doimgidan OSON.', '/themes/v1/images/oson/how-work2.png', 1, time(), time()],  //ID 30
            ['informer', 'informer', 'Ma’lumotlar', '', 'Ma’lumotlar', '', 1, time(), time()], //ID 31
        ];
        $this->batchInsert('post_categories',
            ['slug', 'key', 'name', 'url', 'meta_title', 'image', 'status', 'created_at', 'updated_at'],
            $row_data
        );
        // gallery seed
        $row_data = [
            [11, 'gallery_1', 'Gallery-1', 'Lorem Ipsum is simply dummy text of the printing and typesetting industry.', '/themes/v1/images/gallery/1.jpg', 0, 1, time(), time()],
            [11, 'gallery_2', 'Gallery-2', 'Lorem Ipsum is simply dummy text of the printing and typesetting industry.', '/themes/v1/images/gallery/2.jpg', 0, 1, time(), time()],
            [11, 'gallery_3', 'Gallery-3', 'Lorem Ipsum is simply dummy text of the printing and typesetting industry.', '/themes/v1/images/gallery/3.jpg', 0, 1, time(), time()],
        ];
        $this->batchInsert('posts',
            ['category_id', 'slug', 'title', 'summary', 'image', 'weight', 'status', 'created_at', 'updated_at'],
            $row_data
        );

        // gallery items seed
        $row_data = [
            [1, 'gallery-001', 'gallery-001', '/themes/v1/images/gallery/6.jpg', 0],
            [1, 'gallery-002', 'gallery-002', '/themes/v1/images/gallery/2.jpg', 1],
            [1, 'gallery-003', 'gallery-003', '/themes/v1/images/gallery/3.jpg', 2],
            [1, 'gallery-004', 'gallery-004', '/themes/v1/images/gallery/4.jpg', 3],
            [1, 'gallery-005', 'gallery-005', '/themes/v1/images/gallery/5.jpg', 4],
            [1, 'gallery-006', 'gallery-006', '/themes/v1/images/gallery/1.jpg', 5],

            [2, 'gallery-01', 'gallery-01', '/themes/v1/images/gallery/2.jpg', 0],
            [2, 'gallery-02', 'gallery-02', '/themes/v1/images/gallery/6.jpg', 1],
            [2, 'gallery-03', 'gallery-03', '/themes/v1/images/gallery/3.jpg', 2],
            [2, 'gallery-04', 'gallery-04', '/themes/v1/images/gallery/4.jpg', 3],
            [2, 'gallery-05', 'gallery-05', '/themes/v1/images/gallery/5.jpg', 4],
            [2, 'gallery-06', 'gallery-06', '/themes/v1/images/gallery/6.jpg', 5],

            [3, 'gallery-1', 'gallery-1', '/themes/v1/images/gallery/4.jpg', 0],
            [3, 'gallery-2', 'gallery-2', '/themes/v1/images/gallery/3.jpg', 1],
            [3, 'gallery-3', 'gallery-3', '/themes/v1/images/gallery/2.jpg', 2],
            [3, 'gallery-4', 'gallery-4', '/themes/v1/images/gallery/4.jpg', 3],
            [3, 'gallery-5', 'gallery-5', '/themes/v1/images/gallery/1.jpg', 4],
            [3, 'gallery-6', 'gallery-6', '/themes/v1/images/gallery/6.jpg', 5],
        ];
        $this->batchInsert('post_file',
            ['post_id', 'generate_name', 'name', 'path', 'position'],
            $row_data
        );

        // head seed
        $row_data = [
            [2, 'head-3', 'Фамилия Имя Отчество', 'Заместитель генерального директора по финансам', 'Четверг c 9.30 до 11.30 часов', 'Осуществляет анализ финансового состояния детяльности компании и филиалов в регионах, управляет крупными корпоративными продажами, сопровождает деятельность организационной структуры компании.', '/themes/v1/img/default-avatar.jpg', 3, 1, time(), time()],
            [2, 'head-2', 'Фамилия Имя Отчество', 'Заместитель генерального директора по страхованию', 'Вторник c 14.30 до 16.30 часов', 'Руководит корпоративными продажами, сопровождает деятельность организационной структуры компании, координирует сотрудничество с крупными клиентами, принимает участие в утрвеждении регламентирующих и распорядительных документах, которые напрямую связаны с выполнением обязательств страховой компании.', '/themes/v1/img/default-avatar.jpg', 2, 1, time(), time()],
            [2, 'head-1', 'Фамилия Имя Отчество', 'Генеральный директор', 'Понедельник с 9.30 до 11.30 часов', 'Курирует и сопровождает деятельность организационной структуры компании, участвует в согласовании внутренних распорядительных и регламентирующих документов, связанных с осуществлением страховой деятельности.', '/themes/v1/img/default-avatar.jpg', 0, 1, time(), time()],
        ];

        $this->batchInsert('posts',
            ['category_id', 'slug', 'title', 'work_position', 'work_days', 'summary', 'image', 'weight', 'status', 'created_at', 'updated_at'],
            $row_data
        );
        // FAQ seed
        $row_data = [
            [23, 'faq-1', 'На какую сумму может быть заключен договор?', '<p>По соглашению сторон Договор может быть заключен на любую сумму.</p>', 0, 1, time(), time()],
            [23, 'faq-2', 'Какая выгода для клиента от заключения договора страхования?', '<p>Клиент получит страховую защиту и возможность накопить средства, а также льготы по налогу на доходы, которые направляются на долгосрочное страхование жизни, согласно Налоговому Кодексу РУз.</p>', 1, 1, time(), time()],
            [23, 'faq-3', 'В каких законодательных актах указываются налоговые льготы для лиц, заключивших договора долгосрочного страхования жизни?', '<p>В Налоговом кодексе Республики Узбекистан (Глава 31. Льготы Статья 179. Доходы физических лиц, не подлежащие налогообложению).</p>', 2, 1, time(), time()],
            [23, 'faq-4', 'Какие налоговые льготы сегодня имеются при долгосрочном страховании жизни?', '<p>Согласно статьям 145 и 171 Налогового кодекса Р.уз юридическим лицам предоставляется нижеследующие льготы:</p> <p><b>Статья 145. Прочие расходы. </b></p> <p>К прочим расходам относятся:<br>33) суммы страховых премий по долгосрочному страхованию жизни, выплачиваемые юридическим лицам, имеющим лицензию на осуществление страховой деятельности в Республике Узбекистан;</p> <p><b>Статья 171. Состав совокупного дохода физических лиц</b></p> <p>Не рассматриваются в качестве дохода физических лиц следующие расходы, производимые юридическими лицами:<br>13) страховые премии по долгосрочному страхованию жизни, выплачиваемые юридическим лицам, имеющим лицензию на осуществление страховой деятельности в Республике Узбекистан. </p>', 3, 1, time(), time()],
            [23, 'faq-5', 'Может ли клиент в начале страхового периода оплачивать страховые взносы в меньшем размере чем в последних месяцах', '<p>Согласно установленным Правилам страхования и Типовому договору страховые взносы должны оплачиваться в одинаковых размерах согласно графику оплаты страховых взносов.</p>', 4, 1, time(), time()],
        ];

        $this->batchInsert('posts',
            ['category_id', 'slug', 'title', 'summary', 'weight', 'status', 'created_at', 'updated_at'],
            $row_data
        );
        // service/clients seed  | Constructions | Media |
        $row_data = [
            [30, 'services-1', 'Шаг 1', '', 'Введите свои данные', 'Введите свои данные', '', '', 0, 1, time(), time()],
            [30, 'services-2', 'Шаг 2', '', 'Сравните предложения от страховых компаний', 'Сравните предложения от страховых компаний', '', '', 0, 1, time(), time()],
            [30, 'services-3', 'Шаг 3', '', 'Выберите тип полиса и период страхования', 'Выберите тип полиса и период страхования', '', '', 0, 1, time(), time()],
            [30, 'services-4', 'Шаг 4', '', 'Получите онлайн-страховку', 'Получите онлайн-страховку', '', '', 0, 1, time(), time()],
        ];

        $this->batchInsert('posts',
            ['category_id', 'slug', 'title', 'url', 'summary', 'body', 'icon', 'image', 'weight', 'status', 'created_at', 'updated_at'],
            $row_data
        );

        // company_charter,material_facts, finance-report seed
        $row_data = [
            [1, 'company_charter', 'Устав АО', '/themes/v1/example_file.pdf', 0, 1, time(), time()],

            [3, 'material_facts-1', 'Cущественный факт № 25 от 01.03.2022', '/themes/v1/files/documents/fakt-25.pdf', 0, 1, time(), time()],
            [3, 'material_facts-2', 'Существенный Факты № 8 от 23.09.2022', '/themes/v1/files/documents/fakt-8.pdf', 0, 1, time(), time()],
            [3, 'material_facts-3', 'Существенный Факты № 6', '/themes/v1/files/documents/fakt-6.pdf', 0, 1, time(), time()],
            [3, 'material_facts-4', 'Существенный Факты № 22', '/themes/v1/files/documents/fakt-22.pdf', 0, 1, time(), time()],
            [3, 'material_facts-5', 'Существенный Факты № 36', '/themes/v1/files/documents/fakt-36.pdf', 0, 1, time(), time()],

            [5, 'finance-1', 'Аудиторское заключение независимого аудитора, 2019 г.', '/themes/v1/files/documents/auditora-2019.pdf', 0, 1, time(), time()],
            [5, 'finance-2', 'Бухгалтерский баланс (Форма №1), 2019 г.', '/themes/v1/files/documents/balans-2019.pdf', 0, 1, time(), time()],
            [5, 'finance-3', 'Отчет о финансовых результатах (Форма №2), 2019 г.', '/themes/v1/files/documents/otchet-2019.pdf', 0, 1, time(), time()],
            [5, 'finance-4', 'Заключение независимых аудиторов и финансовая отчетность за 2020 год', '/themes/v1/files/documents/auditora-2020.pdf', 0, 1, time(), time()],
            [5, 'finance-5', 'Бухгалтерский баланс (Форма №1), 2020 г.', '/themes/v1/files/documents/balans-2020.pdf', 0, 1, time(), time()],
            [5, 'finance-6', 'Отчет о финансовых результатах (Форма №2), 2020 г.', '/themes/v1/files/documents/otchet-2020.pdf', 0, 1, time(), time()],
            [5, 'finance-7', 'Заключение независимых аудиторов и финансовая отчетность за 2021 год', '/themes/v1/files/documents/auditora-2021.pdf', 0, 1, time(), time()],
            [5, 'finance-8', 'Бухгалтерский баланс (Форма №1), 2021 г.', '/themes/v1/files/documents/balans-2021.pdf', 0, 1, time(), time()],
            [5, 'finance-9', 'Отчет о финансовых результатах (Форма №2), 2021 г.', '/themes/v1/files/documents/otchet-2021.pdf', 0, 1, time(), time()],

            [12, 'laws-1', 'Закон РУз О страховой деятельности от 05.04.2002г (с изменениями)', '/themes/v1/files/lib/law-1-ru.doc', 0, 1, time(), time()],
            [12, 'laws-2', 'Закон РУз Об обязательном страховании гражданской ответственности работодателя № 210 от 16.04.2009', '/themes/v1/files/lib/law-2-ru.doc', 1, 1, time(), time()],
            [12, 'laws-3', 'Закон РУз Об обязательном страховании гражданской ответственности владельцев транспортных средств № 155 от 21.04.2008г (с изменениями)', '/themes/v1/files/lib/law-3-ru.doc', 2, 1, time(), time()],

            [13, 'codex-1', 'Гражданский кодекс РУз (Глава 52 "Страхование")', '/themes/v1/files/lib/codex-1-ru.doc', 0, 1, time(), time()],

            [14, 'decree-1', 'Постановление Президента РУз "О мерах по реформированию и обеспечению ускоренного развития страхового рынка Республики Узбекистан" от 02.08.2019 г., № 4412', 'https://lex.uz/docs/4459812', 0, 1, time(), time()],
            [14, 'decree-2', 'Постановление Президента РУз "О мерах по реформированию и обеспечению ускоренного развития страхового рынка Республики Узбекистан" от 02.08.2019 г., № 4412', 'https://lex.uz/docs/4459812', 1, 1, time(), time()],
            [14, 'decree-3', 'Постановление Президента РУз "О мерах по реформированию и обеспечению ускоренного развития страхового рынка Республики Узбекистан" от 02.08.2019 г., № 4412', 'https://lex.uz/docs/4459812', 2, 1, time(), time()],
            [14, 'decree-4', 'Постановление Президента РУз "О мерах по реформированию и обеспечению ускоренного развития страхового рынка Республики Узбекистан" от 02.08.2019 г., № 4412', 'https://lex.uz/docs/4459812', 3, 1, time(), time()],

            [15, 'position-1', 'Положение "О страховых агентах"', '/themes/v1/example_file.pdf', 0, 1, time(), time()],

            [20, 'affiliate_list-1', 'Аффилированные лица example-1', '/themes/v1/example_file.pdf', 0, 1, time(), time()],
            [20, 'affiliate_list-2', 'Аффилированные лица example-2', '/themes/v1/example_file.pdf', 0, 1, time(), time()],

            [21, 'valuable_papers-1', 'Проспекты эмиссии ценных бумаг и решение о выпуске example-1', '/themes/v1/example_file.pdf', 0, 1, time(), time()],
            [21, 'valuable_papers-2', 'Проспекты эмиссии ценных бумаг и решение о выпуске example-2', '/themes/v1/example_file.pdf', 0, 1, time(), time()],

            [22, 'paid_dividends-1', 'Начисленные и выплаченные дивиденды example-1', '/themes/v1/example_file.pdf', 0, 1, time(), time()],
            [22, 'paid_dividends-2', 'Начисленные и выплаченные дивиденды example-2', '/themes/v1/example_file.pdf', 0, 1, time(), time()],

            [24, 'strategy-1', 'Стратегия развития example-1', '/themes/v1/example_file.pdf', 0, 1, time(), time()],
            [24, 'strategy-2', 'Стратегия развития example-2', '/themes/v1/example_file.pdf', 0, 1, time(), time()],

            [25, 'regulations-1', 'Нормативные документы example-1', '/themes/v1/example_file.pdf', 0, 1, time(), time()],
            [25, 'regulations-2', 'Нормативные документы example-2', '/themes/v1/example_file.pdf', 0, 1, time(), time()],

            [26, 'results_voting-1', 'Итоги голосования по принятым на общем собрании акционеров example-1', '/themes/v1/example_file.pdf', 0, 1, time(), time()],
            [26, 'results_voting-2', 'Итоги голосования по принятым на общем собрании акционеров example-2', '/themes/v1/example_file.pdf', 0, 1, time(), time()],

            [27, 'news_shareholders-1', 'Новости для акционеров example-1', '/themes/v1/example_file.pdf', 0, 1, time(), time()],
            [27, 'news_shareholders-2', 'Новости для акционеров example-2', '/themes/v1/example_file.pdf', 0, 1, time(), time()],

            [28, 'corporate_governance-1', 'Корпоративное управление example-1', '/themes/v1/example_file.pdf', 0, 1, time(), time()],
            [28, 'corporate_governance-2', 'Корпоративное управление example-2', '/themes/v1/example_file.pdf', 0, 1, time(), time()],

            [29, 'information_acquisition-1', 'Информация о приобретении обществом акций example-1', '/themes/v1/example_file.pdf', 0, 1, time(), time()],
            [29, 'information_acquisition-2', 'Информация о приобретении обществом акций example-2', '/themes/v1/example_file.pdf', 0, 1, time(), time()],

        ];

        $this->batchInsert('posts',
            ['category_id', 'slug', 'title', 'file', 'weight', 'status', 'created_at', 'updated_at'],
            $row_data
        );


        // license,certificate seed
        $row_data = [
            [4, 'license', 'Наши лицензии', '/themes/v1/images/docs/license.jpg', 0, 1, time(), time()],
            [4, 'certificate_1', 'Certificate', '/themes/v1/images/docs/certificate.jpg', 1, 1, time(), time()],
        ];
        $this->batchInsert('posts',
            ['category_id', 'slug', 'title', 'image', 'weight', 'status', 'created_at', 'updated_at'],
            $row_data
        );

        // TODO BRANCHES set example
        // branches seed
        $row_data = [
            [18, 'branch_1', 'Андижанская область', 'город Андижан  ул А.Фитрата, дом 239', '(78) 298-03-38, (97) 998-23-22, (91) 610-00-57, 99) 436-40-40', null, null, 0, 1, time(), time()],
            [18, 'branch_2', 'Бухарская область', 'город Бухара, ул М.Икбала, дом 3/1 ', '(93) 083-15-15', null, null, 1, 1, time(), time()],
            [18, 'branch_3', 'Джизакская область', 'город Джиззак, ул А.Навои, махалля А.Навои, дом 3А', '(93) 940-02-42, (99) 692-40-40', null, null, 2, 1, time(), time()],
            [18, 'branch_4', 'Ферганская область', 'город Фергана, ул Ал Фаргоний, дом 47', '(98) 575-71-23, (97) 335-71-23, (99) 693-40-40', null, null, 3, 1, time(), time()],
            [18, 'branch_5', 'Наманганская область', 'город Наманган,ул  А.Навои, дом 70А', '(78) 223-04-35, (97) 259-77-33, (99) 438-40-40', null, null, 4, 1, time(), time()],
            [18, 'branch_6', 'Навоийская область', 'город Навои, улица.Галаба шох, дом  149  А', '(78) 770-27-92, (99) 839-40-40', null, null, 5, 1, time(), time()],
            [18, 'branch_7', 'Кашкадарьинская область', 'город Карши, ул И.Каримова, дом 48', '(99) 567-73-01, (99) 676-38-82, (99) 698-40-40', null, null, 6, 1, time(), time()],
            [18, 'branch_8', 'Сурхандарьинская область', 'город Термиз, ул Ат-Термизий, дом 11 А', '(93) 526-77-30, (99) 619-40-40', null, null, 7, 1, time(), time()],
            [18, 'branch_9', 'Самаркандская область ', 'город Самарканд , ул Саттепинская, дом 148 А', '(78) 210-02-47, (93) 850-75-57, (99) 536-40-40', null, null, 8, 1, time(), time()],
            [18, 'branch_10', 'Сырдарьинская область', 'город  Гулистан, ул Бирлашган, дом 31', '(99) 476-08-10, (99) 978-40-40', null, null, 9, 1, time(), time()],
            [18, 'branch_11', 'Хорезмская область', 'город  Ургенч, ул. Ал-Хоразмий, дом  19А', '(78) 770-43-76, (97) 221-55-70, (99) 436-40-40', null, null, 10, 1, time(), time()],
            [18, 'branch_12', 'Ташкентская область', 'город Ташкент, Яккасарайский р-н, ул Усмана Насыра, дом  53 Б', '(78) 150-50-55, (97) 155-18-01, (99) 982-40-40', null, null, 11, 1, time(), time()],
            [18, 'branch_13', 'город Ташкент', 'город Ташкент, Яккасарайский р-н, ул Усмана Насыра, дом  53 Б', '(78) 150-50-55, (90) 186-10-13', null, null, 12, 1, time(), time()],
            [18, 'branch_14', 'Республика Каракалпакстан', 'город Нукус, ул Каракалпакстан, дом 28А ', '(97) 789-39-33, (91) 770-62-36, (99) 395-40-40', null, null, 13, 1, time(), time()],
            [18, 'branch_15', 'Бекабадский страховой центр', 'Ташкентская область, город Бекабад, ул. Меъмара, дом 250.', '(90) 346-60-19, (93) 556-95-95, (70) 214-19-19, (99) 768-40-40', null, null, 14, 1, time(), time()],
            [18, 'branch_16', 'Бухарский страховой центр', 'город Бухара, ул  К.Муртазаева, дом 5 А', '(99) 700-07-90, (99) 695-40-40', null, null, 15, 1, time(), time()],
            [18, 'branch_17', 'Янгиюльский страховой центр', 'город Ташкент,Яккасарайский р-н, ул Усмана Насыра, дом  53 Б', '(78) 150-50-55, (97) 330-94-00, (99) 769-40-40', null, null, 16, 1, time(), time()],
            [18, 'branch_18', 'Кокандский страховой центр', 'город Коканд, ул.Амира Темура, дом 39', '(91) 698-10-05, (99) 792-40-40', null, null, 17, 1, time(), time()],
            [18, 'branch_19', 'Ахангаранский страховой центр', 'город Бекобод, ул.Меъмар, дом 254', '(90) 346-60-19, (99) 768-40-40', null, null, 18, 1, time(), time()],
            [18, 'branch_20', 'Нукусский страховой центр', 'город Нукус, ул. А.Досназаров, дом 11', '(90) 593-52-92, (99) 539-40-40', null, null, 19, 1, time(), time()],
            [18, 'branch_21', 'Ургенчский страховой центр', 'город Ургенч, ул.Ал-Беруний, дом 13Г', '(94) 317-77-71, (99) 826-40-40', null, null, 20, 1, time(), time()],
            [18, 'branch_22', 'Газалкентский страховой центр', 'город Ташкент, Яккасарайский р-н, ул Усмана Насыра, дом  53 Б', '(99) 771-41-77, (93) 543-41-77', null, null, 21, 1, time(), time()],
            [18, 'branch_23', 'Ташкент Региональный центр страхования', 'город Ташкент, Яккасарайский р-н, ул Усмана Насыра, дом  53 Б', '(93) 292-40-00, (99) 146-40-40', null, null, 22, 1, time(), time()],
            [18, 'branch_24', 'Турткульский страховой центр', 'Республика Каракалпакистан, район Туртукльский, ул.Камалак, дом 7А', '(99) 036-72-12', null, null, 23, 1, time(), time()],
        ];

        $this->batchInsert('posts',
            ['category_id', 'slug', 'title', 'address', 'work_phone', 'latitude', 'longitude', 'weight', 'status', 'created_at', 'updated_at'],
            $row_data
        );


        // Vacancy seed
        $row_data = [
            [8, 'job_vacancy_1', 'Job vacancy 1', 'Job vacancy 1', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', '/themes/v1/images/job-vacancy-background.jpg', 0, 1, time(), time()],
            [8, 'job_vacancy_2', 'Job vacancy 2', 'Job vacancy 2', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', '/themes/v1/images/job-vacancy-background.jpg', 0, 1, time(), time()],
            [8, 'job_vacancy_3', 'Job vacancy 3', 'Job vacancy 3', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', '/themes/v1/images/job-vacancy-background.jpg', 0, 1, time(), time()],
        ];

        $this->batchInsert('posts',
            ['category_id', 'slug', 'title', 'meta_title', 'summary', 'image', 'weight', 'status', 'created_at', 'updated_at'],
            $row_data
        );


        // news, why-choose-us, companies-served seed
        $row_data = [
            [9, 'news-1', 'Организация работает в сфере общего страхования на рынке Узбекистана с 1', '/themes/v1/images/news1.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 1', 0, 1, time(), time()],
            [9, 'news-2', 'Организация работает в сфере общего страхования на рынке Узбекистана с 2', '/themes/v1/images/news2.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 2', 1, 1, time(), time()],
            [9, 'news-3', 'Организация работает в сфере общего страхования на рынке Узбекистана с 3', '/themes/v1/images/news3.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 3', 2, 1, time(), time()],
            [9, 'news-4', 'Организация работает в сфере общего страхования на рынке Узбекистана с 4', '/themes/v1/images/news4.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 4', 3, 1, time(), time()],
            [9, 'news-5', 'Организация работает в сфере общего страхования на рынке Узбекистана с 5', '/themes/v1/images/news5.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 5', 4, 1, time(), time()],
            [9, 'news-6', 'Организация работает в сфере общего страхования на рынке Узбекистана с 6', '/themes/v1/images/news6.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 6', 5, 1, time(), time()],
            [9, 'news-7', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', '/themes/v1/images/news4.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', 6, 1, time(), time()],
            [9, 'news-8', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', '/themes/v1/images/news4.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', 6, 1, time(), time()],
            [9, 'news-9', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', '/themes/v1/images/news4.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', 6, 1, time(), time()],
            [9, 'news-01', 'Организация работает в сфере общего страхования на рынке Узбекистана с 1', '/themes/v1/images/news1.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 1', 0, 1, time(), time()],
            [9, 'news-02', 'Организация работает в сфере общего страхования на рынке Узбекистана с 2', '/themes/v1/images/news2.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 2', 1, 1, time(), time()],
            [9, 'news-03', 'Организация работает в сфере общего страхования на рынке Узбекистана с 3', '/themes/v1/images/news3.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 3', 2, 1, time(), time()],
            [9, 'news-04', 'Организация работает в сфере общего страхования на рынке Узбекистана с 4', '/themes/v1/images/news4.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 4', 3, 1, time(), time()],
            [9, 'news-05', 'Организация работает в сфере общего страхования на рынке Узбекистана с 5', '/themes/v1/images/news5.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 5', 4, 1, time(), time()],
            [9, 'news-06', 'Организация работает в сфере общего страхования на рынке Узбекистана с 6', '/themes/v1/images/news6.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 6', 5, 1, time(), time()],
            [9, 'news-07', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', '/themes/v1/images/news4.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', 6, 1, time(), time()],
            [9, 'news-08', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', '/themes/v1/images/news1.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', 6, 1, time(), time()],
            [9, 'news-09', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', '/themes/v1/images/news4.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', 6, 1, time(), time()],
            [9, 'news-001', 'Организация работает в сфере общего страхования на рынке Узбекистана с 1', '/themes/v1/images/news1.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 1', 0, 1, time(), time()],
            [9, 'news-002', 'Организация работает в сфере общего страхования на рынке Узбекистана с 2', '/themes/v1/images/news2.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 2', 1, 1, time(), time()],
            [9, 'news-003', 'Организация работает в сфере общего страхования на рынке Узбекистана с 3', '/themes/v1/images/news3.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 3', 2, 1, time(), time()],
            [9, 'news-004', 'Организация работает в сфере общего страхования на рынке Узбекистана с 4', '/themes/v1/images/news4.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 4', 3, 1, time(), time()],
            [9, 'news-005', 'Организация работает в сфере общего страхования на рынке Узбекистана с 5', '/themes/v1/images/news5.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 5', 4, 1, time(), time()],
            [9, 'news-006', 'Организация работает в сфере общего страхования на рынке Узбекистана с 6', '/themes/v1/images/news6.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 6', 5, 1, time(), time()],
            [9, 'news-007', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', '/themes/v1/images/news4.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', 6, 1, time(), time()],
            [9, 'news-008', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', '/themes/v1/images/news3.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', 6, 1, time(), time()],
            [9, 'news-009', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', '/themes/v1/images/news2.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', 6, 1, time(), time()],

            [10, 'events-1', 'Организация работает в сфере общего страхования на рынке Узбекистана с 1', '/themes/v1/images/news1.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 1', 0, 1, time(), time()],
            [10, 'events-2', 'Организация работает в сфере общего страхования на рынке Узбекистана с 2', '/themes/v1/images/news2.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 2', 1, 1, time(), time()],
            [10, 'events-3', 'Организация работает в сфере общего страхования на рынке Узбекистана с 3', '/themes/v1/images/news3.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 3', 2, 1, time(), time()],
            [10, 'events-4', 'Организация работает в сфере общего страхования на рынке Узбекистана с 4', '/themes/v1/images/news4.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 4', 3, 1, time(), time()],
            [10, 'events-5', 'Организация работает в сфере общего страхования на рынке Узбекистана с 5', '/themes/v1/images/news5.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 5', 4, 1, time(), time()],
            [10, 'events-6', 'Организация работает в сфере общего страхования на рынке Узбекистана с 6', '/themes/v1/images/news6.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 6', 5, 1, time(), time()],
            [10, 'events-7', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', '/themes/v1/images/news4.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', 6, 1, time(), time()],
            [10, 'events-8', 'Организация работает в сфере общего страхования на рынке Узбекистана с 8', '/themes/v1/images/news1.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', 6, 1, time(), time()],
            [10, 'events-9', 'Организация работает в сфере общего страхования на рынке Узбекистана с 9', '/themes/v1/images/news3.jpg', 'Amet minim mollit non deserunt ullamco est sit aliqua dolor do amet sint.', 'Организация работает в сфере общего страхования на рынке Узбекистана с 7', 6, 1, time(), time()],

            [16, 'why-choose-us-1', 'Введите свои данные', '/themes/v1/assets/images/step-1.png', 'здесь будет размещено краткое содержание', 'Введите свои данные', 0, 1, time(), time()],
            [16, 'why-choose-us-2', 'Сравните предложения от страховых компаний', '/themes/v1/assets/images/step-2.png', 'здесь будет размещено краткое содержание', 'Сравните предложения от страховых компаний', 1, 1, time(), time()],
            [16, 'why-choose-us-3', 'Выберите тип полиса и период страхования', '/themes/v1/assets/images/step-3.png', 'здесь будет размещено краткое содержание', 'Выберите тип полиса и период страхования', 2, 1, time(), time()],
            [16, 'why-choose-us-4', 'Получите онлайн-страховку', '/themes/v1/assets/images/step-4.png', 'здесь будет размещено краткое содержание', 'Получите онлайн-страховку', 3, 1, time(), time()],

            [17, 'companies-served-1', 'Строительство и недвижимость', '/themes/v1/images/build-slide.jpg', 'Nulla Lorem mollit cupidatat irure. Laborum magna nulla duis ullamco cillum dolor. Voluptate exercitation incididunt aliquip deserunt reprehenderit elit laborum. Aliqua id fugiat nostrud irure ex duis ea quis id quis ad et. Sunt qui esse pariatur duis deserunt mollit dolore cillum minim tempor enim. Elit aute irure tempor cupidatat incididunt sint deserunt ut voluptate aute id deserunt nisi.', 'Строительство и недвижимость', 0, 1, time(), time()],
            [17, 'companies-served-2', 'Страхование безопасности', '/themes/v1/images/sale-life.jpg', 'Nulla Lorem mollit cupidatat irure. Laborum magna nulla duis ullamco cillum dolor. Voluptate exercitation incididunt aliquip deserunt reprehenderit elit laborum. Aliqua id fugiat nostrud irure ex duis ea quis id quis ad et. Sunt qui esse pariatur duis deserunt mollit dolore cillum minim tempor enim. Elit aute irure tempor cupidatat incididunt sint deserunt ut voluptate aute id deserunt nisi.', 'Страхование безопасности', 1, 1, time(), time()],
            [17, 'companies-served-3', 'Оперативное обслуживание', '/themes/v1/images/build-slide.jpg', 'Nulla Lorem mollit cupidatat irure. Laborum magna nulla duis ullamco cillum dolor. Voluptate exercitation incididunt aliquip deserunt reprehenderit elit laborum. Aliqua id fugiat nostrud irure ex duis ea quis id quis ad et. Sunt qui esse pariatur duis deserunt mollit dolore cillum minim tempor enim. Elit aute irure tempor cupidatat incididunt sint deserunt ut voluptate aute id deserunt nisi.', 'Оперативное обслуживание', 2, 1, time(), time()],
            [19, 'tenders-1', 'Tenders 1', '/themes/v1/images/tender.jpg', 'Nulla Lorem mollit cupidatat irure. Laborum magna nulla duis ullamco cillum dolor. Voluptate exercitation incididunt aliquip deserunt reprehenderit elit laborum. Aliqua id fugiat nostrud irure ex duis ea quis id quis ad et. Sunt qui esse pariatur duis deserunt mollit dolore cillum minim tempor enim. Elit aute irure tempor cupidatat incididunt sint deserunt ut voluptate aute id deserunt nisi.', 'Tender 1', 0, 1, time(), time()],
            [19, 'tenders-2', 'Tenders 2', '/themes/v1/images/tender.jpg', 'Nulla Lorem mollit cupidatat irure. Laborum magna nulla duis ullamco cillum dolor. Voluptate exercitation incididunt aliquip deserunt reprehenderit elit laborum. Aliqua id fugiat nostrud irure ex duis ea quis id quis ad et. Sunt qui esse pariatur duis deserunt mollit dolore cillum minim tempor enim. Elit aute irure tempor cupidatat incididunt sint deserunt ut voluptate aute id deserunt nisi.', 'Tender 2', 0, 1, time(), time()],
            [19, 'tenders-3', 'Tenders 3', '/themes/v1/images/tender.jpg', 'Nulla Lorem mollit cupidatat irure. Laborum magna nulla duis ullamco cillum dolor. Voluptate exercitation incididunt aliquip deserunt reprehenderit elit laborum. Aliqua id fugiat nostrud irure ex duis ea quis id quis ad et. Sunt qui esse pariatur duis deserunt mollit dolore cillum minim tempor enim. Elit aute irure tempor cupidatat incididunt sint deserunt ut voluptate aute id deserunt nisi.', 'Tender 3', 0, 1, time(), time()],

        ];

        $this->batchInsert('posts',
            ['category_id', 'slug', 'title', 'image', 'summary', 'meta_title', 'weight', 'status', 'created_at', 'updated_at'],
            $row_data
        );

        // informer
        $row_data = [
            [31, 'informer-1', '24/7 yordam', '/themes/v1/images/oson/svg/headphone.svg', '#', 'Chat support with our customer service specialists', 0, 1, time(), time()],
            [31, 'informer-2', 'Ko’p beriladigan savollar', '/themes/v1/images/oson/svg/help-circle.svg', '#', 'Learn more about the features and services earn more about the features', 1, 1, time(), time()],
            [31, 'informer-3', 'Qoshimcha tezkor xizmatlar', '/themes/v1/images/oson/svg/siren.svg', '#', 'Please feel free to drop any questions to our email', 2, 1, time(), time()],
        ];
        $this->batchInsert('posts',
            ['category_id', 'slug', 'title', 'image', 'url', 'summary', 'weight', 'status', 'created_at', 'updated_at'],
            $row_data
        );

        // partners/clients seed
        $row_data = [
            [6, 'client-2', 'Partner 2', '/themes/v1/images/oson/partners/kslogo.svg', -150, 1, time(), time()],
            [6, 'client-1', 'Partner 1', '/themes/v1/images/oson/partners/inson.svg', -100, 1, time(), time()],
            [6, 'client-3', 'Partner 3', '/themes/v1/images/oson/partners/logoDdgi.svg', 0, 1, time(), time()],

            [7, 'partner-2', 'Partner 2', '/themes/v1/images/oson/partners/kslogo.svg', -250, 1, time(), time()],
            [7, 'partner-1', 'Partner 1', '/themes/v1/images/oson/partners/inson.svg', -200, 1, time(), time()],
            [7, 'partner-3', 'Partner 3', '/themes/v1/images/oson/partners/logoDdgi.svg', -175, 1, time(), time()],
        ];

        $this->batchInsert('posts',
            ['category_id', 'slug', 'title', 'image', 'weight', 'status', 'created_at', 'updated_at'],
            $row_data
        );


        // INSERT TO ADMIN MENU
        $this->batchInsert(MenuItems::tableName(),
            ['menu_id', 'parent_id', 'label', 'url', 'class', 'weight', 'status', 'created_at', 'updated_at'],
            [
                [1, 14, 'Post Categories', '/post', 'fa fa-tasks', -100, MenuItems::STATUS_ACTIVE, time(), time()],

                [1, 14, 'О компании', '#', 'fa fa-circle-o', -99, MenuItems::STATUS_ACTIVE, time(), time()], //25
                [1, 25, 'О нас', '/pages/view?id=1', 'fa fa-circle-o', -51, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 25, 'История компании', '/pages/view?id=2', 'fa fa-circle-o', -47, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 25, 'Устав компании и внутренние положения', '/post/view?id=1', 'fa fa-circle-o', -44, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 25, 'Организационная структура', '/pages/view?id=4', 'fa fa-circle-o', -40, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 25, 'Сведения о коллегиальных и совещательных органах', '/pages/view?id=12', 'fa fa-circle-o', -37, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 25, 'Руководство и управление', '/post/view?id=2', 'fa fa-circle-o', -33, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 25, 'Стратегия развития', '/post/view?id=24', 'fa fa-circle-o', -29, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 25, 'Лицензии и сертификаты', '/post/view?id=4', 'fa fa-circle-o', -24, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 25, 'Нормативные документы', '/post/view?id=25', 'fa fa-circle-o', -19, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 25, 'Партнеры', '/post/view?id=6', 'fa fa-circle-o', -14, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 25, 'Клиенты', '/post/view?id=7', 'fa fa-circle-o', -13, MenuItems::STATUS_ACTIVE, time(), time()],
                [1, 25, 'Вакансии', '/post/view?id=8', 'fa fa-circle-o', -11, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 25, 'Sug’urta tomon 4 OSON qadam', '/post/view?id=16', 'fa fa-circle-o', 50, MenuItems::STATUS_ACTIVE, time(), time()],
                [1, 25, 'Обслуживаемые компании', '/post/view?id=17', 'fa fa-circle-o', 60, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 25, 'Политика конфиденциальности', '/pages/view?id=7', 'fa fa-circle-o', 70, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 25, 'Условия обслуживания', '/pages/view?id=8', 'fa fa-circle-o', 80, MenuItems::STATUS_INACTIVE, time(), time()],

                [1, 14, 'Акционерам', '#', 'fa fa-circle-o', -79, MenuItems::STATUS_INACTIVE, time(), time()], //42
                [1, 42, 'Существенные факты', '/post/view?id=3', 'fa fa-circle-o', 2, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 42, 'Аффилированные лица', '/post/view?id=20', 'fa fa-circle-o', 2, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 42, 'Проспекты эмиссии ценных бумаг и решение о выпуске', '/post/view?id=21', 'fa fa-circle-o', -15, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 42, 'Начисленные и выплаченные дивиденды', '/post/view?id=22', 'fa fa-circle-o', 2, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 42, 'Финансовая отчетность', '/post/view?id=5', 'fa fa-circle-o', 4, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 42, 'Итоги голосования по принятым на общем собрании акционеров', '/post/view?id=26', 'fa fa-circle-o', 4, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 42, 'Новости для акционеров', '/post/view?id=27', 'fa fa-circle-o', 4, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 42, 'Корпоративное управление', '/post/view?id=28', 'fa fa-circle-o', 4, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 42, 'Информация о приобретении обществом акций', '/post/view?id=29', 'fa fa-circle-o', 4, MenuItems::STATUS_INACTIVE, time(), time()],

                [1, 14, 'Пресс-центр', '#', 'fa fa-circle-o', -59, MenuItems::STATUS_INACTIVE, time(), time()], //52
                [1, 52, 'Новости', '/post/view?id=9', 'fa fa-circle-o', -1, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 52, 'Мероприятия', '/post/view?id=10', 'fa fa-circle-o', 1, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 52, 'Тендеры', '/post/view?id=19', 'fa fa-circle-o', 2, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 52, 'Фотогалерея', '/post/view?id=11', 'fa fa-circle-o', 2, MenuItems::STATUS_INACTIVE, time(), time()], //Фотогалерея

                [1, 14, 'Библиотека', '#', 'fa fa-circle-o', -56, MenuItems::STATUS_INACTIVE, time(), time()], //57
                [1, 57, 'Законы', '/post/view?id=12', 'fa fa-circle-o', 1, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 57, 'Кодексы', '/post/view?id=13', 'fa fa-circle-o', 2, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 57, 'Указы и постановления', '/post/view?id=14', 'fa fa-circle-o', 3, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 57, 'Положения', '/post/view?id=15', 'fa fa-circle-o', 4, MenuItems::STATUS_INACTIVE, time(), time()],

                [1, 14, 'Kampaniyalar', '/policy/company/index', 'fa fa-circle-o', 154, MenuItems::STATUS_ACTIVE, time(), time()], //62

            ]
        );

    }

    public function down()
    {
        // drops foreign key for table `{{%user}}`
        $this->dropForeignKey('{{%fk-post_categories-created_by}}', '{{%post_categories}}');
        // drops index for column `created_by`
        $this->dropIndex('{{%idx-post_categories-created_by}}', '{{%post_categories}}');
        // drops foreign key for table `{{%user}}`
        $this->dropForeignKey('{{%fk-post_categories-updated_by}}', '{{%post_categories}}');
        // drops index for column `updated_by`
        $this->dropIndex('{{%idx-post_categories-updated_by}}', '{{%post_categories}}');
        // drops foreign key for table `{{%user}}`
        $this->dropForeignKey('{{%fk-post_categories-deleted_by}}', '{{%post_categories}}');
        // drops index for column `deleted_by`
        $this->dropIndex('{{%idx-post_categories-deleted_by}}', '{{%post_categories}}');

        // drops foreign key for table `{{%user}}`
        $this->dropForeignKey('{{%fk-posts-created_by}}', '{{%posts}}');
        // drops index for column `created_by`
        $this->dropIndex('{{%idx-posts-created_by}}', '{{%posts}}');
        // drops foreign key for table `{{%user}}`
        $this->dropForeignKey('{{%fk-posts-updated_by}}', '{{%posts}}');
        // drops index for column `updated_by`
        $this->dropIndex('{{%idx-posts-updated_by}}', '{{%posts}}');
        // drops foreign key for table `{{%user}}`
        $this->dropForeignKey('{{%fk-posts-deleted_by}}', '{{%posts}}');
        // drops index for column `deleted_by`
        $this->dropIndex('{{%idx-posts-deleted_by}}', '{{%posts}}');

        $this->dropTable('posts');
        $this->dropTable('post_categories');
    }
}
