<?php

namespace backend\modules\user\models;

use common\models\User;
use yii\db\ActiveRecord;

class UserFiles extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'user_files';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['user_id', 'file_name', 'file_path'], 'required'],
            [['user_id'], 'integer'],
            [['uploaded_at'], 'safe'],
            [['file_name', 'file_path'], 'string', 'max' => 255],
            [['user_id'], 'exist', 'skipOnError' => true,
                'targetClass' => User::class,
                'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'user_id' => 'Foydalanuvchi',
            'file_name' => 'Fayl nomi',
            'file_path' => 'Fayl yo‘li',
            'uploaded_at' => 'Yuklangan vaqt',
        ];
    }

    /**
     * Gets query for [[User]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}