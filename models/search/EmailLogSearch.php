<?php

namespace app\models\search;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\EmailLog;

/**
 * EmailLogSearch represents the model behind the search form of `app\models\EmailLog`.
 */
class EmailLogSearch extends EmailLog
{
    /**
     * @var string Date range filter
     */
    public $dateRange;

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
            [['id', 'user_id', 'status', 'open_count', 'click_count'], 'integer'],
            [['tracking_id', 'template_key', 'recipient_email', 'recipient_name', 'subject', 'dateRange', 'date_from', 'date_to'], 'safe'],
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
     *
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = EmailLog::find();

        // Join with user table
        $query->joinWith(['user']);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => [
                    'created_at' => SORT_DESC,
                ],
            ],
            'pagination' => [
                'pageSize' => Yii::$app->params['email']['admin']['perPage'] ?? 50,
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            return $dataProvider;
        }

        // Grid filtering conditions
        $query->andFilterWhere([
            'email_log.id' => $this->id,
            'email_log.user_id' => $this->user_id,
            'email_log.status' => $this->status,
        ]);

        $query->andFilterWhere(['like', 'tracking_id', $this->tracking_id])
            ->andFilterWhere(['like', 'template_key', $this->template_key])
            ->andFilterWhere(['like', 'recipient_email', $this->recipient_email])
            ->andFilterWhere(['like', 'recipient_name', $this->recipient_name])
            ->andFilterWhere(['like', 'subject', $this->subject]);

        // Date range filter
        if (!empty($this->date_from)) {
            $query->andFilterWhere(['>=', 'email_log.created_at', strtotime($this->date_from)]);
        }
        if (!empty($this->date_to)) {
            $query->andFilterWhere(['<=', 'email_log.created_at', strtotime($this->date_to . ' 23:59:59')]);
        }

        return $dataProvider;
    }
}
