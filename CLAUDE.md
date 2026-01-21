# Yii2 Enhanced Basic Template

Production-ready Yii2 application with authentication, RBAC, multi-language support, and advanced features. Fully configurable via `config/params.php`.

## Project Info

- **Base**: Yii2 Basic Template | **PHP**: >= 7.4.0 | **Yii2**: ~2.0.45
- **Extensions**: `codemix/yii2-localeurls`, `yiisoft/yii2-queue`, `yiisoft/yii2-authclient`

---

## Features

### Implemented

#### Authentication & Authorization
- **User Authentication (RBAC)** - Database-backed with roles: superadmin, admin, moderator, user
- **Google OAuth** - Social login via `yii2-authclient`

#### Internationalization
- **Translation System** - `T::t()` helper, database translations, AI translation support (Google, OpenAI, Claude, DeepL)

#### Configuration
- **System Settings** - `ConfigHelper` for database config with caching, typed values, encryption for sensitive data

#### UI Components
- **Header/Footer** - Fully configurable via `params.php` (branding, menus, RBAC visibility, widgets). See `config/params.php` for full options.
- **Theme System** - Light/Dark/System with cookie persistence
- **Subscriber System** - Newsletter with email verification
- **Background Animations** - Configurable canvas effects

#### Logging & SEO
- **Activity Log** - `ActivityLogHelper::logLogin()`, `ActivityLog::log()` for audit trail
- **SEO Helper** - `SeoHelper::setTitle('Page')` → "Page | Site Name", Open Graph tags, article meta, canonical URLs, JSON-LD structured data

#### Admin Panel
- **Admin Base** - Dashboard at `/admin`, Bootstrap 5 sidebar, RBAC-protected
- **Admin CRUD** - Users, Roles, Languages, Translations, Subscribers, Activity Logs, Settings, Files, Notifications
- **User Profile** - `/user/profile` and `/user/settings` for authenticated users

#### System
- **Maintenance Mode** - `MaintenanceHelper::enable()`, CLI: `./yii maintenance/enable`
- **Flash Messages** - `FlashHelper::success('Done!')`, supports Bootstrap 5 & Toastr
- **Cookie Consent** - GDPR-compliant banner with customizable categories (necessary, analytics, marketing), `CookieConsentHelper::hasConsent('analytics')`
- **Testimonials** - Customer reviews widget with 5 layouts (cards, carousel, list, grid, masonry), star ratings, admin CRUD at `/admin/testimonials`
- **Pricing Tables** - Service pricing widget with 3 layouts (cards, table, minimal), multiple currencies, billing periods, admin CRUD at `/admin/pricing`
- **Gallery** - Image/video gallery widget with 4 layouts (grid, masonry, carousel, lightbox), YouTube/Vimeo support, optional albums, admin CRUD at `/admin/gallery`

#### Security
- **Login Security** - `LoginSecurityHelper` tracks failed attempts by username, lockout after N failures with configurable duration, admin clear lockout capability

#### File Management
- **File Manager** - `FileHelper::upload()`, `File` model, user avatars in profile settings, admin file management at `/admin/files`
- **User Avatars** - Upload/remove in `/user/settings`, displayed in header dropdown

#### Notifications
- **Notification System** - `NotificationHelper::info()`, `Notification` model, bell icon widget in header, notification center at `/notification`, admin send at `/admin/notifications`

#### Content Management
- **Content System** - Flexible CMS that can serve as Blog, News, Articles, Pages, FAQ. Configurable content types with block-based editor.
- **Block Editor** - Editor.js integration for structured content: headings, paragraphs, quotes, lists, callouts, images, galleries, sliders
- **Categories & Tags** - Hierarchical categories per content type, shared tags with usage counts
- **Comments** - Nested comments with configurable moderation (all/guests/none), guest comments optional
- **ContentWidget** - Display content anywhere: latest posts, by category, featured items

