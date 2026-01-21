<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * ContentTagRelation model for content-tag many-to-many relationship
 *
 * @property int $content_id
 * @property int $tag_id
 *
 * @property Content $content
 * @property ContentTag $tag
 */
class ContentTagRelation extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%content_tag_relation}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['content_id', 'tag_id'], 'required'],
            [['content_id', 'tag_id'], 'integer'],
            [['content_id', 'tag_id'], 'unique', 'targetAttribute' => ['content_id', 'tag_id']],
            [['content_id'], 'exist', 'skipOnError' => true, 'targetClass' => Content::class, 'targetAttribute' => ['content_id' => 'id']],
            [['tag_id'], 'exist', 'skipOnError' => true, 'targetClass' => ContentTag::class, 'targetAttribute' => ['tag_id' => 'id']],
        ];
    }

    /**
     * Gets query for [[Content]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getContent()
    {
        return $this->hasOne(Content::class, ['id' => 'content_id']);
    }

    /**
     * Gets query for [[Tag]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTag()
    {
        return $this->hasOne(ContentTag::class, ['id' => 'tag_id']);
    }
}
