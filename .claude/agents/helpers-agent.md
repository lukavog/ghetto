---
name: helpers-agent
description: Helper API reference. Use PROACTIVELY when implementing any feature to find the right helper methods. Consult before writing code that might duplicate existing helper functionality.
tools: Read, Glob, Grep
model: inherit
---

# Helper API Reference

37 helper classes in `helpers/`. All use static methods. Check `isEnabled()` before using feature helpers.

## Duplication Check (for /my-yii2-helper command)

When asked to check for existing functionality before creating a new helper:

1. **Search by purpose**: Grep for keywords in helper files (e.g., "format", "export", "slug")
2. **Search by method pattern**: Look for similar method names across helpers
3. **Report findings**:
   - **EXISTS**: Functionality already available in `{HelperName}::{method}()` - recommend using it
   - **PARTIAL**: Some methods exist, list what's missing vs what exists
   - **NONE**: No overlap found, safe to create new helper
4. **Read relevant helpers**: If uncertain, read the full helper file to understand its scope

---

## Core System

### T - Translation (MANDATORY for all user-facing strings)
`T::t('message')` | `strtr(T::t('Hello, {name}!'), ['{name}' => $user->username])`

### ConfigHelper - Database config with caching
`get($key, $default)` `set($key, $value, $type, $options)` `remove($key)` `has($key)`
`getString()` `getInt()` `getFloat()` `getBool()` `getArray()` `getMultiple()` `getGroup()`
`getSiteName()` `getEmailFromAddress()` `getMaxUploadSizeMb()` `invalidate()` `clearCache()`

### FlashHelper - User notifications
`success($msg)` `error($msg)` `warning($msg)` `info($msg)`
`addSuccess()` `addError()` `addWarning()` `addInfo()` (allow multiples)

### AdminHelper - Admin panel
`isEnabled()` `getConfig()` `getSidebarConfig()` `getDashboardConfig()` `getMenuItems()`
`hasPermission($permission)` `isSuperadmin()` `isFeatureEnabled($feature)`

### ActivityLogHelper - Audit trail
`logLogin($userId, $success)` `logLogout($userId)` `logOAuthLogin($userId, $provider)`
`logUserChange($userId, $changes)` `logSettingChange($key, $old, $new)` `logModelChange($model, $action)`
`logPasswordChange($userId)` `logEmailChange($userId, $old, $new)` `getClientIp()` `getUserAgent()`

### MaintenanceHelper - Maintenance mode
`isEnabled()` `isActive()` `enable($message, $until)` `disable()` `getMessage()` `getUntil()`

### LoginSecurityHelper - Login lockout
`isLockedOut($username)` `getRemainingLockoutTime($username)` `clearLockout($username)`
`recordFailedAttempt($username)` `recordSuccessfulLogin($username)`

---

## SEO & UI

### SeoHelper - Page metadata
`setTitle($title)` `setDescription($desc)` `setKeywords($keywords)` `setCanonical($url)`
`setOgImage($url)` `setOgType($type)` `setArticlePublishedTime($ts)` `setArticleModifiedTime($ts)`
`setArticleAuthor($name)` `setArticleSection($section)` `setArticleTags($tags)`

### ThemeHelper - Light/dark theme
`isEnabled()` `getTheme()` `setTheme($theme)` `getDefaultTheme()` `getAvailableThemes()`

### HeaderHelper / FooterHelper - Layout config
`isEnabled()` `getConfig()` `getMenuItems()` `getBrandingConfig()` `getWidgetConfig()`

### BreadcrumbsHelper - Navigation breadcrumbs
`isEnabled()` `getConfig()` `getHomeLink()` `getWidgetOptions()`

### CanvasAnimationsHelper - Background effects
`isEnabled()` `getConfig()` `isEnabledForPage()` `getPageConfig()` `getDefaultConfig()`

### AnimationHelper - CSS animation libraries (5 libraries)
Supports: animate.css, hover.css, magic.css, AOS, CSShake

**Library Methods:**
`animate($animation, $options)` `hover($effect, $options)` `magic($animation)`
`aos($animation, $options)` `shake($effect, $options)`

**Utility Methods:**
`random($library, $category)` `getAnimations($library, $category)` `getCategories($library)`
`registerAssets($libraries)` `assetsExist($library)` `getMissingAssets()`

