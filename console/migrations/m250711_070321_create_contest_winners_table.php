<?php

use yii\db\Migration;

/**
 * Complete audit trail system - EVERY action tracked forever
 * Admin qilgan har bir harakatni track qiladi: create, update, delete, restore
 */
class m250711_070321_create_contest_winners_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $tableOptions = ($this->db->driverName === 'mysql') ? 'CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE=InnoDB' : null;

        // ✅ 1. MAIN TABLE - Contest winners (current state)
        $this->createTable('{{%contest_winners}}', [
            'id' => $this->primaryKey(),
            'post_id' => $this->integer()->notNull()->comment('Konkurs post ID'),
            'user_id' => $this->integer()->notNull()->comment('G\'olib agent ID'),
            'prize_text' => $this->text()->null()->comment('Sovrin tavsifi'),
            'status' => $this->tinyInteger()->defaultValue(1)->comment('1=Faol, 0=O\'chirilgan'),
            'created_by' => $this->integer()->null()->comment('Kim yaratgan'),          // ✅ QO'SHILDI
            'updated_by' => $this->integer()->null()->comment('Kim yangilagan'),        // ✅ QO'SHILDI
            'created_at' => $this->integer()->null(),
            'updated_at' => $this->integer()->null(),
        ], $tableOptions);

        // ✅ 2. AUDIT LOG TABLE - HAR BIR ACTION track qilinadi
        $this->createTable('{{%contest_winners_audit}}', [
            'id' => $this->primaryKey(),

            // ✅ LINKED DATA
            'winner_id' => $this->integer()->null()->comment('Contest winner ID (agar o\'chirilsa null)'),
            'post_id' => $this->integer()->notNull()->comment('Konkurs post ID'),
            'user_id' => $this->integer()->notNull()->comment('Agent ID'),

            // ✅ ACTION DETAILS - HAR BIR HARAKAT
            'action' => $this->string(20)->notNull()->comment('create, update, delete, restore'),
            'action_by' => $this->bigInteger()->notNull()->comment('Kim qilgan (Admin/Moderator ID)'),
            'action_at' => $this->integer()->notNull()->comment('Qachon qilingan'),
            'action_reason' => $this->text()->null()->comment('Nima uchun qilingan (sabab)'),

            // ✅ BEFORE/AFTER STATE - O'zgarishlarni track qilish
            'old_data' => $this->json()->null()->comment('Avvalgi holat (JSON)'),
            'new_data' => $this->json()->null()->comment('Yangi holat (JSON)'),

            // ✅ SYSTEM INFO - Technical details
            'ip_address' => $this->string(45)->null()->comment('IP address'),
            'user_agent' => $this->text()->null()->comment('Browser info'),
            'session_id' => $this->string(255)->null()->comment('Session ID'),

        ], $tableOptions);

        // ✅ 3. PERFORMANCE INDEXES - Main table
        $this->createIndex('idx-contest_winners-post_id', '{{%contest_winners}}', 'post_id');
        $this->createIndex('idx-contest_winners-user_id', '{{%contest_winners}}', 'user_id');
        $this->createIndex('idx-contest_winners-status', '{{%contest_winners}}', 'status');
        $this->createIndex('idx-contest_winners-active', '{{%contest_winners}}', ['post_id', 'status']);

        // ✅ 4. AUDIT INDEXES - Tez search uchun
        $this->createIndex('idx-audit-winner_id', '{{%contest_winners_audit}}', 'winner_id');
        $this->createIndex('idx-audit-post_id', '{{%contest_winners_audit}}', 'post_id');
        $this->createIndex('idx-audit-user_id', '{{%contest_winners_audit}}', 'user_id');
        $this->createIndex('idx-audit-action', '{{%contest_winners_audit}}', 'action');
        $this->createIndex('idx-audit-action_by', '{{%contest_winners_audit}}', 'action_by');
        $this->createIndex('idx-audit-action_at', '{{%contest_winners_audit}}', 'action_at');

        // ✅ COMPOSITE INDEXES - Complex queries uchun
        $this->createIndex('idx-audit-timeline', '{{%contest_winners_audit}}', ['post_id', 'action_at']); // Timeline
        $this->createIndex('idx-audit-admin_actions', '{{%contest_winners_audit}}', ['action_by', 'action', 'action_at']); // Admin faoliyati
        $this->createIndex('idx-audit-agent_history', '{{%contest_winners_audit}}', ['user_id', 'action_at']); // Agent tarixi

        // ✅ 5. UNIQUE CONSTRAINTS
        $this->createIndex('idx-contest_winners-unique', '{{%contest_winners}}', ['post_id', 'user_id', 'status'], true);

        // ✅ 6. FOREIGN KEYS - Main table
        $this->addForeignKey('fk-contest_winners-post_id', '{{%contest_winners}}', 'post_id', '{{%posts}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-contest_winners-user_id', '{{%contest_winners}}', 'user_id', '{{%user}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-contest_winners-created_by', '{{%contest_winners}}', 'created_by', '{{%user}}', 'id', 'SET NULL');  // ✅ QO'SHILDI
        $this->addForeignKey('fk-contest_winners-updated_by', '{{%contest_winners}}', 'updated_by', '{{%user}}', 'id', 'SET NULL');  // ✅ QO'SHILDI

        // ✅ 7. AUDIT FOREIGN KEYS
        $this->addForeignKey('fk-audit-winner_id', '{{%contest_winners_audit}}', 'winner_id', '{{%contest_winners}}', 'id', 'SET NULL');
        $this->addForeignKey('fk-audit-post_id', '{{%contest_winners_audit}}', 'post_id', '{{%posts}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-audit-user_id', '{{%contest_winners_audit}}', 'user_id', '{{%user}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-audit-action_by', '{{%contest_winners_audit}}', 'action_by', '{{%user}}', 'id', 'CASCADE');

        // ✅ 8. KONKURS KATEGORIYASI
        $existingCategory = $this->db->createCommand("SELECT id FROM {{%post_categories}} WHERE key = 'konkurs'")->queryOne();
        if (!$existingCategory) {
            $this->insert('{{%post_categories}}', [
                'slug' => 'konkurs',
                'key' => 'konkurs',
                'name' => 'Konkurslar',
                'description' => 'Agent konkurslar va g\'oliblar - To\'liq audit trail bilan',
                'meta_title' => 'Konkurslar',
                'status' => 1,
                'created_at' => time(),
                'updated_at' => time(),
            ]);
            echo "✅ Konkurs kategoriyasi yaratildi!\n";
        }

        // ✅ 9. ADMIN MENU
        $konkursCategory = $this->db->createCommand("SELECT id FROM {{%post_categories}} WHERE key = 'konkurs'")->queryScalar();
        $adminMenu = $this->db->createCommand("SELECT id FROM {{%menus}} WHERE key = 'admin_menu'")->queryScalar();

        if ($adminMenu && $konkursCategory) {
            $existingMenuItem = $this->db->createCommand("SELECT id FROM {{%menu_items}} WHERE label = 'Konkurslar' AND menu_id = :menu_id")
                ->bindValue(':menu_id', $adminMenu)->queryScalar();

            if ($existingMenuItem) {
                $this->update('{{%menu_items}}', [
                    'url' => '/post/view?id=' . $konkursCategory,
                    'updated_at' => time(),
                ], ['id' => $existingMenuItem]);
            } else {
                $this->insert('{{%menu_items}}', [
                    'menu_id' => $adminMenu,
                    'parent_id' => null,
                    'label' => 'Konkurslar',
                    'url' => '/post/view?id=' . $konkursCategory,
                    'class' => 'fa fa-trophy',
                    'weight' => 50,
                    'status' => 1,
                    'created_at' => time(),
                    'updated_at' => time(),
                ]);
            }
        }

        echo "✅ Contest winners - FULL AUDIT TRAIL yaratildi!\n";
        echo "🔍 HAR BIR ACTION track qilinadi:\n";
        echo "   • Kim qildi (action_by)\n";
        echo "   • Qachon qildi (action_at)\n";
        echo "   • Nima qildi (action: create/update/delete/restore)\n";
        echo "   • Nima uchun qildi (action_reason)\n";
        echo "   • Qanday o'zgartirdi (old_data vs new_data)\n";
        echo "   • Qayerdan qildi (ip_address, user_agent)\n";
        echo "📊 COMPLETE FORENSIC AUDIT READY!\n";
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Cleanup in reverse order
        $konkursCategory = $this->db->createCommand("SELECT id FROM {{%post_categories}} WHERE key = 'konkurs'")->queryScalar();
        if ($konkursCategory) {
            $this->delete('{{%menu_items}}', ['url' => '/post/view?id=' . $konkursCategory]);
        }

        // Audit foreign keys
        $this->dropForeignKey('fk-audit-action_by', '{{%contest_winners_audit}}');
        $this->dropForeignKey('fk-audit-user_id', '{{%contest_winners_audit}}');
        $this->dropForeignKey('fk-audit-post_id', '{{%contest_winners_audit}}');
        $this->dropForeignKey('fk-audit-winner_id', '{{%contest_winners_audit}}');

        // Main foreign keys
