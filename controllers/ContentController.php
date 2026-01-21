<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\data\ActiveDataProvider;
use yii\helpers\ArrayHelper;
use app\models\Content;
use app\models\ContentType;
use app\models\ContentCategory;
use app\models\ContentTag;
use app\models\ContentComment;
use app\models\ActivityLog;
use app\helpers\ContentHelper;
use app\helpers\SeoHelper;
use app\helpers\T;

/**
 * ContentController handles public content display
 */
class ContentController extends Controller
{
    /**
     * @var ContentType|null Current content type
     */
    protected $contentType;

    /**
     * {@inheritdoc}
     */
    public function beforeAction($action)
    {
        if (!ContentHelper::isEnabled()) {
            throw new NotFoundHttpException(T::t('Content feature is not enabled.'));
        }

        return parent::beforeAction($action);
    }

    /**
     * Content listing by type
     *
     * @param string $type Content type slug
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionIndex($type)
    {
        $this->contentType = $this->findContentType($type);

        $query = Content::published()
            ->andWhere(['content_type_id' => $this->contentType->id])
            ->orderBy(['published_at' => SORT_DESC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => ContentHelper::getConfig('pagination.pageSize', 12),
            ],
        ]);

        // SEO
        SeoHelper::setTitle($this->contentType->label);
        if ($this->contentType->description) {
            SeoHelper::setDescription($this->contentType->description);
        }

        return $this->render('index', [
            'contentType' => $this->contentType,
            'dataProvider' => $dataProvider,
            'categories' => $this->getCategories(),
            'tags' => $this->getPopularTags(),
        ]);
    }

    /**
     * View single content item
     *
     * @param string $type Content type slug
     * @param string $slug Content slug
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionView($type, $slug)
    {
        $this->contentType = $this->findContentType($type);
        $content = $this->findContent($slug);

        // Increment view count
        ContentHelper::incrementViewCount($content);

        // SEO
        SeoHelper::setTitle($content->meta_title ?: $content->title);
        if ($content->meta_description) {
            SeoHelper::setDescription($content->meta_description);
        } elseif ($content->excerpt) {
            SeoHelper::setDescription($content->excerpt);
        }
        if ($content->meta_keywords) {
            SeoHelper::setKeywords($content->meta_keywords);
        }

        // Open Graph enhancements
        SeoHelper::setOgType('article');
        if (!empty($content->featured_image)) {
            SeoHelper::setOgImage($content->getFeaturedImageUrl());
        }
        SeoHelper::setCanonical($content->getUrl(true));

        // Article-specific Open Graph tags
        SeoHelper::setArticlePublishedTime($content->published_at);
        SeoHelper::setArticleModifiedTime($content->updated_at);
        if ($content->author) {
            SeoHelper::setArticleAuthor($content->author->username);
        }
        if ($content->category) {
            SeoHelper::setArticleSection($content->category->name);
        }
        if ($content->tags) {
            $tagNames = ArrayHelper::getColumn($content->tags, 'name');
            SeoHelper::setArticleTags($tagNames);
        }

        // Get related content
        $related = ContentHelper::getRelated($content, 3);

        // Get comments if enabled
        $comments = [];
        $commentForm = null;
        if ($content->allow_comments && $this->contentType->commentsEnabled()) {
            $comments = $content->getApprovedComments()
                ->andWhere(['parent_id' => null])
                ->orderBy(['created_at' => SORT_ASC])
                ->all();

            $commentForm = new ContentComment();
            $commentForm->content_id = $content->id;
        }

        return $this->render('view', [
            'contentType' => $this->contentType,
            'content' => $content,
            'related' => $related,
            'comments' => $comments,
            'commentForm' => $commentForm,
        ]);
    }

    /**
     * Content listing by category
     *
     * @param string $type Content type slug
     * @param string $category Category slug
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionCategory($type, $category)
    {
        $this->contentType = $this->findContentType($type);
        $categoryModel = $this->findCategory($category);

        $query = Content::published()
            ->andWhere(['content_type_id' => $this->contentType->id])
            ->andWhere(['category_id' => $categoryModel->id])
            ->orderBy(['published_at' => SORT_DESC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => ContentHelper::getConfig('pagination.pageSize', 12),
            ],
        ]);

        // SEO
        SeoHelper::setTitle($categoryModel->name . ' - ' . $this->contentType->label);
        if ($categoryModel->description) {
            SeoHelper::setDescription($categoryModel->description);
        }

        return $this->render('category', [
            'contentType' => $this->contentType,
            'category' => $categoryModel,
            'dataProvider' => $dataProvider,
            'categories' => $this->getCategories(),
            'tags' => $this->getPopularTags(),
        ]);
    }

    /**
     * Content listing by tag
     *
     * @param string $type Content type slug
     * @param string $tag Tag slug
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionTag($type, $tag)
    {
        $this->contentType = $this->findContentType($type);
        $tagModel = $this->findTag($tag);

        $query = Content::published()
            ->innerJoin('{{%content_tag_relation}}', '{{%content}}.id = {{%content_tag_relation}}.content_id')
            ->andWhere(['{{%content_tag_relation}}.tag_id' => $tagModel->id])
            ->andWhere(['content_type_id' => $this->contentType->id])
            ->orderBy(['published_at' => SORT_DESC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => ContentHelper::getConfig('pagination.pageSize', 12),
            ],
        ]);

        // SEO
        SeoHelper::setTitle(T::t('Tag: {tag}', ['{tag}' => $tagModel->name]) . ' - ' . $this->contentType->label);

        return $this->render('tag', [
            'contentType' => $this->contentType,
            'tag' => $tagModel,
            'dataProvider' => $dataProvider,
            'categories' => $this->getCategories(),
            'tags' => $this->getPopularTags(),
        ]);
    }

    /**
     * Submit comment (AJAX)
     *
     * @return array
     */
    public function actionComment()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $model = new ContentComment();
        $model->load(Yii::$app->request->post());