**Options:**
- animate: delay (1s-5s), duration (slow/slower/fast/faster), repeat (1/2/3/infinite)
- hover: icon (forward/backward/spin/etc.)
- aos: offset, delay, duration, easing, once, anchor, placement
- shake: constant (bool), freeze (bool)

---

## Files & Notifications

### FileHelper - File uploads
`isEnabled()` `upload($file, $type, $userId)` `uploadAvatar($file, $userId)` `delete($fileId)`
`getUrl($file)` `getThumbnailUrl($file)` `validateFile($file)` `validateImage($file)`
`getAllowedExtensions()` `getMaxUploadSize()` `getUserAvatar($userId)` `getDefaultAvatarUrl()`

### NotificationHelper - User notifications
`info($userId, $title, $msg)` `success($userId, $title, $msg)` `warning($userId, $title, $msg)`
`error($userId, $title, $msg)` `getUnreadCount($userId)` `markAllAsRead($userId)` `markAsRead($id)`

### EmailHelper - Email sending
`sendWelcome($user)` `sendEmailVerification($user)` `sendPasswordReset($user, $token)`
`sendPasswordChanged($user)` `sendEmailChangeVerification($user, $newEmail, $token)`
`checkRateLimit($type, $userId)` `getResendDelay($type, $userId)`

---

## Content Management

### ContentHelper - Blog/articles/news
`isEnabled()` `getConfig($key, $default)` `isTypeEnabled($type)` `getEnabledTypes()`
`getLatest($limit, $type)` `getFeatured($limit)` `getByCategory($slug, $limit)` `getByTag($tag, $limit)`
`getRelated($content, $limit)` `renderBlock($block)` `renderBlocks($content)`
`getContentUrl($content)` `getCategoryUrl($category)` `incrementViewCount($contentId)`
`isCommentModerationEnabled()` `shouldModerateComment($isGuest)` `getPendingCommentsCount()`
`canCreate()` `canPublish()` `canModerateComments()` `getStats()`

### EventHelper - Events/conferences
`isEnabled()` `getConfig($key, $default)` `getEventType()`
`getUpcoming($limit)` `getFeatured($limit)` `getOnlineEvents($limit)` `getPast($limit)`
`getUserRegistration($event)` `register($event, $ticket, $data)` `confirmRegistration($token)`
`cancelRegistration($registration, $reason)` `checkIn($checkInToken)` `generateICS($event)`
`getEventUrl($event, $absolute)` `getStats()`

### TestimonialHelper - Customer reviews
`isEnabled()` `getConfig()` `getAll($limit)` `getFeatured($limit)` `getRandom($limit)` `getAverageRating()`

---

## E-Commerce

### ShopHelper - Products & cart
`isEnabled()` `getConfig()` `getDefaultCurrency()`
`getProducts($limit)` `getFeatured($limit)` `getOnSale($limit)` `getBestsellers($limit)` `getBySlug($slug)`
`getCategories()` `getCategoryTree()`
`addToCart($productId, $qty, $variantId)` `getCart()` `getCartCount()` `getCartTotal()`
`updateCartQuantity($cartId, $qty)` `removeFromCart($cartId)` `clearCart()`
`validateCoupon($code, $total)` `createOrder($data)` `getOrder($orderNumber)` `getUserOrders()`
`formatPrice($amount)`

### PaymentHelper - Stripe/PayPal
`isEnabled()` `getDefaultProvider()`
`createPaymentIntent($amount, $currency, $metadata)` `refund($transactionId, $amount, $reason)`
`getTransactionHistory($entityType, $entityId)` `formatAmount($amount, $currency)` `getStats($provider, $period)`

### InvoiceHelper - Invoicing & subscriptions
`isEnabled()` `create($data, $items)` `createFromOrder($order)` `get($id)` `getByNumber($number)`
`send($invoiceId)` `recordPayment($invoiceId, $amount, $method)` `cancel($invoiceId)`
`getUserInvoices()` `getUnpaid()` `getOverdue()`
`createSubscription($userId, $planData)` `getUserSubscriptions()` `cancelSubscription($id, $atPeriodEnd)`
`formatAmount($amount)`

