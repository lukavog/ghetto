<?php

namespace app\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\EmailCampaignList;

/**
 * EmailCampaignListSearch represents the model behind the search form for EmailCampaignList.
 */
class EmailCampaignListSearch extends EmailCampaignList
{
    /**
     * Additional search property for creator username
     */
    public $creatorUsername;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'organization_id', 'recipient_count', 'status', 'created_by'], 'integer'],
            [['name', 'description', 'creatorUsername'], 'safe'],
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
        $query = EmailCampaignList::find()
            ->with(['organization', 'createdBy'])
            ->where(['{{%email_campaign_list}}.status' => EmailCampaignList::STATUS_ACTIVE]);

        // Filter by organization
        if ($organizationId !== null) {
            $query->andWhere(['{{%email_campaign_list}}.organization_id' => $organizationId]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['id' => SORT_DESC],
                'attributes' => [
                    'id',
                    'name',
                    'recipient_count',
                    'last_synced_at',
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
            '{{%email_campaign_list}}.id' => $this->id,
            '{{%email_campaign_list}}.organization_id' => $this->organization_id,
            '{{%email_campaign_list}}.created_by' => $this->created_by,
        ]);

        $query->andFilterWhere(['like', '{{%email_campaign_list}}.name', $this->name]);
        $query->andFilterWhere(['like', '{{%email_campaign_list}}.description', $this->description]);

        // Filter by creator username
        if (!empty($this->creatorUsername)) {
            $query->joinWith('createdBy');
            $query->andFilterWhere(['like', '{{%user}}.username', $this->creatorUsername]);
        }

        return $dataProvider;
    }
}
