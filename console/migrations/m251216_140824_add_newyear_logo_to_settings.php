<?php

use yii\db\Migration;

class m251216_140824_add_newyear_logo_to_settings extends Migration
{
    /**
     * {@inheritdoc}
     */
        public function up()
        {
        $this->insert('settings', [
            'key' => 'new_year_logo',
            'label' => 'Logo',
            'value' => '/themes/v1/assets/images/logo/logo_new_year.png',
            'type' => 1,
            'required' => 1,
            'created_at' => time(),
            'updated_at' => time(),
        ]);
        }

    public function down()
    {
        $this->delete('settings', ['key' => 'new_year_logo']);
    }

}