### PricingHelper - Pricing tables
`isEnabled()` `getAll()` `getBySlug($slug)` `getDefaultCurrency()`

---

## Booking & Appointments

### BookingHelper - Service bookings
`isEnabled()` `getConfig()` `getDefaultCurrency()` `getDefaultTimezone()`
`getServices($limit)` `getFeatured($limit)` `getOnlineServices($limit)` `getBySlug($slug)` `getService($id)`
`checkAvailability($serviceId, $date, $time)` `getAvailableSlots($serviceId, $date)` `getAvailableDates($serviceId, $year, $month)`
`getSchedule($serviceId)` `getUpcomingExceptions($serviceId)`
`book($serviceId, $data)` `getBooking($bookingNumber)` `getBookingById($id)` `confirmByToken($token)`
`cancel($bookingId, $reason)` `reschedule($bookingId, $newDate, $newTime)` `checkIn($token)`
`generateICS($booking)` `getUserBookings()` `getUserUpcomingBookings()` `getBookingsByEmail($email)`
`formatPrice($amount)` `formatDuration($minutes)` `getStats()`

---

## CRM

### CrmHelper - Customer relationships
`isEnabled()` `getConfig()`
`getContacts($limit)` `getLeads($limit)` `getCustomers($limit)` `search($query)`
`getOrCreateByEmail($email, $data)` `convertToCustomer($contactId)`
`getTags()` `tagContact($contactId, $tag)` `untagContact($contactId, $tag)`
`logActivity($contactId, $type, $description)` `createNote($contactId, $note)`
`logCall($contactId, $direction, $duration)` `scheduleMeeting($contactId, $subject, $timestamp)`
`getOpenDeals($limit)` `getDealsByStage($stage)` `createDeal($contactId, $title, $value)`
`updateDealStage($dealId, $stage)` `wonDeal($dealId, $finalValue)` `lostDeal($dealId, $reason)`
`getPipelineSummary()` `getContactStats()` `getDealStats($userId, $period)` `getDashboardSummary()`
`exportContactsCsv($contactIds)` `importContactsCsv($csv, $mapping)`

---

## Marketing

### ChatBotHelper - AI chatbots
`isEnabled()` `getConfig($key, $default)`
`getForCurrentPage()` `getById($id)` `getAll()` `generateSessionId()`
`sendMessage($chatbotId, $message, $history)` `streamResponse($chatbotId, $message, $history)`
`checkRateLimit($chatbotId, $sessionId)` `trackSession($chatbotId, $sessionId)`
`getAnalyticsSummary($chatbotId, $days)` `calculateCost($tokens, $model)` `estimateTokens($text)`
`canManage()` `canViewAnalytics()`

### CookieConsentHelper - GDPR consent
`isEnabled()` `getConfig()` `shouldShowBanner()`
`hasConsented()` `hasConsent($category)` `getConsent()`
`setConsent($categories)` `acceptAll()` `acceptNecessary()` `revokeConsent()`
`getCategories()` `getCategory($name)` `getCookieName()` `getCookieExpiry()`
`getPosition()` `getLayout()` `getMessage()` `getPolicyUrl()`

### AffiliateHelper - Referral program
`isEnabled()` `getConfig()`
`trackVisit()` `getCurrentAffiliate()` `getReferralCode()` `clearReferral()`
`recordConversion($type, $entityId, $amount)`
`getByUser($userId)` `getByCode($code)` `createForUser($userId)` `getReferralUrl($userId)`
`getAffiliates($status)` `getPendingAffiliates()` `approve($affiliateId)` `suspend($affiliateId)`
`getCommissions($affiliateId)` `getPendingCommissions()` `approveCommission($id)` `rejectCommission($id)`
`getPayouts($affiliateId)` `getPendingPayouts()` `requestPayout($affiliateId, $method)` `processPayout($id, $txn)`
`getAffiliateStats($affiliateId, $period)` `getProgramStats($period)` `getTopAffiliates($limit, $by)`
`getDashboard($userId)`

### PixelHelper - Marketing pixels (Facebook, GA4, GTM, etc.)
`isEnabled()` `getConfig($key, $default)` `shouldRender()`
`getActivePixels($checkConsent)` `getPixelsByConsent($category)` `hasConsentForPixel($pixel)`
`getCount()` `getCountByProvider()` `getProvidersByCategory()` `getPixelIdHelp($provider)`
`respectsCookieConsent()` `clearCache()`

