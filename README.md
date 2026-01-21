# Yii2 Enhanced Application Platform

**Production-ready enterprise application platform** built on Yii2 framework, designed for rapid deployment of business-critical web applications with comprehensive built-in functionality.

---

## Overview

This platform transforms the Yii2 Basic Template into a **full-featured enterprise solution** with authentication, role-based access control, multi-language support, e-commerce, CRM, event management, and 30+ integrated business modules. Everything is configurable through a centralized configuration system—no code changes required for most customizations.

### Key Highlights

- **Production-Ready**: Battle-tested security, RBAC, activity logging, maintenance mode
- **Multi-Tenant**: Organization support with subscription billing and feature gating
- **Fully Configurable**: All features toggleable via `config/params.php`
- **International**: Built-in translation system with AI-powered translation support
- **Extensible**: 37+ helper classes, modular architecture, agent-based development workflow

---

## Core Features

### Authentication & Security
- **User Management**: Complete user system with profile management, avatar uploads, and settings
- **Role-Based Access Control (RBAC)**: Granular permissions with 4 default roles (superadmin, admin, moderator, user)
- **Social Login**: Google OAuth integration ready out-of-the-box
- **Login Security**: Automatic lockout after failed attempts, IP tracking, admin override capabilities
- **Activity Logging**: Comprehensive audit trail of all user actions and system events

### Content Management
- **Block-Based Editor**: Modern Editor.js integration for structured content (headings, quotes, images, galleries, callouts)
- **Flexible Content Types**: Blog, news, articles, pages, FAQ—fully configurable content system
- **Categories & Tags**: Hierarchical categories per content type, shared tagging system
- **Comments System**: Nested comments with configurable moderation (all users, guests, or disabled)
- **SEO Optimization**: Automatic meta tags, Open Graph, JSON-LD structured data, canonical URLs

### E-Commerce
- **Product Catalog**: Physical, digital, and service products with variant support (size, color, custom options)
- **Shopping Cart**: Persistent carts for users, session-based for guests, automatic merge on login
- **Order Management**: Complete order lifecycle (pending → confirmed → processing → shipped → delivered)
- **Inventory Tracking**: Real-time stock levels, low stock alerts, backorder support
- **Coupon System**: Percentage, fixed amount, and free shipping discounts
- **Digital Downloads**: Secure file delivery with download limits and expiry

### Invoicing & Billing
- **Invoice Generation**: Create from orders or standalone, PDF export capability
- **Invoice Workflow**: draft → sent → viewed → paid/overdue tracking
- **Subscription Billing**: Recurring subscriptions with trial periods, multiple billing cycles
- **Payment Integration**: Stripe and PayPal with full refund support and webhook handling
- **Transaction Audit**: Complete payment history and transaction logging

### Event Management
- **Flexible Event System**: Public, unlisted, or password-protected events
- **Advanced Ticketing**: Free, fixed price, donation (pay-what-you-wish), or energy exchange tickets
- **Registration Management**: User and guest registration with custom questions, email confirmation
- **Capacity Control**: Limited spots, waitlist support, per-ticket quantity limits
- **QR Code Check-In**: Mobile-friendly attendee check-in system
- **Calendar Integration**: ICS file generation for calendar apps

### Booking/Appointments
- **Service Management**: Define bookable services with duration, pricing, and capacity settings
- **Availability System**: Weekly recurring schedules with exception handling (holidays, closures)
- **Location Types**: Physical, online (with meeting URLs), or hybrid services
- **Cancellation Policies**: Flexible, moderate, strict, or no cancellation options
- **Check-In System**: QR code-based check-in with token generation
- **Feedback Collection**: Post-appointment ratings and reviews

### CRM (Customer Relationship Management)
- **Contact Management**: Comprehensive profiles for leads, customers, partners, and vendors
- **Lead Scoring**: Configurable scoring system for prioritization
- **Activity Timeline**: Track notes, calls, emails, meetings, and tasks
- **Deal Pipeline**: Sales opportunities with stages and weighted forecasting
- **Shop Integration**: Auto-create contacts from orders, track customer lifetime value
- **Import/Export**: CSV import with duplicate handling, bulk export capabilities

### Community & Collaboration
- **Community Spaces**: Discussion forums within organizations (public, private, secret)
- **Membership Roles**: Owner, admin, moderator, member with granular permissions
- **Post Types**: Discussions, questions, announcements, polls, file shares
- **Moderation Tools**: Pin/lock posts, mute/ban members, hide content
- **Private Messaging**: Direct messages between community members

### AI & Automation
- **AI ChatBot**: Multi-provider support (OpenAI, Anthropic) with streaming responses
- **URL Pattern Matching**: Different chatbots for different site sections
- **Content Awareness**: Bots can reference site content in responses
- **Rate Limiting**: Control API costs with per-hour/day message limits
- **Usage Analytics**: Track messages, tokens, costs, and response times

### Marketing & Analytics
- **Testimonials**: Customer reviews with 5 display layouts (cards, carousel, list, grid, masonry)
- **Pricing Tables**: Service pricing display with 3 layouts, multiple currencies and billing periods
- **Affiliate System**: Referral tracking with commission management and payout processing
- **Marketing Pixels**: 13 built-in providers (Facebook, GA4, GTM, TikTok, LinkedIn, etc.)
- **Cookie Consent**: GDPR-compliant banner with category management
- **Newsletter System**: Subscriber management with email verification

