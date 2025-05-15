<?php

namespace backend\modules\handbook\migrations;

use yii\db\Migration;

/**
 * Handles the creation of table `{{%handbook_doc_type}}`.
 * Has foreign keys to the tables:
 *
 * - `{{%handbook_doc_type}}`
 */
class m230303_123712_create_handbook_doc_type_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%handbook_doc_type}}', [
            'id' => $this->primaryKey(),
            'name_uz' => $this->string(),
            'name_ru' => $this->string(),
            'name_en' => $this->string(),
            'insurance_sum' => $this->float()->null(),
            'insurance_prem' => $this->float()->null(),
            'parent_id' => $this->integer()->null(),
            'ins_id' => $this->integer()->null(),
            'weight' => $this->integer()->defaultValue(0),
            'status' => $this->integer()->defaultValue(1),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);

        // creates index for column `parent_id`
        $this->createIndex(
            '{{%idx-handbook_doc_type-parent_id}}',
            '{{%handbook_doc_type}}',
            'parent_id'
        );

        // add foreign key for table `{{%handbook_doc_type}}`
        $this->addForeignKey(
            '{{%fk-handbook_doc_type-parent_id}}',
            '{{%handbook_doc_type}}',
            'parent_id',
            '{{%handbook_doc_type}}',
            'id',
            'RESTRICT'
        );

        $row_data = [
            ['ID-карта или биометрический паспорт', 'ID-karta yoki biometrik pasport', 'ID-card or biometric passport',  700000, 14000, 1, 0, 1, _date_current(), _date_current()],
            ['Биометрический паспорт для выезда за границу', 'Chet elga chiqish uchun biometrik pasport', 'Biometric passport for traveling abroad',  700000, 14000, 2, 1, 1, _date_current(), _date_current()],
            ['Национальное водительское удостоверение', 'Milliy haydovchilik guvohnomasi', 'National driving license',  500000, 10000, 3, 2, 1, _date_current(), _date_current()],
            ['Свидетельства о регистрации автомототранспортного средства', 'Avtotransport vositasini ro\'yxatdan o\'tkazish to\'g\'risidagi guvohnoma (texnik pasport)', 'Vehicle registration certificate',  500000, 10000, 4, 3, 1, _date_current(), _date_current()],
        ];

        $this->batchInsert('handbook_doc_type',
            ['name_ru', 'name_uz', 'name_en', 'insurance_sum', 'insurance_prem', 'ins_id', 'weight', 'status', 'created_at', 'updated_at'],
            $row_data
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // drops foreign key for table `{{%handbook_doc_type}}`
        $this->dropForeignKey(
            '{{%fk-handbook_doc_type-parent_id}}',
            '{{%handbook_doc_type}}'
        );

        // drops index for column `parent_id`
        $this->dropIndex(
            '{{%idx-handbook_doc_type-parent_id}}',
            '{{%handbook_doc_type}}'
        );

        $this->dropTable('{{%handbook_doc_type}}');
    }
}
