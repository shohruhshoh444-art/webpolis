<?php

namespace backend\models\post;

use backend\modules\handbook\models\HandbookFondRegion;
use Yii;

/**
 *
 * @var int $post_id
 * @var int $regions
 * @var mixed $post
 * @var mixed $region
 */
class PostRegions extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'post_regions';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['post_id', 'regions'], 'required'],
            [['post_id', 'regions'], 'integer'],
            [['post_id'], 'exist', 'skipOnError' => true, 'targetClass' => Posts::class, 'targetAttribute' => ['post_id' => 'id']],
            [['regions'], 'exist', 'skipOnError' => true, 'targetClass' => HandbookFondRegion::class, 'targetAttribute' => ['regions' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('model', 'ID'),
            'post_id' => Yii::t('model', 'Post'),
            'regions' => Yii::t('model', 'Region'),
        ];
    }

    /**
     * Gets query for [[Post]].
     */
    public function getPost()
    {
        return $this->hasOne(Posts::class, ['id' => 'post_id']);
    }

    /**
     * Gets query for [[Region]].
     */
    public function getRegion()
    {
        return $this->hasOne(HandbookFondRegion::class, ['id' => 'regions']);
    }
}