<?php

namespace app\models\search;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\ActivityLog;

/**
 * ActivityLogSearch represents the model behind the search form for ActivityLog.
 */
class ActivityLogSearch extends ActivityLog
{
    /**
     * @var string Date from filter
     */
    public $date_from;

    /**
     * @var string Date to filter
     */
    public $date_to;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'user_id'], 'integer'],
            [['action', 'entity_type', 'ip_address', 'date_from', 'date_to'], 'safe'],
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
        $query = ActivityLog::find()->with('user');

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['created_at' => SORT_DESC],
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
            'user_id' => $this->user_id,
        ]);

        $query->andFilterWhere(['like', 'action', $this->action])
            ->andFilterWhere(['like', 'entity_type', $this->entity_type])
            ->andFilterWhere(['like', 'ip_address', $this->ip_address]);

        // Date range filter
        if (!empty($this->date_from)) {
            $query->andWhere(['>=', 'created_at', strtotime($this->date_from)]);
        }
        if (!empty($this->date_to)) {
            $query->andWhere(['<=', 'created_at', strtotime($this->date_to . ' 23:59:59')]);
        }

        return $dataProvider;
    }
}