### Multi-Tenant & Organizations
- **Organization Management**: Multi-tenant architecture with subscription-based access
- **Membership Roles**: Owner, admin, member, billing roles with permissions
- **Invitation System**: Email-based invitations with token expiry
- **Tenancy Modes**: Session, subdomain, or path-based organization context
- **Feature Gating**: Per-organization feature limits based on subscription plan

### Customization & Configuration
- **Custom Fields (Variables)**: Add custom metadata to users, organizations, products, events, contacts, etc.
- **14 Data Types**: String, integer, float, boolean, text, JSON, date, datetime, file, color, URL, email, select, multiselect
- **System Settings**: Database-backed configuration with encryption for sensitive values
- **Theme System**: Light/Dark/System theme switching with cookie persistence
- **Configurable UI**: Header/footer menus, branding, widgets—all configurable without code changes

### Administration
- **Admin Dashboard**: Comprehensive control panel with Bootstrap 5 sidebar
- **Complete CRUD**: Manage users, roles, content, products, orders, bookings, contacts, events, and more
- **File Manager**: Upload and manage files with user avatar support
- **Notification Center**: System-wide notifications with bell icon widget
- **Maintenance Mode**: One-click site maintenance with custom messaging
- **Translation Management**: Visual translation editor with AI translation support

---

## Requirements

- **PHP**: >= 7.4.0
- **Database**: MySQL 5.7+ or MariaDB 10.2+
- **Composer**: Latest version recommended
- **Yii2**: ~2.0.45 (included)

---

## Installation

### 1. Clone or Download

```bash
git clone <repository-url> your-project
cd your-project
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Configure Environment

Copy `.env.example` to `.env` and configure your settings:

```bash
cp .env.example .env
```

Edit `.env` with your database credentials and API keys:

```env
DB_HOST=localhost
DB_NAME=your_database
DB_USER=your_username
DB_PASSWORD=your_password

# Optional: OAuth, payment providers, AI services
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
STRIPE_SECRET_KEY=
OPENAI_API_KEY=
```

### 4. Database Setup

Import the database schema:

```bash
mysql -u your_username -p your_database < db/schema.sql
```

Or use migrations if available:

```bash
php yii migrate
```

### 5. Configure Application

Edit `config/params.php` to enable/disable features:

```php
'features' => [
    'rbac' => true,              // Role-based access control
    'shop' => true,              // E-commerce functionality
    'events' => true,            // Event management
    'booking' => true,           // Appointment booking
    'crm' => true,               // Customer relationship management
    'community' => true,         // Community forums
    'chatbot' => false,          // AI chatbot (requires API key)
    'organizations' => true,     // Multi-tenant organizations
    'payments' => true,          // Payment processing
    'invoicing' => true,         // Invoice generation
    'affiliates' => false,       // Affiliate/referral system
    // ... and 20+ more features
]
```

### 6. Set Permissions

```bash
chmod -R 755 web/assets
chmod -R 755 runtime
chmod -R 755 web/uploads
```

### 7. Access Application

Navigate to your web server:

```
http://localhost/your-project/web/
```

Admin panel:

```
http://localhost/your-project/web/admin
```

---

## Demo Credentials

The database includes test users for exploring different role capabilities:

| Username | Password | Role | Capabilities |
|----------|----------|------|--------------|
| `superadmin` | `superadmin` | Superadmin | Full system access, all permissions |
| `admin` | `admin` | Admin | User and content management, view analytics |
| `moderator` | `moderator` | Moderator | Content management only |
| `user` | `user` | User | Basic access, profile management |

**⚠️ Security Warning**: Change these credentials immediately in production environments.

---

## Configuration

All features are controlled through `config/params.php` and modular config files in `config/params/`:

- **Header/Footer**: `config/params.php` → `'header'`, `'footer'`
- **RBAC**: `config/params.php` → `'rbac'`
- **Translations**: `config/params.php` → `'translations'`
- **Block Editor**: `config/params/blockEditor.php`
- **Shop Settings**: `config/params.php` → `'shop'`
- **Payment Providers**: `config/params.php` → `'payments'`
- **And many more...**

Most configuration changes take effect immediately without code modifications.

---

## Documentation

For detailed documentation, see:

- **CLAUDE.md**: Complete feature reference, configuration guide, helper API reference
- **db/schema-reference.md**: Database schema documentation
- **config/urls.php**: URL routing reference

---

## Tech Stack

- **Framework**: Yii2 ~2.0.45
- **PHP**: >= 7.4.0
- **Database**: MySQL/MariaDB
- **Frontend**: Bootstrap 5, jQuery, Font Awesome
- **Editor**: Editor.js (block-based content)
- **Authentication**: Yii2 AuthClient (OAuth)
- **Payments**: Stripe SDK, PayPal SDK
- **Queue**: Yii2 Queue (background jobs)

---

## License

This project extends the Yii2 Basic Template. Please refer to the LICENSE file for details.

---

## Support

For issues, questions, or contributions, please refer to the project documentation or contact your development team.

---

**Built with Yii2 Framework** | Production-Ready | Enterprise-Grade | Fully Configurable