---

## Multi-tenant & Community

### OrganizationHelper - Multi-tenant
`isEnabled()` `getConfig()`
`getCurrent()` `setCurrent($orgId)` `getUserOrganizations()` `getUserOrganization($orgId)`
`isMember()` `isAdmin()` `isOwner()` `getMemberRole()`
`hasFeature($feature)` `getFeatureLimit($feature)`
`invite($orgId, $email, $role)` `acceptInvitation($token)` `declineInvitation($token)`
`getMembers($orgId)` `getPendingInvitations($orgId)` `removeMember($orgId, $userId)`

### CommunityHelper - Discussion communities
`isEnabled()` `getConfig()`
`getCommunities($orgId, $limit)` `getVisibleCommunities($orgId)` `getUserCommunities($userId)`
`getBySlug($slug, $orgId)` `create($orgId, $data)`
`isMember($communityId, $userId)` `getMemberRole($communityId, $userId)`
`join($communityId, $userId)` `leave($communityId, $userId)`
`getPendingMembers($communityId)` `approveMember($communityId, $userId)` `banMember($communityId, $userId)`
`getPosts($communityId, $limit)` `getPinnedPosts($communityId)` `createPost($communityId, $userId, $data)`
`replyToPost($postId, $userId, $content)` `toggleLike($postId, $userId)`
`getInbox($userId)` `getUnreadCount($userId)` `getConversations($userId)` `getConversation($id, $userId)`
`sendMessage($senderId, $recipientId, $content)` `markAsRead($messageId, $userId)` `markAllAsRead($userId)`
`getCommunityStats($communityId)` `getOrganizationSummary($orgId)`

### VariableHelper - Custom fields
`isEnabled()` `getConfig()`
`get($key, $entityType, $entityId, $default)` `set($key, $entityType, $entityId, $value)` `delete($key, $entityType, $entityId)`
`getForEntity($entityType, $entityId)` `setMultiple($entityType, $entityId, $values)`
Entity shortcuts: `getUser/setUser` `getOrganization/setOrganization` `getCommunity/setCommunity`
`getProduct/setProduct` `getContact/setContact` `getContent/setContent` `getEvent/setEvent`
`getBooking/setBooking` `getOrder/setOrder` `getDeal/setDeal`
`getDefinition($key, $entityType)` `getDefinitionsForEntity($entityType)` `getSettingsVariables($entityType, $role)`
`getEditableVariables($entityType, $role, $isOwner)` `getGroupedVariables($entityType, $role)`
`invalidate($key, $entityType, $entityId)` `invalidateDefinitions($entityType)` `renderInput($variable, $value)`

---

## Widgets (in views)

### ContentWidget
`ContentWidget::widget(['type' => 'blog', 'limit' => 5])`
`ContentWidget::widget(['featured' => true, 'layout' => 'grid'])`
`ContentWidget::widget(['category' => 'slug', 'layout' => 'cards', 'columns' => 3])`

### EventWidget
`EventWidget::widget(['limit' => 5])` (upcoming)
`EventWidget::widget(['featured' => true, 'layout' => 'cards'])`
`EventWidget::widget(['online' => true, 'layout' => 'list'])`
`EventWidget::widget(['past' => true, 'layout' => 'grid'])`

### ChatBotWidget
`ChatBotWidget::widget()` (auto-detect by URL)
`ChatBotWidget::widget(['chatbotId' => 1])`
`ChatBotWidget::widget(['displayType' => 'embedded'])`

### CookieConsentWidget
`CookieConsentWidget::widget()`
`CookieConsentWidget::widget(['position' => 'bottom', 'layout' => 'bar'])`

### TestimonialWidget
`TestimonialWidget::widget(['layout' => 'carousel', 'limit' => 5])`
`TestimonialWidget::widget(['featured' => true, 'title' => 'What Clients Say'])`

### PricingWidget
`PricingWidget::widget()`
`PricingWidget::widget(['layout' => 'table'])` (comparison table)

---

## Notes

- **Translation**: All user-facing strings MUST use `T::t()`
- **Read source**: For full method signatures, read the actual helper file in `helpers/`
