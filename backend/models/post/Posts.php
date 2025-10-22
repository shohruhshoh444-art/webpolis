<?php

namespace backend\models\post;

use backend\behaviors\TranslateDatabaseBehavior;
use common\components\behaviors\AuthorBehavior;
use common\models\User;
use Yii;
use yii\helpers\Url;
use yii\db\ActiveRecord;
use backend\behaviors\SlugBehavior;
use yii\behaviors\TimestampBehavior;
use backend\behaviors\MetaTitleBehavior;
use common\components\Utils;
use Exception;
use himiklab\sitemap\behaviors\SitemapBehavior;
use SebastianBergmann\CodeCoverage\Util;
use yii\imagine\Image;

/**
 * This is the model class for table "posts".
 *
 * @property integer $id
 * @property integer $category_id
 * @property string $slug
 * @property string $title
 * @property string $image
 * @property string $summary
 * @property string $body
 * @property string $icon
 * @property string $svg_code
 * @property string $file
 * @property string $url
 * @property string $source_link
 * @property int $published_date
 * @property string $address
 * @property string $work_position
 * @property string $work_phone
 * @property string $work_email
 * @property string $work_telegram
 * @property string $work_days
 * @property string $work_time
 * @property float $latitude
 * @property float $longitude
 * @property string $type
 * @property string $meta_title
 * @property string $meta_keywords
 * @property string $meta_description
 * @property integer $views
 * @property integer $status
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int|null $deleted_by
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property bool|null $send_sms
 * @property bool|null $send_telegram
 * @property string $category_key
 *
 * @property User $createdBy
 * @property User $deletedBy
 * @property User $updatedBy
 *
 * @property PostFile[] $postFiles
 * @property PostCategories $category
 * @property ProductToPost[] $productToPosts
 * @property ProductToPost[] $postRegions
 */
class Posts extends ActiveRecord
{
    const MAX_IMAGE_SIZE = 2; // MB

    // ⭐ KONKURS TURLARI CONSTANTLARI
    //    const CONTEST_TYPE_AGENT = 'agent';
    //    const CONTEST_TYPE_CURATOR = 'curator';
    //    const CONTEST_TYPE_ALL = 'all';

    public $category_key; // for validation

    public $uploaded_images;
    public $_images;
    public $deleted_images;
    public $sorted_images;
    public $regions;

