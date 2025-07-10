<?php

use yii\db\Migration;

class m250710_120001_remove_curator_user_permissions extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // Define permissions to remove from curator
        $permissionsToRemove = [
            '/user/user/index',
            '/user/user/view',
            '/user/user/create',
            '/user/user/update',
            '/user/user/delete'
        ];

        // Remove each permission from accessCurator role
        foreach ($permissionsToRemove as $permission) {
            // Check if the auth_item_child relationship exists
            $exists = $this->db->createCommand(
                'SELECT COUNT(*) FROM {{%auth_item_child}} WHERE parent = :parent AND child = :child'
            )->bindValues([
                ':parent' => 'accessCurator',
                ':child' => $permission
            ])->queryScalar();

            if ($exists > 0) {
                // Remove the relationship
                $this->delete('{{%auth_item_child}}', [
                    'parent' => 'accessCurator',
                    'child' => $permission
                ]);

                echo "Removed permission: {$permission} from accessCurator\n";
            } else {
                echo "Permission {$permission} not found for accessCurator\n";
            }
        }

        echo "Successfully removed user management permissions from accessCurator role\n";
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Define permissions to restore
        $permissionsToRestore = [
            '/user/user/index',
            '/user/user/view',
            '/user/user/create',
            '/user/user/update',
            '/user/user/delete'
        ];

        // Add each permission back to accessCurator role
        foreach ($permissionsToRestore as $permission) {
            // Check if the auth_item exists
            $itemExists = $this->db->createCommand(
                'SELECT COUNT(*) FROM {{%auth_item}} WHERE name = :name'
            )->bindValues([':name' => $permission])->queryScalar();

            if ($itemExists > 0) {
                // Check if relationship already exists
                $relationExists = $this->db->createCommand(
                    'SELECT COUNT(*) FROM {{%auth_item_child}} WHERE parent = :parent AND child = :child'
                )->bindValues([
                    ':parent' => 'accessCurator',
                    ':child' => $permission
                ])->queryScalar();

                if ($relationExists == 0) {
                    // Restore the relationship
                    $this->insert('{{%auth_item_child}}', [
                        'parent' => 'accessCurator',
                        'child' => $permission
                    ]);

                    echo "Restored permission: {$permission} to accessCurator\n";
                }
            } else {
                echo "Warning: Permission {$permission} does not exist in auth_item table\n";
            }
        }

        echo "Successfully restored user management permissions to accessCurator role\n";
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250710_120001_remove_curator_user_permissions cannot be reverted.\n";

        return false;
    }
    */
}
