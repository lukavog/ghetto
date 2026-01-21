# Admin Panel Testing Plan

**Base URL:** `http://localhost/yii2-template/web/index.php/en`

**Test Account:** Login as `superadmin` / `superadmin` for full access

**Start Here:** [Admin Dashboard](http://localhost/yii2-template/web/index.php/en/admin)

---

## 1. USERS AND ACCESS (Test First - Critical)

| Module | Link | What to Test |
|--------|------|--------------|
| **Users** | [/admin/users](http://localhost/yii2-template/web/index.php/en/admin/users) | List, search, filter users |
| Create User | [/admin/users/create](http://localhost/yii2-template/web/index.php/en/admin/users/create) | Create new user with role |
| **Roles** | [/admin/roles](http://localhost/yii2-template/web/index.php/en/admin/roles) | View roles and permissions |
| **Organizations** | [/admin/organizations](http://localhost/yii2-template/web/index.php/en/admin/organizations) | Multi-tenant management |

**Test Checklist:**
- [ ] Create a test user
- [ ] Assign different roles
- [ ] Toggle user active/inactive status
- [ ] View user details and activity
- [ ] Test permission assignment on roles

---

## 2. CONTENT AND MEDIA

| Module | Link | What to Test |
|--------|------|--------------|
| **Content** | [/admin/content](http://localhost/yii2-template/web/index.php/en/admin/content) | Blog/news/pages list |
| Create Content | [/admin/content/create](http://localhost/yii2-template/web/index.php/en/admin/content/create) | Block editor, images |
| **Content Types** | [/admin/content-types](http://localhost/yii2-template/web/index.php/en/admin/content-types) | Blog, News, FAQ types |
| **Categories** | [/admin/content-categories](http://localhost/yii2-template/web/index.php/en/admin/content-categories) | Category hierarchy |
| **Tags** | [/admin/content-tags](http://localhost/yii2-template/web/index.php/en/admin/content-tags) | Tag management |
| **Comments** | [/admin/content-comments](http://localhost/yii2-template/web/index.php/en/admin/content-comments) | Comment moderation |
| **Gallery** | [/admin/gallery](http://localhost/yii2-template/web/index.php/en/admin/gallery) | Image/video galleries |
| **Files** | [/admin/files](http://localhost/yii2-template/web/index.php/en/admin/files) | File manager |
| **Testimonials** | [/admin/testimonials](http://localhost/yii2-template/web/index.php/en/admin/testimonials) | Customer reviews |
| **Pricing** | [/admin/pricing](http://localhost/yii2-template/web/index.php/en/admin/pricing) | Pricing tables |

**Test Checklist:**
- [ ] Create content with block editor (headings, paragraphs, images)
- [ ] Upload images in editor
- [ ] Publish/unpublish content
- [ ] Create category and assign to content
- [ ] Add tags to content
- [ ] Approve/reject comments
- [ ] Upload files to gallery
- [ ] Reorder gallery items (drag & drop)

---

## 3. COMMERCE

| Module | Link | What to Test |
|--------|------|--------------|
| **Products** | [/admin/products](http://localhost/yii2-template/web/index.php/en/admin/products) | Product catalog |
| Create Product | [/admin/products/create](http://localhost/yii2-template/web/index.php/en/admin/products/create) | Add new product |
| **Product Categories** | [/admin/product-categories](http://localhost/yii2-template/web/index.php/en/admin/product-categories) | Shop categories |
| **Orders** | [/admin/orders](http://localhost/yii2-template/web/index.php/en/admin/orders) | Order management |
| **Coupons** | [/admin/coupons](http://localhost/yii2-template/web/index.php/en/admin/coupons) | Discount codes |
| **Payments** | [/admin/payments](http://localhost/yii2-template/web/index.php/en/admin/payments) | Payment transactions |
| **Invoices** | [/admin/invoices](http://localhost/yii2-template/web/index.php/en/admin/invoices) | Invoice management |
| **Subscriptions** | [/admin/subscriptions](http://localhost/yii2-template/web/index.php/en/admin/subscriptions) | Recurring billing |

**Test Checklist:**
- [ ] Create product with variants (size, color)
- [ ] Set inventory/stock levels
- [ ] Create discount coupon (% off, fixed amount)
- [ ] View order details
- [ ] Change order status
- [ ] Generate invoice PDF
- [ ] Test refund process (if payments exist)

---

## 4. SYSTEM

| Module | Link | What to Test |
|--------|------|--------------|
| **Settings** | [/admin/settings](http://localhost/yii2-template/web/index.php/en/admin/settings) | All system settings |
| **Languages** | [/admin/languages](http://localhost/yii2-template/web/index.php/en/admin/languages) | Language management |
| **Translations** | [/admin/translations](http://localhost/yii2-template/web/index.php/en/admin/translations) | Translation strings |
| **Activity Log** | [/admin/activity-log](http://localhost/yii2-template/web/index.php/en/admin/activity-log) | Audit trail |
| **Subscribers** | [/admin/subscribers](http://localhost/yii2-template/web/index.php/en/admin/subscribers) | Newsletter list |
| **Notifications** | [/admin/notifications](http://localhost/yii2-template/web/index.php/en/admin/notifications) | System notifications |
| **Variables** | [/admin/variables](http://localhost/yii2-template/web/index.php/en/admin/variables) | Custom fields |
| **Email Logs** | [/admin/email-logs](http://localhost/yii2-template/web/index.php/en/admin/email-logs) | Email delivery logs |

**Test Checklist:**
- [ ] Change a setting and verify it saves
- [ ] Enable/disable a language
- [ ] Add a translation string
- [ ] Test auto-translate feature
- [ ] View activity log entries
- [ ] Send a test notification
- [ ] Create a custom variable/field
- [ ] Export activity logs

---

## 5. MARKETING (Bonus - Interesting Features)

| Module | Link | What to Test |
|--------|------|--------------|
| **Chatbots** | [/admin/chatbots](http://localhost/yii2-template/web/index.php/en/admin/chatbots) | AI chatbot config |
| Create Chatbot | [/admin/chatbots/create](http://localhost/yii2-template/web/index.php/en/admin/chatbots/create) | Setup new bot |
| **Pixels** | [/admin/pixels](http://localhost/yii2-template/web/index.php/en/admin/pixels) | Tracking pixels |
| **Campaigns** | [/admin/campaigns](http://localhost/yii2-template/web/index.php/en/admin/campaigns) | Email campaigns |
| **Campaign Lists** | [/admin/campaign-lists](http://localhost/yii2-template/web/index.php/en/admin/campaign-lists) | Mailing lists |

**Test Checklist:**
- [ ] Create a chatbot with custom prompt
- [ ] Test chatbot in preview mode
- [ ] View chatbot analytics
- [ ] Add Facebook/Google Analytics pixel
- [ ] Toggle pixel enabled/disabled
- [ ] Create email campaign
- [ ] Preview campaign email

---

## 6. EVENTS (If Time Permits)

| Module | Link | What to Test |
|--------|------|--------------|
| **Events** | [/admin/events](http://localhost/yii2-template/web/index.php/en/admin/events) | Event management |
| Create Event | [/admin/events/create](http://localhost/yii2-template/web/index.php/en/admin/events/create) | New event |
| **Registrations** | [/admin/event-registrations](http://localhost/yii2-template/web/index.php/en/admin/event-registrations) | Attendee list |

---

## 7. BOOKINGS (If Time Permits)

| Module | Link | What to Test |
|--------|------|--------------|
| **Services** | [/admin/booking-services](http://localhost/yii2-template/web/index.php/en/admin/booking-services) | Bookable services |
| **Bookings** | [/admin/bookings](http://localhost/yii2-template/web/index.php/en/admin/bookings) | Appointments |

---

## 8. CRM (If Time Permits)

| Module | Link | What to Test |
|--------|------|--------------|
| **Contacts** | [/admin/contacts](http://localhost/yii2-template/web/index.php/en/admin/contacts) | Customer contacts |
| **Deals** | [/admin/deals](http://localhost/yii2-template/web/index.php/en/admin/deals) | Sales pipeline |

---

## Recommended Testing Order

1. **Start Here** → [Admin Dashboard](http://localhost/yii2-template/web/index.php/en/admin)
2. **Users & Roles** → Critical for access control
3. **Settings** → Configure features before testing them
4. **Content** → Test the block editor thoroughly
5. **Commerce** → Products → Orders → Payments
6. **Marketing** → Chatbots are the highlight feature

---

## Bug Report Template

When finding issues, please note:

| Field | Description |
|-------|-------------|
| **URL** | Where did it happen? |
| **Steps** | How to reproduce? |
| **Expected** | What should happen? |
| **Actual** | What actually happened? |
| **Screenshot** | Attach if visual issue |

---

*Generated: January 2026*
