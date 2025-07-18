<?php

use yii\db\Migration;

class m250712_125239_add_audit_menu_item extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // ✅ Admin menu topish
        $adminMenu = $this->db->createCommand("SELECT id FROM {{%menus}} WHERE key = 'admin_menu'")->queryScalar();

        if (!$adminMenu) {
            echo "⚠️ Admin menu topilmadi!\n";
            return false;
        }

        // ✅ Eng yuqori weight topish (eng pastga qo'yish uchun)
        $maxWeight = $this->db->createCommand(
            "SELECT COALESCE(MAX(weight), 0) FROM {{%menu_items}} WHERE menu_id = :menu_id"
        )->bindValue(':menu_id', $adminMenu)->queryScalar();

        // ✅ Mavjud Audit menu item bormi tekshirish
        $existingAuditItem = $this->db->createCommand(
            "SELECT id FROM {{%menu_items}} WHERE label = 'Audit Trail' AND menu_id = :menu_id"
        )->bindValue(':menu_id', $adminMenu)->queryScalar();

        if ($existingAuditItem) {
            echo "ℹ️ 'Audit Trail' menu item allaqachon mavjud.\n";
            return true;
        }

        // ✅ Audit Trail menu item qo'shish
        $this->insert('{{%menu_items}}', [
            'menu_id' => $adminMenu,
            'parent_id' => null,
            'label' => 'Audit Trail',
            'url' => '/audit',
            'class' => 'fa fa-shield',  // Security/audit icon
            'weight' => $maxWeight + 10, // Eng pastga qo'yish
            'status' => 1,
            'created_at' => time(),
            'updated_at' => time(),
        ]);

        echo "✅ 'Audit Trail' menu item admin paneliga qo'shildi!\n";
        echo "🔍 URL: /audit\n";
        echo "🛡️ Icon: fa-shield\n";
        echo "📍 Position: Eng pastda (weight: " . ($maxWeight + 10) . ")\n";
        echo "🔒 Faqat administrator va admin'lar ko'ra oladi\n";

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // ✅ Audit Trail menu item o'chirish
        $deletedRows = $this->delete('{{%menu_items}}', [
            'label' => 'Audit Trail',
            'url' => '/audit'
        ]);

        if ($deletedRows > 0) {
            echo "🗑️ 'Audit Trail' menu item o'chirildi.\n";
        } else {
            echo "ℹ️ 'Audit Trail' menu item topilmadi.\n";
        }

        return true;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250712_125239_add_audit_menu_item cannot be reverted.\n";

        return false;
    }
    */
}