#### Event Management
- **Events as Content Type** - Events extend the content system with event-specific metadata
- **Flexible Tickets** - Multiple ticket types: free, fixed price, donation (pay-what-you-wish), energy exchange
- **Registration System** - User and guest registration with email confirmation, custom questions per event
- **Capacity Management** - Limited spots, waitlist support, per-ticket quantities
- **Event Visibility** - Public, unlisted, or private (password-protected) events
- **Attendee Instructions** - Post-registration messages with reveal timing (immediately, 24h before, at check-in)
- **Check-in System** - QR code-based attendee check-in, admin scanner interface
- **Calendar Integration** - ICS file download for calendar apps

#### AI ChatBot
- **Multi-Provider Support** - OpenAI and Anthropic APIs with streaming responses
- **Display Modes** - Floating widget, embedded panel, or full-page chat (configurable per bot)
- **URL Pattern Matching** - Different chatbots for different page sections (e.g., events bot, support bot)
- **Role-Based Access** - Public bots or restrict to specific user roles
- **Content Awareness** - Bots can reference site content (blog posts, events) in responses
- **Rate Limiting** - Configurable per-hour/day limits to control API costs
- **Usage Analytics** - Track messages, tokens, costs, response times per chatbot
- **Admin Management** - CRUD at `/admin/chatbots`, analytics dashboard

#### Organizations (SaaS Foundation)
- **Multi-Tenant Architecture** - Organizations own resources, subscription-based access
- **Membership Roles** - Owner, admin, member, billing roles with permissions
- **Invitations** - Email-based invitations with token expiry
- **Tenancy Modes** - Session, subdomain, or path-based organization context
- **Trial Support** - Configurable trial periods for new organizations
- **Feature Gating** - Per-organization feature limits based on subscription plan
- **Admin Management** - CRUD at `/admin/organizations`

#### Payment Processing
- **Multi-Provider** - Stripe and PayPal integration with abstraction layer
- **Transaction Logging** - Full audit trail of all payment transactions
- **Refund Support** - Full and partial refunds with configurable limits
- **Webhook Handling** - Automatic processing of payment provider webhooks
- **Subscription Billing** - Recurring payments via Stripe subscriptions
- **Admin Management** - Payment history at `/admin/payments`

#### E-Commerce (Shop)
- **Product Catalog** - Physical, digital, and service product types with variants
- **Product Categories** - Hierarchical categories with SEO metadata
- **Product Variants** - Size, color, and custom options with individual pricing/inventory
- **Shopping Cart** - Persistent carts for users, session-based for guests, cart merge on login
- **Order Management** - Full order lifecycle: pending → confirmed → processing → shipped → delivered
- **Coupon System** - Percentage, fixed amount, and free shipping discounts
- **Inventory Tracking** - Stock levels, low stock alerts, backorder support
- **Digital Downloads** - Download limits, expiry, secure file delivery
- **Admin Management** - CRUD at `/admin/shop/products`, `/admin/shop/orders`, `/admin/shop/coupons`

#### Invoicing & Billing
- **Invoice Generation** - Create invoices from orders or standalone
- **Invoice Workflow** - draft → sent → viewed → paid/overdue
- **Partial Payments** - Multiple payments per invoice tracking
- **PDF Invoices** - Generate downloadable PDF invoices
- **Recurring Subscriptions** - Subscription management with trial periods
- **Subscription Lifecycle** - trialing → active → past_due → canceled/paused
- **Billing Integration** - Links to Stripe subscriptions
- **Admin Management** - CRUD at `/admin/invoices`, `/admin/subscriptions`

#### Booking/Appointments
- **Bookable Services** - Duration, pricing (fixed/hourly/free/donation), capacity settings
- **Availability Schedules** - Weekly recurring schedules per service
- **Exception Handling** - Holidays, closures, special hours
- **Location Types** - Physical, online, or hybrid services with meeting URLs
- **Booking Workflow** - pending → confirmed → completed (or canceled/no-show)
- **Cancellation Policies** - Flexible, moderate, strict, or no cancellation
- **Payment Integration** - Optional upfront payment or deposit
- **Calendar Integration** - ICS file generation for calendar apps
- **Check-in System** - QR code-based check-in with tokens
- **Feedback & Ratings** - Post-appointment feedback collection
- **Rescheduling** - Reschedule bookings to new dates/times
- **Admin Management** - CRUD at `/admin/bookings`, `/admin/booking-services`

