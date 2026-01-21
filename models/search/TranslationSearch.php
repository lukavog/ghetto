<?php

namespace app\models\search;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\Translation;

/**
 * TranslationSearch represents the model behind the search form for Translation.
 */
class TranslationSearch extends Translation
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id'], 'integer'],
            [['original_lang_code', 'target_lang_code', 'original_value', 'translated_value', 'method', 'target'], 'safe'],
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
        $query = Translation::find()
            ->where(['deleted_at' => null]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['id' => SORT_DESC],
            ],
            'pagination' => [
                'pageSize' => 50,
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            return $dataProvider;
        }

        $query->andFilterWhere([
            'id' => $this->id,
            'original_lang_code' => $this->original_lang_code,
            'target_lang_code' => $this->target_lang_code,
            'method' => $this->method,
            'target' => $this->target,
        ]);

        $query->andFilterWhere(['like', 'original_value', $this->original_value])
            ->andFilterWhere(['like', 'translated_value', $this->translated_value]);

        return $dataProvider;
    }
}
