<?php

namespace app\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\Content;

/**
 * ContentSearch represents the model behind the search form for Content.
 */
class ContentSearch extends Content
{
    /**
     * Additional search property for author username
     */
    public $authorUsername;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'content_type_id', 'category_id', 'author_id', 'is_featured'], 'integer'],
            [['title', 'slug', 'status', 'authorUsername'], 'safe'],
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
        $query = Content::find()
            ->with(['contentType', 'category', 'author'])
            ->where(['{{%content}}.deleted_at' => null]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['id' => SORT_DESC],
                'attributes' => [
                    'id',
                    'title',
                    'status',
                    'is_featured',
                    'published_at',
                    'created_at',
                    'view_count',
                    'authorUsername' => [
                        'asc' => ['{{%user}}.username' => SORT_ASC],
                        'desc' => ['{{%user}}.username' => SORT_DESC],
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
            '{{%content}}.id' => $this->id,
            '{{%content}}.content_type_id' => $this->content_type_id,
            '{{%content}}.category_id' => $this->category_id,
            '{{%content}}.author_id' => $this->author_id,
            '{{%content}}.is_featured' => $this->is_featured,
            '{{%content}}.status' => $this->status,
        ]);

        $query->andFilterWhere(['like', '{{%content}}.title', $this->title]);
        $query->andFilterWhere(['like', '{{%content}}.slug', $this->slug]);

        // Filter by author username
        if (!empty($this->authorUsername)) {
            $query->joinWith('author');
            $query->andFilterWhere(['like', '{{%user}}.username', $this->authorUsername]);
        }

        return $dataProvider;
    }
}