#### CRM (Customer Relationship Management)
- **Contact Management** - Leads, customers, partners, vendors with full profiles
- **Contact Types** - Lead → Customer conversion, type-based filtering
- **Lead Scoring** - Configurable scoring system for lead prioritization
- **Activity Tracking** - Notes, calls, emails, meetings, tasks with timeline
- **Deal Pipeline** - Sales opportunities with stages (lead → qualified → proposal → negotiation → won/lost)
- **Pipeline Analytics** - Weighted values, win rates, deal forecasting
- **Contact Tags** - Colored tags for segmentation and filtering
- **Lifetime Value** - Track total revenue per customer
- **Shop Integration** - Auto-create contacts from orders, track order history
- **Import/Export** - CSV import with duplicate handling, CSV export
- **Admin Management** - CRUD at `/admin/crm/contacts`, `/admin/crm/deals`, `/admin/crm/tags`

#### Community System
- **Communities** - Discussion spaces within organizations with configurable features
- **Community Types** - Public, private, or secret communities
- **Membership Roles** - Owner, admin, moderator, member with different permissions
- **Discussion Threads** - Posts with replies, likes, and reactions
- **Post Types** - Discussions, questions, announcements, polls, file shares
- **Moderation Tools** - Pin/lock posts, mute/ban members, hide content
- **Private Messaging** - Direct messages between community members
- **Admin Management** - CRUD at `/admin/communities`

#### Affiliate/Referral System
- **Affiliate Accounts** - User referral accounts with unique codes
- **Referral Tracking** - Click tracking with attribution window (cookie-based)
- **Commission Types** - Percentage or fixed amount commissions
- **Order Integration** - Automatic commission on shop orders
- **Commission Workflow** - Pending → approved → paid status flow
- **Payout Management** - Minimum thresholds, multiple payment methods
- **Affiliate Dashboard** - Stats, clicks, conversions, earnings for affiliates
- **Admin Management** - CRUD at `/admin/affiliates`, `/admin/affiliate-payouts`

#### Variables (Custom Fields)
- **Entity-Scoped Variables** - Custom fields/metadata per user, organization, community, product, contact, content, event, booking, order, deal
- **14 Data Types** - String, integer, float, boolean, text, JSON, date, datetime, file, color, URL, email, select, multiselect
- **Granular Permissions** - Per-variable view/edit roles configuration
- **Grouping & Ordering** - Variables organized in groups with sort order
- **Validation Rules** - Optional Yii2 validation rules per variable
- **Encryption Support** - Sensitive values can be encrypted in database
- **User Settings Tab** - Custom Fields tab in `/user/settings` for user variables
- **Admin Management** - CRUD at `/admin/variables`

#### Marketing Pixels
- **13 Built-in Providers** - Facebook, GA4, GTM, TikTok, LinkedIn, Pinterest, Twitter/X, Snapchat, Klaviyo, Criteo, Bing, Reddit
- **Custom Scripts** - Add any tracking pixel with custom head/body scripts
- **Cookie Consent Integration** - Per-pixel consent category (analytics/marketing/none)
- **Environment Control** - Production-only by default, configurable per pixel
- **Admin Management** - CRUD at `/admin/pixels` with enable/disable toggle

---

### To Be Implemented

#### Medium Priority
- **Date/Time Helper** - Timezone-aware formatting, `DateHelper::format($timestamp)`

#### Low Priority
- **API Module** - REST API with rate limiting

---

## Helpers

**37 helper classes** in `helpers/` provide core functionality. Consult `helpers-agent` for full API reference.

