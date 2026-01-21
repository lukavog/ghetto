<?php

namespace app\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\EmailCampaign;

/**
 * EmailCampaignSearch represents the model behind the search form for EmailCampaign.
 */
class EmailCampaignSearch extends EmailCampaign
{
    /**
     * Additional search property for creator username
     */
    public $creatorUsername;

    /**
     * Date range filter
     */
    public $dateFrom;
    public $dateTo;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'organization_id', 'created_by', 'total_recipients'], 'integer'],
            [['name', 'subject', 'type', 'status', 'creatorUsername', 'dateFrom', 'dateTo'], 'safe'],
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
     * @param int|null $organizationId Filter by organization (null for site-wide)
     * @return ActiveDataProvider
     */
    public function search($params, ?int $organizationId = null)
    {
        $query = EmailCampaign::find()
            ->with(['organization', 'createdBy'])
            ->where(['{{%email_campaign}}.deleted_at' => null]);

        // Filter by organization
        if ($organizationId !== null) {
            $query->andWhere(['{{%email_campaign}}.organization_id' => $organizationId]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['id' => SORT_DESC],
                'attributes' => [
                    'id',
                    'name',
                    'subject',
                    'type',
                    'status',
                    'total_recipients',
                    'sent_count',
                    'opened_count',
                    'scheduled_at',
                    'created_at',
                    'creatorUsername' => [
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
            '{{%email_campaign}}.id' => $this->id,
            '{{%email_campaign}}.organization_id' => $this->organization_id,
            '{{%email_campaign}}.created_by' => $this->created_by,
            '{{%email_campaign}}.type' => $this->type,
            '{{%email_campaign}}.status' => $this->status,
        ]);

        $query->andFilterWhere(['like', '{{%email_campaign}}.name', $this->name]);
        $query->andFilterWhere(['like', '{{%email_campaign}}.subject', $this->subject]);

        // Filter by creator username
        if (!empty($this->creatorUsername)) {
            $query->joinWith('createdBy');
            $query->andFilterWhere(['like', '{{%user}}.username', $this->creatorUsername]);
        }

        // Date range filter
        if (!empty($this->dateFrom)) {
            $query->andWhere(['>=', '{{%email_campaign}}.created_at', strtotime($this->dateFrom)]);
        }
        if (!empty($this->dateTo)) {
            $query->andWhere(['<=', '{{%email_campaign}}.created_at', strtotime($this->dateTo . ' 23:59:59')]);
        }

        return $dataProvider;
    }
}