//        $this->dropForeignKey('fk-contest_winners-updated_by', '{{%contest_winners}}');  // ✅ QO'SHILDI
//        $this->dropForeignKey('fk-contest_winners-created_by', '{{%contest_winners}}');  // ✅ QO'SHILDI
        $this->dropForeignKey('fk-contest_winners-user_id', '{{%contest_winners}}');
        $this->dropForeignKey('fk-contest_winners-post_id', '{{%contest_winners}}');

        // Audit indexes
        $this->dropIndex('idx-audit-agent_history', '{{%contest_winners_audit}}');
        $this->dropIndex('idx-audit-admin_actions', '{{%contest_winners_audit}}');
        $this->dropIndex('idx-audit-timeline', '{{%contest_winners_audit}}');
        $this->dropIndex('idx-audit-action_at', '{{%contest_winners_audit}}');
        $this->dropIndex('idx-audit-action_by', '{{%contest_winners_audit}}');
        $this->dropIndex('idx-audit-action', '{{%contest_winners_audit}}');
        $this->dropIndex('idx-audit-user_id', '{{%contest_winners_audit}}');
        $this->dropIndex('idx-audit-post_id', '{{%contest_winners_audit}}');
        $this->dropIndex('idx-audit-winner_id', '{{%contest_winners_audit}}');

        // Main indexes
        $this->dropIndex('idx-contest_winners-active', '{{%contest_winners}}');
        $this->dropIndex('idx-contest_winners-status', '{{%contest_winners}}');
        $this->dropIndex('idx-contest_winners-unique', '{{%contest_winners}}');
        $this->dropIndex('idx-contest_winners-user_id', '{{%contest_winners}}');
        $this->dropIndex('idx-contest_winners-post_id', '{{%contest_winners}}');

        // Tables
        $this->dropTable('{{%contest_winners_audit}}');
        $this->dropTable('{{%contest_winners}}');
        $this->delete('{{%post_categories}}', ['key' => 'konkurs']);

        echo "🗑️ Full audit trail system o'chirildi!\n";
    }
}