Essential patterns:
- **Translations**: `T::t('message')` - MANDATORY for all user-facing strings
- **Config**: `ConfigHelper::get('key', 'default')` for database config
- **Animations**: `AnimationHelper::animate('fadeIn')`, `AnimationHelper::hover('grow')`, `AnimationHelper::aos('fade-up')`

Use @agent-helpers-agent to check how to use them.

---

## RBAC Structure

**Roles**: superadmin → admin → moderator → user

**Key Permissions**: `manageUsers`, `manageRoles`, `viewAdminPanel`, `viewActivityLogs`, `manageSettings`, `manageContent`, `manageTranslations`, `updateOwnProfile`, `createContent`, `updateContent`, `updateOwnContent`, `publishContent`, `deleteContent`, `manageContentTypes`, `manageContentCategories`, `manageContentComments`, `manageEvents`, `createEvent`, `updateEvent`, `updateOwnEvent`, `deleteEvent`, `publishEvent`, `manageEventRegistrations`, `checkInAttendees`, `exportRegistrations`, `manageChatBots`, `viewChatBotAnalytics`, `manageOrganizations`, `createOrganization`, `updateOrganization`, `deleteOrganization`, `manageOrganizationMembers`, `viewOrganizationBilling`, `manageOrganizationBilling`, `managePayments`, `viewPayments`, `processRefunds`, `managePaymentProviders`, `manageShop`, `manageProducts`, `createProduct`, `updateProduct`, `deleteProduct`, `manageProductCategories`, `manageOrders`, `viewOrders`, `updateOrderStatus`, `manageInventory`, `manageCoupons`, `manageInvoices`, `createInvoice`, `sendInvoice`, `voidInvoice`, `manageSubscriptions`, `manageBookings`, `manageBookingServices`, `createBookingService`, `updateBookingService`, `deleteBookingService`, `viewBookings`, `confirmBooking`, `cancelBooking`, `checkInBooking`, `manageAvailability`, `manageBookingExceptions`, `manageCrm`, `manageContacts`, `viewContacts`, `exportContacts`, `manageDeals`, `manageCrmTags`, `manageCommunities`, `createCommunity`, `moderateCommunity`, `manageCommunityPosts`, `manageAffiliates`, `approveAffiliates`, `manageCommissions`, `processPayouts`, `manageVariables`

---

## Database Schema

Schema files:
- `db/schema-reference.md` - Token-efficient reference (5k tokens) - **use for agents**
- `db/schema-compact.sql` - Full SQL without comments (2k lines)
- `db/schema.sql` - Complete SQL with comments and test data (3k lines)

**Test Users** (for development/demo):
| User | Password | Role | Access |
|------|----------|------|--------|
| `superadmin` | `superadmin` | superadmin | Full system access |
| `admin` | `admin` | admin | User and content management |
| `moderator` | `moderator` | moderator | Content management only |
| `user` | `user` | user | Basic access |


---

## Configuration

All features toggleable in `config/params.php`:

```php
'features' => [
    // TIER 1: BASE PACKAGE (99€)
    'themeSwitching' => true,
    'rbac' => true,
    'translations' => true,
    'geolocation' => true,
    'userLogin' => true,
    'userRegistration' => true,
    'emailVerification' => true,
    'passwordReset' => true,
    'oauth' => true,
    'header' => true,
    'footer' => true,
    'newsletter' => true,
    'backgroundAnimations' => true,
    'seo' => true,
    'breadcrumbs' => true,
    'admin' => true,
    'maintenance' => true,
    'flashMessages' => true,
    'loginSecurity' => true,
    'fileUpload' => true,
    'notifications' => true,
    'cookieConsent' => true,
    'scrollToTop' => true,
    'sectionNav' => true,

    // TIER 2: PRO PACKAGE (299€)
    'emailTracking' => true,
    'pixels' => true,
    'content' => true,
    'events' => true,
    'testimonials' => true,
    'pricing' => true,

    // TIER 3: ENTERPRISE PACKAGE (599€)
    'organizations' => true,
    'payments' => true,
    'shop' => true,
    'chatbot' => true,
    'variables' => true,

    // TIER 4: FUTURE ADD-ONS (disabled by default)
    'invoicing' => false,
    'booking' => false,
    'crm' => false,
    'community' => true,
    'affiliates' => false,
]
```