    /**
     * @inheritdoc
     */
    public static function tableName()
    {
        return 'posts';
    }

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::className(),
            AuthorBehavior::className(),
            [
                'class' => SlugBehavior::className(),
                'attribute' => 'title'
            ],
            [
                'class' => MetaTitleBehavior::className(),
                'attribute' => 'title'
            ],
            [
                'class' => TranslateDatabaseBehavior::className(),
                'translateAttributes' => ['title', 'summary', 'body', 'address', 'file', 'work_position', 'work_days', 'work_time', 'meta_title', 'meta_keywords', 'meta_description'],
                'tableName' => static::tableName(),
            ],
            'sitemap' => [
                'class' => SitemapBehavior::className(),
                'scope' => function ($model) {
                    /** @var \yii\db\ActiveQuery $model */
                    $model->select(['slug', 'status', 'updated_at']);
                    $model->andWhere(['status' => self::STATUS_ACTIVE]);
                },
                'dataClosure' => function ($model) {
                    /** @var self $model */
                    return [
                        'loc' => Url::to(['/post/view', 'slug' => $model->slug], true),
                        'lastmod' => $model->updated_at,
                        'changefreq' => SitemapBehavior::CHANGEFREQ_DAILY,
                        'priority' => 0.8
                    ];
                }
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        $visible_field_in_types = (Yii::$app->user->can('administrator')) ? [] : Posts::_getVisibilityFields();

        return [
            [['category_id', 'slug', 'title',], 'required'],
            [['category_id', 'views', 'weight', 'status', 'created_at', 'updated_at'], 'integer'],
            [['summary', 'body', 'meta_description', 'svg_code'], 'string'],
            [['file', 'image',  'category_key', 'video_url'], 'safe'],
            [['url', 'source_link', 'published_date', 'end_date', 'address', 'work_position', 'work_phone', 'work_email', 'work_telegram', 'work_days', 'work_time', 'work_days', 'type',], 'string'],
            [['slug', 'title', 'image', 'meta_title', 'meta_keywords'], 'string', 'max' => 255],
            [['slug'], 'unique'],
            [['send_sms', 'send_telegram'], 'boolean'],
            [['latitude', 'longitude'], 'number'],
            [['views'], 'default', 'value' => 0],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['category_id'], 'exist', 'skipOnError' => true, 'targetClass' => PostCategories::className(), 'targetAttribute' => ['category_id' => 'id']],
            [['regions'], 'each', 'rule' => ['integer']],

            [['image'], 'required', 'when' => function ($model) use ($visible_field_in_types) {
                return (in_array($model->category_key, $visible_field_in_types['image']));
            }],
            [['file'], 'required', 'when' => function ($model) use ($visible_field_in_types) {
                return (in_array($model->category_key, $visible_field_in_types['file']));
            }],
            [['summary'], 'required', 'when' => function ($model) use ($visible_field_in_types) {
                return (in_array($model->category_key, $visible_field_in_types['summary']));
            }],
            [['body'], 'required', 'when' => function ($model) use ($visible_field_in_types) {
                return (in_array($model->category_key, $visible_field_in_types['body']));
            }],
            [['address'], 'required', 'when' => function ($model) use ($visible_field_in_types) {
                return (in_array($model->category_key, $visible_field_in_types['address']));
            }],
            [['latitude'], 'required', 'when' => function ($model) use ($visible_field_in_types) {
                return (in_array($model->category_key, $visible_field_in_types['latitude']));
            }],
            [['longitude'], 'required', 'when' => function ($model) use ($visible_field_in_types) {
                return (in_array($model->category_key, $visible_field_in_types['longitude']));
            }],
            [['work_days'], 'required', 'when' => function ($model) use ($visible_field_in_types) {
                return (in_array($model->category_key, $visible_field_in_types['work_days']));
            }],
            [['work_time'], 'required', 'when' => function ($model) use ($visible_field_in_types) {
                return (in_array($model->category_key, $visible_field_in_types['work_time']));
            }],
            [['work_phone'], 'required', 'when' => function ($model) use ($visible_field_in_types) {
                return (in_array($model->category_key, $visible_field_in_types['work_phone']));
            }],
            [['work_email'], 'required', 'when' => function ($model) use ($visible_field_in_types) {
                return (in_array($model->category_key, $visible_field_in_types['work_email']));
            }],
            [['work_telegram'], 'required', 'when' => function ($model) use ($visible_field_in_types) {
                return (in_array($model->category_key, $visible_field_in_types['work_telegram']));
            }],
            [['published_date'], 'required', 'when' => function ($model) use ($visible_field_in_types) {
                return in_array($model->category_key, $visible_field_in_types['published_date']);
            }],
            [['send_sms'], 'required', 'when' => function ($model) use ($visible_field_in_types) {
                return in_array($model->category_key, $visible_field_in_types['send_sms']);
            }],
            [['send_telegram'], 'required', 'when' => function ($model) use ($visible_field_in_types) {
                return in_array($model->category_key, $visible_field_in_types['send_telegram']);
            }],
            //            [['meta_title'], 'required', 'when' => function($model) use ($visible_field_in_types){
            //                return in_array($model->category_key,$visible_field_in_types['meta_title']);
            //            }],

            [['uploaded_images', 'deleted_images', 'sorted_images',], 'string'],
            //            [['_images'], 'file', 'skipOnEmpty' => false, 'extensions' => 'png, jpg, jpeg', 'maxFiles' => 6, 'maxSize' => self::MAX_IMAGE_SIZE*1024*1024],
            [['_images'], 'required', 'when' => function ($model) use ($visible_field_in_types) {
                return (in_array($model->category_key, $visible_field_in_types['images']));
            }],

            [['deleted_at'], 'safe'],
            [['created_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::className(), 'targetAttribute' => ['created_by' => 'id']],
            [['deleted_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::className(), 'targetAttribute' => ['deleted_by' => 'id']],
            [['updated_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::className(), 'targetAttribute' => ['updated_by' => 'id']],
            // Konkurs uchun majburiy fieldlar (konkurs kategoriyasida)
            [['published_date', 'end_date'], 'required', 'when' => function ($model) {
                return $model->category && $model->category->key === 'konkurs';
            }],
            // End date validation - boshlanish sanasidan keyin bo'lishi kerak
            [['end_date'], 'compare', 'compareAttribute' => 'published_date', 'operator' => '>', 'when' => function ($model) {
                return $model->category && $model->category->key === 'konkurs';
            }],
            //            [['contest_type'], 'string', 'max' => 20],
            //            [['contest_type'], 'validateContestType'],
            //            [['contest_type'], 'in', 'range' => self::getValidContestTypes()],
            //            [['contest_type'], 'required', 'when' => function($model) {
            //                return $model->category && $model->category->key === 'konkurs';
            //            }],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('model', 'ID'),
            'category_id' => Yii::t('model', 'Category'),
            'slug' => Yii::t('model', 'Slug'),
            'title' => Yii::t('model', 'Title'),
            'summary' => Yii::t('model', 'Summary'),
            'body' => Yii::t('model', 'Body'),
            'icon' => Yii::t('model', 'Icon'),
            'image' => Yii::t('model', 'Image'),
            'svg_code' => Yii::t('model', 'Svg Code'),
            'file' => Yii::t('model', 'File'),
            'url' => Yii::t('model', 'Url'),
            'source_link' => Yii::t('model', 'Source Link'),
            'published_date' => Yii::t('model', 'Published Date'),
            'end_date' => Yii::t('model', 'End Date'),
            'work_position' => Yii::t('model', 'Work Position'),
            'work_phone' => Yii::t('model', 'Work Phone'),
            'work_email' => Yii::t('model', 'Work Email'),
            'work_telegram' => Yii::t('model', 'Work Telegram'),
            'work_days' => Yii::t('model', 'Work Days'),
            'work_time' => Yii::t('model', 'Work Time'),
            'latitude' => Yii::t('model', 'Latitude'),
            'longitude' => Yii::t('model', 'Longitude'),
            'address' => Yii::t('model', 'Address'),
            'type' => Yii::t('model', 'Type'),
            'meta_title' => Yii::t('model', 'Meta Title'),
            'meta_keywords' => Yii::t('model', 'Meta Keywords'),
            'meta_description' => Yii::t('model', 'Meta Description'),
            'uploaded_images' => Yii::t('model', 'Images'),
            'views' => Yii::t('model', 'Views'),
            'weight' => Yii::t('model', 'Weight'),
            'status' => Yii::t('model', 'Status'),
            'created_at' => Yii::t('model', 'Created At'),
            'updated_at' => Yii::t('model', 'Updated At'),
            'send_sms' => Yii::t('model', 'Send Sms'),
            'send_telegram' => Yii::t('model', 'Send Telegram'),
            'regions' => Yii::t('model', 'Regions')
        ];
    }


    public function upload()
    {
        $data = [];
        foreach ($this->_images as $file) {
            $folder = '/post/images/';
            $directory = Yii::getAlias('@uploadsPath' . $folder);
            if (!is_dir($directory)) {
                \yii\helpers\FileHelper::createDirectory($directory);
            }

            $ext = pathinfo($file->name, PATHINFO_EXTENSION);
            $name = pathinfo($file->name, PATHINFO_FILENAME);
            $generateName = Yii::$app->security->generateRandomString() . ".{$ext}";
            $path = Yii::getAlias('@uploadsPath') . $folder . $generateName;
            if ($file->saveAs($path)) {
                $path = Yii::getAlias('@uploadsUrl') . $folder . $generateName;
                $data[] = [
                    'generate_name' => $generateName,
                    'name' => $name,
                    'path' => $path,
                ];
            }
        }

        return json_encode($data);
    }

    /**
     * @return false
     */
    public function beforeDelete()
    {
        if (!parent::beforeDelete()) {
            return false;
        }

        $this->status = self::STATUS_DELETED;
        $this->deleted_at = time();
        $this->deleted_by = Yii::$app->getUser()->getId();
        $this->save(false);

        return false;
    }
    /**
     * Gets query for [[CreatedBy]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::className(), ['id' => 'created_by']);
    }

    /**
     * Gets query for [[DeletedBy]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getDeletedBy()
    {
        return $this->hasOne(User::className(), ['id' => 'deleted_by']);
    }


    /**
     * Gets query for [[UpdatedBy]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUpdatedBy()
    {
        return $this->hasOne(User::className(), ['id' => 'updated_by']);
    }

    /**
     * Gets query for [[PostFiles]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPostFiles()
    {
        return $this->hasMany(PostFile::className(), ['post_id' => 'id']);
    }


    public function getPostCategory()
    {
        return $this->hasOne(PostCategories::class, ['id' => 'category_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getProductToPosts()
    {
        return $this->hasMany(ProductToPost::className(), ['post_id' => 'id']);
    }

    /**
     * Status
     */
    const STATUS_ACTIVE = 1;
    const STATUS_INACTIVE = 0;
    const STATUS_DELETED = -1;

    /**
     * @return bool
     */
    public function setStatusDeleted()
    {
        $this->status = self::STATUS_DELETED;
        return $this->save(false);
    }

    /**
     * Status Array
     * @param integer|null $status
     * @return array|string
     */
    public static function getStatusArray($status = null)
    {
        $array = [
            self::STATUS_INACTIVE => Yii::t('model', 'Inactive'),
            self::STATUS_ACTIVE => Yii::t('model', 'Active'),
        ];

        return $status === null ? $array : $array[$status];
    }

    /**
     * Status Name
     * @return string
     */
    public function getStatusName()
    {
        $array = [
            self::STATUS_ACTIVE => '<span class="text-bold text-green">' . self::getStatusArray(self::STATUS_ACTIVE) . '</span>',
            self::STATUS_INACTIVE => '<span class="text-bold text-red">' . self::getStatusArray(self::STATUS_INACTIVE) . '</span>',
        ];

        return isset($array[$this->status]) ? $array[$this->status] : $this->status;
    }

    /**
     * @return array
     */
    public static function _getVisibilityFields()
    {
        return [
            'image' => [
                PostCategories::KEY_HEAD,
                PostCategories::KEY_LICENSE,
                PostCategories::KEY_COMPANIES_SERVED,
                PostCategories::KEY_PRESS_CENTER,
                PostCategories::KEY_VACANCY,
                PostCategories::KEY_CLIENTS,
                PostCategories::KEY_PARTNERS,
                PostCategories::KEY_INFORMER,
                PostCategories::KEY_KONKURS,
            ],
            'slug' => [
                PostCategories::KEY_PRESS_CENTER,
                PostCategories::KEY_TENDERS,
                PostCategories::KEY_VACANCY,
                PostCategories::KEY_GALLERY,
            ],
            'summary' => [
                PostCategories::KEY_HEAD,
                PostCategories::KEY_WHY_CHOOSE_US,
                PostCategories::KEY_COMPANIES_SERVED,
                PostCategories::KEY_PRESS_CENTER,
                PostCategories::KEY_VACANCY,
                PostCategories::KEY_GALLERY,
                PostCategories::KEY_FAQ,
                PostCategories::KEY_INFORMER,
                PostCategories::KEY_LICENSE,
            ],
            'body' => [
                PostCategories::KEY_PRESS_CENTER,
                PostCategories::KEY_COMPANIES_SERVED,
                PostCategories::KEY_VACANCY,
                PostCategories::KEY_INFORMER,
                PostCategories::KEY_HOW_SERVICE,
                PostCategories::KEY_KONKURS,
            ],
            'icon' => [],
            'title' => [
                PostCategories::KEY_KONKURS,
            ],
            'svg_code' => [],
            'file' => [
                PostCategories::KEY_FILES,
            ],
            'video_url' => [
                PostCategories::KEY_VIDEO_FOR_AGENT,
                PostCategories::KEY_FILES,
            ],
            'send_sms' => [
                PostCategories::KEY_ANNOUNCEMENT
            ],
            'send_telegram' => [
                PostCategories::KEY_ANNOUNCEMENT
            ],
            'url' => [],
            'source_link' => [],
            'published_date' => [
                PostCategories::KEY_FILES,
                PostCategories::KEY_KONKURS, // ← BU QATOR QO'SHILADI
                PostCategories::KEY_ANNOUNCEMENT,
                PostCategories::KEY_VIDEO_FOR_AGENT,
            ],
            'address' => [
                PostCategories::KEY_BRANCHES,
            ],
            'regions' => [
                PostCategories::KEY_ANNOUNCEMENT,
                PostCategories::KEY_KONKURS, // ← BU QATOR QO'SHILADI
            ],
            'work_position' => [
                PostCategories::KEY_HEAD,
            ],
            'work_phone' => [
                PostCategories::KEY_HEAD,
                PostCategories::KEY_BRANCHES,
            ],
            'work_email' => [
                PostCategories::KEY_HEAD,
            ],
            'work_telegram' => [
                //                PostCategories::KEY_HEAD,
            ],
            'work_days' => [
                PostCategories::KEY_HEAD,
                //                PostCategories::KEY_BRANCHES,
            ],
            'work_time' => [
                //                PostCategories::KEY_BRANCHES,
            ],
            'latitude' => [
                //                PostCategories::KEY_BRANCHES,
            ],
            'longitude' => [
                //                PostCategories::KEY_BRANCHES,
            ],
            'type' => [
                PostCategories::KEY_TENDERS,
            ],
            'meta_title' => [
                //                PostCategories::KEY_PRESS_CENTER,
                //                PostCategories::KEY_VACANCY,
                //                PostCategories::KEY_GALLERY,
            ],
            'views' => [],
            'weight' => [],
            'status' => [],
            'files' => [
                PostCategories::KEY_GALLERY,
                PostCategories::KEY_FILES,
                PostCategories::KEY_KONKURS,
            ],
            'images' => [
                PostCategories::KEY_GALLERY,
            ],
            'created_at' => [
                PostCategories::KEY_HEAD,
                PostCategories::KEY_PRESS_CENTER,
                PostCategories::KEY_VACANCY,
                PostCategories::KEY_FILES,
                PostCategories::KEY_VACANCY,
                PostCategories::KEY_BRANCHES,
                PostCategories::KEY_PARTNERS,
                PostCategories::KEY_CLIENTS,
                PostCategories::KEY_FAQ,
            ],
            'updated_at' => [],
            'end_date' => [
                PostCategories::KEY_FILES,
                PostCategories::KEY_KONKURS, // ← BU QATOR QO'SHILADI
                PostCategories::KEY_ANNOUNCEMENT,
                PostCategories::KEY_VIDEO_FOR_AGENT,
            ],
        ];
    }


    /**
     * Default Image Url
     * @return string
     */
    public function getDefaultImageUrl()
    {
        return isset($this->postFiles[0]) ? $this->postFiles[0]->path : '';
    }

    /**
     * @inheritdoc
     */
    public function beforeSave($insert)
    {
        return parent::beforeSave($insert);
    }



    /**
     * @inheritdoc
     */
    //    public function afterSave($insert, $changedAttributes)
    //    {
    //        parent::afterSave($insert, $changedAttributes);
    //
    //        if (!empty($uploadedImages = json_decode($this->uploaded_images))) {
    //            if (empty($position = PostFile::find()->where(['post_id' => $this->id])->max('position'))) $position = 0;
    //            foreach ($uploadedImages as $file) {
    //                $image = new PostFile();
    //                $image->post_id = $this->id;
    //                $image->generate_name = $file->generate_name;
    //                $image->name = $file->name;
    //                $image->path = $file->path;
    //                $image->position = $position;
    //                $image->save();
    //                $position++;
    //            }
    //        }
    //
    //        if (!empty($deletedImages = json_decode($this->deleted_images))) {
    //            foreach ($deletedImages as $generate_name) {
    //                if (!empty($image = PostFile::findOne(['generate_name' => $generate_name]))) {
    //                    $basePath = str_replace("backend", "", Yii::$app->basePath);
    //                    if ($image->delete()) unlink($basePath . $image->path);
    //                }
    //            }
    //        }
    //
    //        if (!empty($sortedImages = json_decode($this->sorted_images))) {
    //            $position = 0;
    //            foreach ($sortedImages as $item) {
    //                if (!empty($image = PostFile::findOne(['generate_name' => $item->key]))) {
    //                    $image->position = $position;
    //                    $image->save();
    //                    $position++;
    //                }
    //            }
    //        }
    //    }

    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        if ($insert && !empty($this->category) && $this->category->key == PostCategories::KEY_ANNOUNCEMENT) {
            if ($this->send_sms) {
                Yii::$app->queue->push(new \console\jobs\SendAnnouncementSmsJob([
                    'postId' => $this->id,
                    'sendSms' => $this->send_sms
                ]));
            }


            if ($this->send_telegram) {
                Utils::createTelegramAnnouncementJob($this->id);
            }
        }

        // ✅ TO'G'RILANGAN - Upload qilingan rasmlar
        // 1. Yangi rasmlar
        if (!empty($uploadedImages = json_decode($this->uploaded_images))) {
            foreach ($uploadedImages as $file) {
                $image = new PostFile();
                $image->post_id = $this->id;
                $image->generate_name = $file->generate_name;
                $image->name = $file->name;
                $image->path = $file->path;
                $image->position = isset($file->position) ? $file->position : 1;
                $image->save();
            }
        }

        // 2. O'chirilgan rasmlar
        if (!empty($deletedImages = json_decode($this->deleted_images))) {
            foreach ($deletedImages as $generate_name) {
                if ($image = PostFile::findOne(['generate_name' => $generate_name])) {
                    $basePath = str_replace("backend", "", Yii::$app->basePath);
                    if ($image->delete()) unlink($basePath . $image->path);
                }
            }
        }

        // 3. ✅ TO'G'RILANGAN - Sorted rasmlar (1 dan boshlash)
        if (!empty($sortedImages = json_decode($this->sorted_images))) {
            $position = 1; // ← BU ASOSIY FIX!
            foreach ($sortedImages as $item) {
                if ($image = PostFile::findOne(['generate_name' => $item->key])) {
                    $image->position = $position;
                    $image->save();
                    $position++;
                }
            }
        }

        // 4. ✅ SIMPLE - Gap'larni to'ldirish
        $this->fixPositions();
    }

    // ✅ SIMPLE helper method
    private function fixPositions()
    {
        $images = PostFile::find()
            ->where(['post_id' => $this->id])
            ->orderBy(['position' => SORT_ASC])
            ->all();

        $position = 1;
        foreach ($images as $image) {
            if ($image->position != $position) {
                $image->position = $position;
                $image->save(false);
            }
            $position++;
        }
    }
    // ========== KONKURS METHODLARI (MAVJUD FIELDLAR BILAN) ==========

    /**
     * Konkurs faolmi?
     *
     */
    public function isContestActive()
    {
        if (!$this->isContest()) {
            return false;
        }

        $now = time();
        $start = $this->published_date ? strtotime($this->published_date) : 0;
        $end = $this->end_date ? strtotime($this->end_date) : 0;

        return $this->status === self::STATUS_ACTIVE &&
            $start <= $now &&
            $now <= $end;
    }

    /**
     * Konkurs tugaganmi?
     */
    public function isContestFinished()
    {
        if (!$this->isContest()) {
            return false;
        }

        $now = time();
        $end = $this->end_date ? strtotime($this->end_date) : 0;

        return $end > 0 && $now > $end;
    }

    /**
     * ✅ YANGI: Konkurs hali boshlanmaganmi?
     * @return bool
     */
    public function isContestComing()
    {
        if (!$this->isContest()) {
            return false;
        }

        $now = time();
        $start = $this->published_date ? strtotime($this->published_date) : 0;

        return $this->status === self::STATUS_ACTIVE &&
            $start > 0 &&
            $now < $start;
    }

    /**
     * Konkurs g'oliblari bormi?
     */
    public function hasWinners()
    {
        return $this->getContestWinners()->count() > 0;
    }

    /**
     * Konkurs g'oliblari
     */
    public function getContestWinners()
    {
        return $this->hasMany(ContestWinner::class, ['post_id' => 'id']);
    }

    /**
     * G'olib belgilash
     * @param int $userId Agent ID
     * @param string $prizeText Sovrin tavsifi
     * @return bool
     */
    public function setWinner($userId, $prizeText = null)
    {
        if (!$this->isContest()) {
            return false;
        }

        $winner = ContestWinner::setWinner($this->id, $userId, $prizeText);
        return $winner !== false;
    }

    /**
     * G'olibni o'chirish
     * @param int $userId Agent ID
     * @return bool
     */
    public function removeWinner($userId)
    {
        if (!$this->isContest()) {
            return false;
        }

        $winner = ContestWinner::findOne(['post_id' => $this->id, 'user_id' => $userId]);
        return $winner ? $winner->delete() : false;
    }

    /**
     * Konkurs ma'lumotlarini array shaklida qaytarish
     */
    public function getContestInfo()
    {
        if (!$this->isContest()) {
            return null;
        }

        $winners = [];
        foreach ($this->contestWinners as $winner) {
            $winners[] = [
                'id' => $winner->id,
                'user_id' => $winner->user_id,
                'user' => $winner->user ? [
                    'id' => $winner->user->id,
                    'username' => $winner->user->username,
                    'full_name' => $winner->user->getFullName(),
                ] : null,
                'prize_text' => $winner->prize_text,
                'created_at' => $winner->created_at,
            ];
        }

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->body,
            'image' => $this->image,
            'start_date' => $this->published_date,
            'end_date' => $this->end_date,
            'status' => $this->status,
            'is_active' => $this->isContestActive(),
            'is_finished' => $this->isContestFinished(),
            'has_winners' => $this->hasWinners(),
            'winners' => $winners,
            'winners_count' => count($winners),
        ];
    }

    /**
     * Faol konkurslarni olish
     */
    public static function getActiveContests()
    {
        return self::find()
            ->joinWith('category')
            ->where(['post_categories.key' => 'konkurs'])
            ->andWhere(['posts.status' => self::STATUS_ACTIVE])
            ->andWhere(['<=', 'posts.published_date', date('Y-m-d H:i:s')])
            ->andWhere(['>=', 'posts.end_date', date('Y-m-d H:i:s')])
            ->orderBy(['posts.published_date' => SORT_DESC])
            ->all();
    }

    /**
     * Tugagan konkurslarni olish
     */
    public static function getFinishedContests()
    {
        return self::find()
            ->joinWith('category')
            ->where(['post_categories.key' => 'konkurs'])
            ->andWhere(['posts.status' => self::STATUS_ACTIVE])
            ->andWhere(['<', 'posts.end_date', date('Y-m-d H:i:s')])
            ->orderBy(['posts.end_date' => SORT_DESC])
            ->all();
    }

    /**
     * Agent yutuqlarini olish
     * @param int $userId Agent ID
     * @return array Contest info array
     */
    public static function getAgentContestWins($userId)
    {
        $winners = ContestWinner::getAgentWins($userId);
        $contests = [];

        foreach ($winners as $winner) {
            if ($winner->post && $winner->post->isContest()) {
                $contestInfo = $winner->post->getContestInfo();
                $contestInfo['my_prize'] = $winner->prize_text;
                $contestInfo['won_at'] = $winner->created_at;
                $contests[] = $contestInfo;
            }
        }

        return $contests;
    }

    //    /**
    //     * Database dan mavjud rollarni olish va contest types yaratish
    //     * @return array
    //     */
    //    public static function getContestTypeArray($type = null)
    //    {
    //        // Database dan mavjud rollarni olish
    //        $availableRoles = self::getAvailableRoles();
    //
    //        $array = [];
    //
    //        // Dynamic ravishda array yaratish
    //        if (in_array('agent', $availableRoles)) {
    //            $array['agent'] = 'Agentlar o\'rtasida';
    //        }
    //
    //        if (in_array('curator', $availableRoles)) {
    //            $array['curator'] = 'Kuratorlar o\'rtasida';
    //        }
    //
    //        // Agent va curator ikkalasi ham bor bo'lsa - "all" variant qo'shish
    //        if (in_array('agent', $availableRoles) && in_array('curator', $availableRoles)) {
    //            $array['all'] = 'Barcha ishtirokchilar (Agent + Kurator)';
    //        }
    //
    //        return $type === null ? $array : ($array[$type] ?? 'Noma\'lum');
    //    }
    /**
     * Database dan mavjud rollarni olish
     * @return array
     */
    public static function getAvailableRoles()
    {
        static $roles = null;

        if ($roles === null) {
            try {
                $roles = Yii::$app->db->createCommand(
                    "SELECT DISTINCT item_name FROM auth_assignment WHERE item_name IN ('agent', 'curator')"
                )->queryColumn();
            } catch (Exception $e) {
                // Fallback - agar database muammosi bo'lsa
                $roles = [];
            }
        }

        return $roles;
    }

    /**
     * Bu post konkursmi?
     * @return bool
     */
    public function isContest()
    {
        return $this->category && $this->category->key === 'konkurs';
    }

    /**
     * Konkurs kategoriyasiga tegishli relation
     */
    public function getCategory()
    {
        return $this->hasOne(PostCategories::class, ['id' => 'category_id']);
    }

    public function getPostRegions()
    {
        return $this->hasMany(PostRegions::class, ['post_id' => 'id']);
    }

    public function getRegionsList()
    {
        $name_field = 'name_' . _lang();

        return \yii\helpers\ArrayHelper::getColumn(
            $this->postRegions,
            function ($item) use ($name_field) {
                return $item->region->{$name_field} ?? null;
            }
        );
    }
}
