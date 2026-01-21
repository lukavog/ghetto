<?php

namespace app\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\ContentComment;

/**
 * ContentCommentSearch represents the model behind the search form for ContentComment.
 */
class ContentCommentSearch extends ContentComment
{
    /**
     * Additional search properties
     */
    public $contentTitle;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'content_id', 'user_id'], 'integer'],
            [['author_name', 'author_email', 'status', 'contentTitle'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied.
     *
     * @param array $params
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = ContentComment::find()
            ->with(['content', 'user'])
            ->where(['{{%content_comment}}.deleted_at' => null]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['created_at' => SORT_DESC],
                'attributes' => [
                    'id',
                    'author_name',
                    'status',
                    'created_at',
                    'contentTitle' => [
                        'asc' => ['{{%content}}.title' => SORT_ASC],
                        'desc' => ['{{%content}}.title' => SORT_DESC],
                    ],
                ],
            ],
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            return $dataProvider;
        }

        $query->andFilterWhere([
            '{{%content_comment}}.id' => $this->id,
            '{{%content_comment}}.content_id' => $this->content_id,
            '{{%content_comment}}.user_id' => $this->user_id,
            '{{%content_comment}}.status' => $this->status,
        ]);

        $query->andFilterWhere(['like', '{{%content_comment}}.author_name', $this->author_name]);
        $query->andFilterWhere(['like', '{{%content_comment}}.author_email', $this->author_email]);

        // Filter by content title
        if (!empty($this->contentTitle)) {
            $query->joinWith('content');
            $query->andFilterWhere(['like', '{{%content}}.title', $this->contentTitle]);
        }

        return $dataProvider;
    }
}