Each feature has its own config section (e.g., `'header' => [...]`, `'footer' => [...]`).

---

## URL Routes Reference

All URL rules defined in `config/urls.php` (loaded into `config/web.php`).

---

## File Paths Reference


| Page/Feature | Controller | View(s) | Model |
|--------------|------------|---------|-------|
| **Homepage** | `controllers/SiteController.php` | `views/site/index.php` | - |
| **About** | `controllers/SiteController.php` | `views/site/about.php` | - |
| **Contact** | `controllers/SiteController.php` | `views/site/contact.php` | `models/ContactForm.php` |
| **Login** | `controllers/SiteController.php` | `views/site/login.php` | `models/LoginForm.php` |
| **User Profile** | `controllers/UserController.php` | `views/user/profile.php` | `models/User.php` |
| **User Settings** | `controllers/UserController.php` | `views/user/settings.php` | `models/User.php` |
| **Admin Dashboard** | `controllers/AdminController.php` | `views/admin/index.php` | - |
| **Admin CRUD** | `controllers/admin/{Name}Controller.php` | `views/admin/{name}/*.php` | `models/{Name}.php` |

**Layouts**: `views/layouts/main.php` (public), `views/layouts/admin.php` (admin)

**Config**: `config/web.php`, `config/params.php`, `config/urls.php`

**Assets**: `web/css/variables.css`, `web/css/site.css`, `web/js/`, `web/uploads/`

---

## Translation Requirements

**MANDATORY**: All user-facing strings use `T::t()`.

```php
// DO
FlashHelper::success(T::t('Profile updated.'));
throw new NotFoundHttpException(T::t('Page not found.'));

// DON'T translate
Yii::info('User logged in', 'application');  // Internal logs
```

---

## Important Notes

- Always use `Html::tag()`, `Html::beginTag()`, `Html::endTag()` - no raw HTML, 4-spaces delimiter on beginTag()/endTag()
- Use `T::t()` for all user-facing strings
- Features are disabled by default - enable in `params.php`
- Sensitive data goes in `.env` (never commit)
- Single `<?php` / `?>` per file, use `echo` (no `<?=`)

---

## Admin View Standards

### View Page Structure (view.php)
1. **Header Row**: Back button (left) + Action buttons (right)
2. **Statistics Row**: Optional stat cards (for entities with metrics)
3. **Content Row**: Main content (col-lg-8) + Sidebar (col-lg-4)
4. **Sidebar**: Quick Actions card first, then detail cards

### Update Page Structure (update.php)
- Header with: Back button + View button + Preview button (if public-facing)

### Button Semantics
- **View**: Links to admin detail page (`/admin/{module}/view/{id}`)
- **Preview**: Opens public page in new tab (for publishable content)
- **Edit**: Links to update page
- **Back to {Section}**: Returns to index (title case, e.g., "Back to Events")

### Button Sizing
- Header action buttons: Default Bootstrap size (no btn-sm)
- Sidebar/Quick Action buttons: `btn-sm` for compact layout
- Always use `d-grid gap-2` for stacked sidebar buttons

### Required Widgets
Use these widgets for consistency:
- `AdminViewHeader` - Header with back + action buttons
- `AdminCard` - Standard card wrapper
- `QuickActionsCard` - Sidebar quick actions
- `AdminStatsRow` - Statistics cards row
- `AdminFormSubmit` - Form submit button (card-wrapped, full-width)

### Form Submit Button Pattern
All admin forms should use `AdminFormSubmit` widget for consistent submit buttons:
```php
echo AdminFormSubmit::widget([
    'isNewRecord' => $model->isNewRecord,
    'entityName' => 'Event',  // Renders "Create Event" or "Update Event"
]);
```

With cancel button:
```php
echo AdminFormSubmit::widget([
    'isNewRecord' => $model->isNewRecord,
    'entityName' => 'Contact',
    'showCancel' => true,
    'cancelUrl' => ['index'],
]);
```