        // Set user if logged in
        if (!Yii::$app->user->isGuest) {
            $model->user_id = Yii::$app->user->id;
        }

        // Set IP and user agent
        $model->ip_address = Yii::$app->request->userIP;
        $model->user_agent = Yii::$app->request->userAgent;

        // Check if user can comment
        if (!ContentHelper::canUserComment()) {
            return [
                'success' => false,
                'message' => T::t('You must be logged in to comment.'),
            ];
        }

        // Determine status based on moderation settings
        $isGuest = Yii::$app->user->isGuest;
        if (ContentHelper::shouldModerateComment($isGuest)) {
            $model->status = ContentComment::STATUS_PENDING;
        } else {
            $model->status = ContentComment::STATUS_APPROVED;
        }

        if ($model->save()) {
            // Log the comment activity
            ActivityLog::log('content.comment.create', [
                'entity_type' => 'ContentComment',
                'entity_id' => $model->id,
                'new_value' => [
                    'content_id' => $model->content_id,
                    'status' => $model->status,
                    'is_guest' => Yii::$app->user->isGuest,
                ],
            ]);

            $message = $model->status === ContentComment::STATUS_PENDING
                ? T::t('Your comment has been submitted and is awaiting moderation.')
                : T::t('Your comment has been posted.');

            return [
                'success' => true,
                'message' => $message,
                'status' => $model->status,
            ];
        }

        return [
            'success' => false,
            'message' => T::t('Failed to submit comment.'),
            'errors' => $model->errors,
        ];
    }

    /**
     * Find content type by slug
     *
     * @param string $slug
     * @return ContentType
     * @throws NotFoundHttpException
     */
    protected function findContentType($slug)
    {
        $type = ContentType::findBySlug($slug);

        if (!$type || !ContentHelper::isTypeEnabled($slug)) {
            throw new NotFoundHttpException(T::t('Content type not found.'));
        }

        return $type;
    }

    /**
     * Find content by slug
     *
     * @param string $slug
     * @return Content
     * @throws NotFoundHttpException
     */
    protected function findContent($slug)
    {
        $content = Content::published()
            ->andWhere(['slug' => $slug])
            ->andWhere(['content_type_id' => $this->contentType->id])
            ->one();

        if (!$content) {
            throw new NotFoundHttpException(T::t('Content not found.'));
        }

        return $content;
    }

    /**
     * Find category by slug
     *
     * @param string $slug
     * @return ContentCategory
     * @throws NotFoundHttpException
     */
    protected function findCategory($slug)
    {
        $category = ContentCategory::findBySlug($slug);

        if (!$category) {
            throw new NotFoundHttpException(T::t('Category not found.'));
        }

        return $category;
    }

    /**
     * Find tag by slug
     *
     * @param string $slug
     * @return ContentTag
     * @throws NotFoundHttpException
     */
    protected function findTag($slug)
    {
        $tag = ContentTag::findBySlug($slug);

        if (!$tag) {
            throw new NotFoundHttpException(T::t('Tag not found.'));
        }

        return $tag;
    }

    /**
     * Get categories for current content type
     *
     * @return ContentCategory[]
     */
    protected function getCategories()
    {
        return ContentCategory::active()
            ->andWhere([
                'or',
                ['content_type_id' => null],
                ['content_type_id' => $this->contentType->id],
            ])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])
            ->all();
    }

    /**
     * Get popular tags
     *
     * @param int $limit
     * @return ContentTag[]
     */
    protected function getPopularTags($limit = 20)
    {
        return ContentTag::find()
            ->orderBy(['usage_count' => SORT_DESC])
            ->limit($limit)
            ->all();
    }
}
