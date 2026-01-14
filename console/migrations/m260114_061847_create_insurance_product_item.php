<?php

use yii\db\Migration;

class m260114_061847_create_insurance_product_item extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%insurance_product_item}}', [
            'id' => $this->primaryKey(),
            'insurance_product_id' => $this->integer()->null(),
            'title' => $this->string(),
            'type' => $this->string(),
            'description' => $this->text(),
            'parent_id' => $this->integer()->null(),
            'image' => $this->string(),
            'icon' => $this->string(),
            'weight' => $this->integer()->defaultValue(0),
            'status' => $this->integer()->defaultValue(1),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        // creates index for column `insurance_product_id`
        $this->createIndex(
            '{{%idx-insurance_product_item-insurance_product_id}}',
            '{{%insurance_product_item}}',
            'insurance_product_id'
        );

        // add foreign key for table `{{%insurance_product}}`
        $this->addForeignKey(
            '{{%fk-insurance_product_item-insurance_product_id}}',
            '{{%insurance_product_item}}',
            'insurance_product_id',
            '{{%insurance_product}}',
            'id',
            'CASCADE'
        );

        // creates index for column `parent_id`
        $this->createIndex(
            '{{%idx-insurance_product_item-parent_id}}',
            '{{%insurance_product_item}}',
            'parent_id'
        );

        // add foreign key for table `{{%insurance_product_item}}`
        $this->addForeignKey(
            '{{%fk-insurance_product_item-parent_id}}',
            '{{%insurance_product_item}}',
            'parent_id',
            '{{%insurance_product_item}}',
            'id',
            'CASCADE'
        );
        $this->createTable('insurance_product_to_legal_type', [
            'product_id' => $this->integer()->notNull(),
            'legal_type_id' => $this->integer()->notNull(),
        ]);


        $this->addPrimaryKey('pk-insurance_product_to_legal_type', 'insurance_product_to_legal_type', ['product_id', 'legal_type_id']);
        $this->createIndex('idx-insurance_product_to_legal_type-product_id', 'insurance_product_to_legal_type', 'product_id');
        $this->createIndex('idx-insurance_product_to_legal_type-legal_type_id', 'insurance_product_to_legal_type', 'legal_type_id');
        $this->addForeignKey('fk-insurance_product_to_legal_type-product_id', 'insurance_product_to_legal_type', 'product_id', 'insurance_product', 'id', 'CASCADE', 'RESTRICT');
        $this->addForeignKey('fk-insurance_product_to_legal_type-legal_type_id', 'insurance_product_to_legal_type', 'legal_type_id', 'handbook_legal_type', 'id', 'CASCADE', 'RESTRICT');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // drops foreign key for table `{{%insurance_product}}`
        $this->dropForeignKey(
            '{{%fk-insurance_product_item-insurance_product_id}}',
            '{{%insurance_product_item}}'
        );

        // drops index for column `insurance_product_id`
        $this->dropIndex(
            '{{%idx-insurance_product_item-insurance_product_id}}',
            '{{%insurance_product_item}}'
        );

        // drops foreign key for table `{{%insurance_product_item}}`
        $this->dropForeignKey(
            '{{%fk-insurance_product_item-parent_id}}',
            '{{%insurance_product_item}}'
        );

        // drops index for column `parent_id`
        $this->dropIndex(
            '{{%idx-insurance_product_item-parent_id}}',
            '{{%insurance_product_item}}'
        );

        $this->dropTable('{{%insurance_product_item}}');
    }
}