The widget renders a card with a full-width btn-lg submit button, matching the events form pattern.

### Example View Structure
```php
echo AdminViewHeader::widget([
    'backUrl' => ['index'],
    'backLabel' => 'Events',
    'actions' => [
        ['label' => 'Edit', 'url' => ['update', 'id' => $model->id], 'icon' => 'fas fa-edit', 'class' => 'btn-primary'],
        ['label' => 'Preview', 'url' => $model->getUrl(), 'icon' => 'fas fa-external-link-alt', 'class' => 'btn-outline-secondary', 'target' => '_blank'],
    ],
]);
```

---

## Agent Workflow

This template uses specialized agents for building applications. **All analysis agents output structured YAML that feeds into `yii2-agent` for code generation.**

### Available Agents

| Agent | Purpose | Key Files |
|-------|---------|-----------|
| `helpers-agent` | **Helper API reference** - consult when implementing features | `helpers/*.php` |
| `db-agent` | Database schema analysis, model design, migrations | `db/schema-reference.md` |
| `ui-agent` | Design tokens, component styling, theme support | `web/css/variables.css` |
| `params-agent` | Configuration mapping, feature setup | `config/params.php`, `config/params/*.php` |
| `ux-agent` | User flows, forms, validation, accessibility | Spec files |
| `motion-agent` | Animations, micro-interactions, scroll effects | Design tokens |
| `layout-agent` | Wireframe/mockup analysis → text specs | Image files |
| `yii2-agent` | **Code generation** (controllers, models, views, widgets) | All outputs |

### Agent Invocation Rule

**When using analysis agents, ALWAYS pass their output to `yii2-agent` for code generation.**

Example flow:
1. User asks: "Create a contact form"
2. Claude invokes `ux-agent` → outputs form spec (fields, validation, states)
3. Claude invokes `ui-agent` → outputs styling tokens
4. Claude invokes `yii2-agent` with both outputs → generates controller, model, view

### Handoff Format

All agents output structured YAML for easy handoff:

```yaml
# Example: db-agent output
tables_analyzed:
  - name: booking
    columns: [id, user_id, service_id, date, status]
    relations:
      - type: belongsTo
        model: User
        fk: user_id

# For yii2-agent
models_to_generate:
  - class: Booking
    table: booking
    relations: [...]
```

---

## Agent Files Location

```
.claude/
├── agents/
│   ├── helpers-agent.md   # Helper API reference (USE FIRST)
│   ├── db-agent.md        # Database specialist
│   ├── ui-agent.md        # UI/styling specialist
│   ├── params-agent.md    # Configuration specialist
│   ├── ux-agent.md        # UX/interaction specialist
│   ├── motion-agent.md    # Animation specialist
│   ├── layout-agent.md    # Wireframe analyzer
│   └── yii2-agent.md      # Code generator (FINAL STEP)
│
└── commands/
    └── my-(analyze|config|git|yii2)-*.md  # Slash commands
```

---

## Git Workflow

This repository uses a **template-as-brain** strategy with bidirectional merging:

- **`main`** = Evolving template (shared improvements)
- **Project branches** = Individual projects branching from main
- Projects merge improvements TO main, and receive updates FROM main whan asked to through custom commands

### Commands

| Command | Purpose |
|---------|---------|
| `/my-git-new-project` | Create project branch from main |
| `/my-git-merge-to-main` | Merge improvements back to template |
| `/my-git-sync` | Pull template updates into project |
| `/my-git-status` | Show branch state + comparison with main |

### Commit Message Conventions

```bash
git commit -m "Project: add contact form"      # Project work
git commit -m "Template: add email helper"     # Template improvements (on main)
git commit -m "Sync: pull template updates"    # Syncing operations
```

### What to Merge to Main

**DO merge**: Reusable components, helpers, bug fixes, config improvements, features benefiting all projects

**DON'T merge**: Project-specific content/branding, project configs, experimental code
