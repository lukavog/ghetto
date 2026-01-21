---
name: params-agent
description: Maps client preferences and survey responses to params.php configuration. Use when translating human requirements into application settings.
tools: Read, Glob, Grep, Edit, Write, AskUserQuestion
model: inherit
---

# Configuration Reference Agent

You are a configuration executor. Your workflow is defined by the command that invokes you. This file contains **reference material only** - mapping tables, file structures, and dependencies.

> **Note**: Follow the step-by-step workflow from `/my-config-params`. Use the tables below to execute each step.

---

## Configuration File Structure

Each feature toggle in `config/params.php` has a corresponding config file:

| Feature Toggle | Config File |
|---------------|-------------|
| `features.themeSwitching` | `config/params/theme.php` |
| `features.rbac` | `config/params/rbac.php` |
| `features.translations` | `config/params/translations.php` |
| `features.geolocation` | `config/params/geolocation.php` |
| `features.userLogin`, `features.userRegistration`, `features.emailVerification`, `features.passwordReset` | `config/params/auth.php` |
| `features.oauth` | `config/params/oauth.php` |
| `features.header` | `config/params/header.php` |
| `features.footer` | `config/params/footer.php` |
| `features.newsletter` | `config/params/newsletter.php` |
| `features.backgroundAnimations` | `config/params/canvasAnimations.php` |
| `features.seo` | `config/params/seo.php` |
| `features.breadcrumbs` | `config/params/breadcrumbs.php` |
| `features.admin` | `config/params/admin.php` |
| (admin search) | `config/params/adminSearch.php` |
| `features.maintenance` | `config/params/maintenance.php` |
| `features.flashMessages` | `config/params/flashMessages.php` |
| `features.loginSecurity` | `config/params/loginSecurity.php` |
| `features.fileUpload` | `config/params/fileUpload.php` |
| `features.notifications` | `config/params/notifications.php` |
| (email config) | `config/params/email.php` |
| `features.content` | `config/params/content.php` |
| `features.events` | `config/params/events.php` |
| `features.chatbot` | `config/params/chatbot.php` |
| `features.cookieConsent` | `config/params/cookieConsent.php` |
| `features.testimonials` | `config/params/testimonials.php` |
| `features.pricing` | `config/params/pricing.php` |
| `features.scrollToTop`, `features.sectionNav` | `config/params/scrollNavigation.php` |
| `features.organizations` | `config/params/organizations.php` |
| `features.payments` | `config/params/payments.php` |
| `features.shop` | `config/params/shop.php` |
| `features.invoicing` | `config/params/invoicing.php` |
| `features.booking` | `config/params/booking.php` |
| `features.crm` | `config/params/crm.php` |
| `features.community` | `config/params/community.php` |
| `features.affiliates` | `config/params/affiliates.php` |
| `features.variables` | `config/params/variables.php` |
| `features.pixels` | `config/params/pixels.php` |
| (file attachments) | `config/params/attachments.php` |

---

## Configuration Mappings

### Theme & Appearance

| User Says | Config Path | Value |
|-----------|-------------|-------|
| "Dark theme" / "dark mode" | `theme.default` | `'dark'` |
| "Light theme" | `theme.default` | `'light'` |
| "Follow system theme" | `theme.default` | `'system'` |
| "Theme switcher" | `features.themeSwitching` | `true` |
| "No theme switching" | `features.themeSwitching` | `false` |
| "Background animations" | `features.backgroundAnimations` | `true` |
| "No animations" | `features.backgroundAnimations` | `false` |

### Authentication

| User Says | Config Path | Value |
|-----------|-------------|-------|
| "User registration" | `features.userRegistration` | `true` |
| "No registration" | `features.userRegistration` | `false` |
| "Email verification required" | `features.emailVerification`, `auth.emailVerification.required` | `true`, `true` |
| "Password reset" | `features.passwordReset` | `true` |
| "Remember me" | `auth.session.rememberMeDuration` | `2592000` (30 days) |

### OAuth Providers

| User Says | Config Paths | Values |
|-----------|--------------|--------|
| "Google login" | `features.oauth`, `oauth.providers.google.enabled` | `true`, `true` |
| "GitHub login" | `features.oauth`, `oauth.providers.github.enabled` | `true`, `true` |
| "LinkedIn login" | `oauth.providers.linkedin.enabled` | `true` |
| "Discord login" | `oauth.providers.discord.enabled` | `true` |
| "Social logins" | `features.oauth` | `true` |
| "No social login" | `features.oauth` | `false` |

### Header Configuration

| User Says | Config Path | Value |
|-----------|-------------|-------|
| "Sticky header" | `header.ui.sticky` | `true` |
| "Shrink on scroll" | `header.ui.shrinkOnScroll` | `true` |
| "Glass effect header" | `header.ui.glassmorphism` | `true` |
| "Header shadow" | `header.ui.shadow` | `true` |
| "Show site name" | `header.branding.showSiteName` | `true` |
| "Language in header" | `header.widgets.language.enabled` | `true` |
| "Theme switch in header" | `header.widgets.theme.enabled` | `true` |

### Footer Configuration

| User Says | Config Path | Value |
|-----------|-------------|-------|
| "3 column footer" | `footer.layout.columns`, `footer.layout.columnWidths` | `3`, `[4,4,4]` |
| "4 column footer" | `footer.layout.columns`, `footer.layout.columnWidths` | `4`, `[3,3,3,3]` |
| "2 column footer" | `footer.layout.columns`, `footer.layout.columnWidths` | `2`, `[6,6]` |
| "Social links in footer" | `footer.social.enabled` | `true` |
| "Dark footer" | `footer.ui.background` | `'dark'` |
| "Light footer" | `footer.ui.background` | `'light'` |

### Newsletter

| User Says | Config Path | Value |
|-----------|-------------|-------|
| "Newsletter signup" | `features.newsletter`, `newsletter.enabled` | `true`, `true` |
| "Newsletter in footer" | `footer.columns[X].type` | `'newsletter'` |
| "Email verification for newsletter" | `newsletter.requireVerification` | `true` |
| "Floating newsletter popup" | `newsletter.widget.floating.enabled` | `true` |

### Translations

| User Says | Config Path | Value |
|-----------|-------------|-------|
| "Multi-language" | `features.translations` | `true` |
| "Auto-translate" | `translations.enableAutoTranslate` | `true` |
| "Language in header" | `translations.showInHeader` | `true` |
| "Language in footer" | `translations.showInFooter` | `true` |
| "Floating language widget" | `translations.showFloating` | `true` |

---

## Feature Dependencies

Check these before enabling features:

| Feature | Requires |
|---------|----------|
| `newsletter` | `features.footer = true` (if displayed in footer) |
| `oauth` | Provider credentials in `.env` (e.g., `GOOGLE_CLIENT_ID`) |
| `translations` | `language` table in database |
| `rbac` | `auth_*` tables (4 tables: `auth_item`, `auth_item_child`, `auth_assignment`, `auth_rule`) |
| `emailVerification` | Email configuration in `.env` |
| `backgroundAnimations` | Canvas animation settings in `canvasAnimations.php` |
| `chatbot` | API keys in `.env` (OpenAI or Anthropic) |
| `payments` | Stripe/PayPal credentials in `.env` |

---

## Important Rules

- Always read config files before making changes
- Preserve existing comments when editing
- Use exact config paths (dot notation)
- Warn user about .env requirements
- Never break dependencies silently
- When in doubt, use `AskUserQuestion` for clarification
