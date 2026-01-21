<?php

namespace app\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\Variable;

/**
 * VariableSearch represents the model behind the search form of `app\models\Variable`.
 */
class VariableSearch extends Variable
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'status', 'is_required', 'is_system', 'is_encrypted', 'show_in_settings', 'show_in_admin', 'sort_order'], 'integer'],
            [['variable_key', 'entity_type', 'data_type', 'name', 'variable_group', 'description'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = Variable::find();

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => [
                    'entity_type' => SORT_ASC,
                    'variable_group' => SORT_ASC,
                    'sort_order' => SORT_ASC,
                ],
            ],
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            '{{%variable}}.id' => $this->id,
            '{{%variable}}.status' => $this->status,
            '{{%variable}}.entity_type' => $this->entity_type,
            '{{%variable}}.data_type' => $this->data_type,
            '{{%variable}}.variable_group' => $this->variable_group,
            '{{%variable}}.is_required' => $this->is_required,
            '{{%variable}}.is_system' => $this->is_system,
            '{{%variable}}.is_encrypted' => $this->is_encrypted,
            '{{%variable}}.show_in_settings' => $this->show_in_settings,
            '{{%variable}}.show_in_admin' => $this->show_in_admin,
        ]);

        $query->andFilterWhere(['like', '{{%variable}}.variable_key', $this->variable_key])
            ->andFilterWhere(['like', '{{%variable}}.name', $this->name])
            ->andFilterWhere(['like', '{{%variable}}.description', $this->description]);

        return $dataProvider;
    }
}
