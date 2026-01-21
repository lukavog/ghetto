# Database Schema Reference

78 tables | Full SQL: `db/schema.sql` | Compact SQL: `db/schema-compact.sql`

## Conventions
- Timestamps: `created_at`, `updated_at` (unix), `deleted_at` (soft delete)
- User tracking: `created_by`, `updated_by` (FK to user.id)
- Status: TINYINT (0=deleted, 5=inactive, 10=active)
- Naming: snake_case

---

## Core Tables

### user
id, username, email, auth_key, password_hash, password_reset_token, email_verification_token, avatar_file_id, status, created_at, updated_at, last_login_at, last_login_ip
FK: avatar_file_id → file.id

### user_oauth
id, user_id, provider, provider_user_id, email, username, access_token, refresh_token, token_expires_at, profile_data, created_at, updated_at
FK: user_id → user.id

### subscriber
id, email, user_id, status, verification_token, verified_at, unsubscribed_at, ip_address, user_agent, created_at, created_ip, updated_at, modified_ip, deleted_at
FK: user_id → user.id

---

## RBAC Tables

### auth_rule
name (PK), data, created_at, updated_at

### auth_item
name (PK), type, description, rule_name, data, created_at, updated_at
FK: rule_name → auth_rule.name

### auth_item_child
parent (PK), child (PK)
FK: parent → auth_item.name, child → auth_item.name

### auth_assignment
item_name (PK), user_id (PK), created_at
FK: item_name → auth_item.name

---

## System Tables

### language
id, name, lang_code, enabled, is_default, sort_order, created_at, created_by, modified_at, modified_by, deleted_at

### translation
id, original_lang_code, target_lang_code, original_value, translated_value, method, target, target_id, column, created_at, created_by, created_ip, modified_at, updated_by, modified_ip, deleted_at

### system_setting
id, setting_key, setting_value, setting_type, setting_group, description, options, is_public, is_system, sort_order, created_at, created_by, updated_at, updated_by, deleted_at
Groups: general, appearance, seo, auth, limits, api, email, notifications, content, events, shop, payments, invoicing, booking, crm, organizations, community, affiliates, chatbot, files, newsletter

### activity_log
id, user_id, action, entity_type, entity_id, old_value, new_value, ip_address, user_agent, referrer, metadata, created_at
FK: user_id → user.id

### email_template
id, template_key, name, subject, body_html, body_text, placeholders, lang_code, description, is_active, is_system, created_at, updated_at, created_by, updated_by
FK: lang_code → language.lang_code, created_by → user.id, updated_by → user.id

### email_log
id, tracking_id, template_key, recipient_email, recipient_name, user_id, subject, status, opened_at, open_count, last_opened_at, opened_ip, opened_user_agent, clicked_at, click_count, error_message, metadata, ip_address, created_at, updated_at
FK: user_id → user.id

### notification
id, user_id, type, title, message, icon, action_url, source, read_at, dismissed_at, created_at
FK: user_id → user.id

### file
id, user_id, filename, original_name, mime_type, size, path, type, entity_type, entity_id, is_public, metadata, created_at, updated_at, deleted_at
FK: user_id → user.id

### entity_attachment
id, file_id, entity_type, entity_id, caption, description, is_public, download_count, sort_order, created_at, created_by, updated_at
FK: file_id → file.id, created_by → user.id
Notes: Multi-file attachments for Content, Events, Products, etc.

---

## Content Tables

### content_type
id, name, label, slug, icon, description, default_blocks, allowed_blocks, settings, sort_order, status, created_at, updated_at

### content_category
id, content_type_id, parent_id, name, slug, description, image, meta_title, meta_description, meta_keywords, sort_order, status, created_at, updated_at, deleted_at
FK: content_type_id → content_type.id, parent_id → content_category.id (self-ref)

### content_tag
id, name, slug, description, meta_title, meta_description, usage_count, created_at

### content
id, content_type_id, category_id, author_id, title, slug, excerpt, featured_image, blocks, meta_title, meta_description, meta_keywords, status, is_featured, allow_comments, view_count, reading_time, published_at, created_at, updated_at, created_by, updated_by, deleted_at
FK: content_type_id → content_type.id, category_id → content_category.id, author_id → user.id

### content_tag_relation
content_id (PK), tag_id (PK)
FK: content_id → content.id, tag_id → content_tag.id

### content_comment
id, content_id, parent_id, user_id, author_name, author_email, body, status, ip_address, user_agent, created_at, updated_at, deleted_at
FK: content_id → content.id, parent_id → content_comment.id (self-ref), user_id → user.id

---

## Event Tables

### content_event
id, content_id, start_datetime, end_datetime, timezone, location_name, location_address, location_city, location_country, location_lat, location_lng, is_online, online_url, online_platform, visibility, password, registration_type, registration_deadline, capacity, waitlist_enabled, post_register_message, attendee_instructions, instructions_reveal, registration_questions, seat_layout_id, organizer_name, organizer_email, organizer_phone, event_status, cancellation_reason, created_at, updated_at
FK: content_id → content.id, seat_layout_id → event_seat_layout.id

### content_event_ticket
id, event_id, name, description, type, price, currency, min_donation, exchange_description, quantity_total, quantity_sold, per_order_min, per_order_max, available_from, available_until, requires_approval, visibility, invite_code, sort_order, status, created_at, updated_at
FK: event_id → content_event.id

### content_event_registration
id, event_id, ticket_id, user_id, guest_name, guest_email, guest_phone, quantity, status, payment_status, payment_method, payment_reference, amount_paid, currency, custom_answers, seat_id, confirmation_token, confirmation_sent_at, confirmed_at, check_in_token, checked_in_at, checked_in_by, notes, ip_address, user_agent, created_at, updated_at, cancelled_at, cancellation_reason
FK: event_id → content_event.id, ticket_id → content_event_ticket.id, user_id → user.id, seat_id → event_seat.id

### event_seat_layout
id, name, description, layout_type (grid/tables), layout_data (JSON), default_categories (JSON), total_seats, rows, columns, is_template, status, created_at, updated_at, created_by
FK: created_by → user.id
Notes: Seat layout templates. Grid type has configurable row labels (letters/numbers/roman/custom) and seat formats (concat/dash/template). Tables use numbered tables with seats per table.

### event_seat_category
id, layout_id, name, color (#hex), sort_order, status
FK: layout_id → event_seat_layout.id
Notes: Visual seat categories per layout (VIP, Regular, Economy). Pricing is handled by tickets via seat_category_id link.

### event_seat
id, layout_id, category_id, label (A1, T3-S4), row_name, seat_number, x_position, y_position, is_blocked, is_accessible, status
FK: layout_id → event_seat_layout.id, category_id → event_seat_category.id
Notes: Individual seats with grid positions. is_blocked for aisles/pillars, is_accessible for wheelchair spots.

---

## ChatBot Tables

### chatbot
id, name, title, description, system_prompt, welcome_message, display_type, provider, model, temperature, max_tokens_response, max_tokens_conversation, rate_limit_hour, rate_limit_day, content_awareness, url_patterns, allowed_roles, position, appearance, sort_order, status, created_at, updated_at, created_by, updated_by, deleted_at
FK: created_by → user.id, updated_by → user.id

### chatbot_analytics
id, chatbot_id, date, session_count, message_count, user_message_count, bot_message_count, token_input_count, token_output_count, estimated_cost, avg_response_time_ms, error_count
FK: chatbot_id → chatbot.id

---

## Marketing Tables

### testimonial
id, author_name, author_title, author_company, author_image, content, rating, source, source_url, is_featured, sort_order, status, created_at, updated_at, created_by
FK: created_by → user.id

### pricing_plan
id, name, slug, description, price, currency, billing_period, features, cta_text, cta_url, is_featured, is_popular, sort_order, status, created_at, updated_at, created_by
FK: created_by → user.id

### pixel
id, name, provider, pixel_id, consent_category, script_head, script_body, config, is_active, environment, sort_order, status, created_at, updated_at, created_by
FK: created_by → user.id

---

## Gallery Tables

### gallery
id, name, slug, description, cover_image, is_public, sort_order, status, created_at, updated_at, created_by
FK: created_by → user.id
Notes: Optional albums/collections for organizing images/videos. Enable via gallery.albums.enabled in config.

### gallery_item
id, gallery_id, file_id, type (image/video), url, video_provider, video_id, thumbnail_url, caption, alt_text, is_public, sort_order, status, created_at, updated_at, created_by
FK: gallery_id → gallery.id, file_id → file.id, created_by → user.id
Notes: Individual media items. Supports images (File or URL) and videos (YouTube, Vimeo, upload).

---

## Organization Tables

### organization
id, name, slug, logo_file_id, email, phone, website, description, address, meta_title, meta_description, meta_keywords, timezone, currency, locale, settings, features, subscription_plan_id, subscription_status, subscription_ends_at, stripe_customer_id, stripe_subscription_id, trial_ends_at, status, created_at, updated_at, created_by, deleted_at
FK: logo_file_id → file.id, subscription_plan_id → pricing_plan.id, created_by → user.id

### organization_member
id, organization_id, user_id, role, title, permissions, invited_by, invited_at, joined_at, status, created_at, updated_at
FK: organization_id → organization.id, user_id → user.id, invited_by → user.id

### organization_invitation
id, organization_id, email, role, token, message, invited_by, expires_at, accepted_at, declined_at, created_at
FK: organization_id → organization.id, invited_by → user.id

---

## Payment Tables

### payment_provider
id, organization_id, provider, name, is_default, is_test_mode, config, supported_currencies, supported_methods, webhook_secret, status, created_at, updated_at
FK: organization_id → organization.id

### payment_transaction
id, organization_id, provider_id, external_id, type, status, amount, currency, fee, net_amount, payment_method, payment_method_details, description, metadata, entity_type, entity_id, customer_email, customer_name, billing_address, refund_reason, refunded_amount, failure_code, failure_message, ip_address, user_agent, completed_at, created_at, updated_at
FK: organization_id → organization.id, provider_id → payment_provider.id

### payment_webhook_log
id, provider, event_type, event_id, payload, processed, process_result, created_at, processed_at

---

## Shop Tables

### product_category
id, organization_id, parent_id, name, slug, description, image, meta_title, meta_description, sort_order, is_visible, product_count, status, created_at, updated_at
FK: organization_id → organization.id, parent_id → product_category.id (self-ref)

### product
id, organization_id, category_id, sku, name, slug, short_description, description, type, price, compare_price, cost_price, currency, tax_rate, tax_included, track_inventory, quantity, low_stock_threshold, allow_backorder, weight, length, width, height, images, featured_image, digital_file, download_limit, download_expiry, service_duration, has_variants, variant_options, attributes, meta_title, meta_description, meta_keywords, is_featured, is_visible, sales_count, view_count, average_rating, review_count, status, published_at, created_by, updated_by, created_at, updated_at
FK: organization_id → organization.id, category_id → product_category.id, created_by → user.id, updated_by → user.id

### product_variant
id, product_id, sku, name, options, price, compare_price, cost_price, quantity, weight, image, is_default, sort_order, status, created_at, updated_at
FK: product_id → product.id

### cart
id, organization_id, user_id, session_id, product_id, variant_id, quantity, price, options, created_at, updated_at
FK: organization_id → organization.id, user_id → user.id, product_id → product.id, variant_id → product_variant.id

### shop_order
id, organization_id, order_number, user_id, customer_email, customer_name, customer_phone, billing_address, shipping_address, shipping_method, shipping_cost, subtotal, discount_amount, tax_amount, total, currency, coupon_code, coupon_id, payment_status, payment_method, transaction_id, status, notes, admin_notes, tracking_number, tracking_url, shipped_at, delivered_at, completed_at, canceled_at, cancel_reason, ip_address, user_agent, created_at, updated_at
FK: organization_id → organization.id, user_id → user.id, coupon_id → shop_coupon.id, transaction_id → payment_transaction.id

### shop_order_item
id, order_id, product_id, variant_id, sku, name, variant_name, quantity, unit_price, discount, tax_rate, tax_amount, subtotal, total, options, type, digital_file, download_count, download_expires_at, fulfillment_status, created_at
FK: order_id → shop_order.id, product_id → product.id, variant_id → product_variant.id

### shop_coupon
id, organization_id, code, name, description, type, value, currency, minimum_order, maximum_discount, usage_limit, usage_limit_per_user, used_count, applies_to, applicable_ids, exclude_sale_items, first_order_only, starts_at, expires_at, status, created_by, created_at, updated_at
FK: organization_id → organization.id, created_by → user.id

---

## Invoice Tables

### invoice
id, organization_id, invoice_number, reference, user_id, order_id, subscription_id, customer_email, customer_name, customer_company, customer_tax_id, billing_address, subtotal, discount_amount, tax_amount, total, currency, paid_amount, due_amount, status, notes, terms, footer, issue_date, due_date, sent_at, viewed_at, paid_at, canceled_at, pdf_path, created_by, created_at, updated_at
FK: organization_id → organization.id, user_id → user.id, order_id → shop_order.id, created_by → user.id

### invoice_item
id, invoice_id, product_id, description, quantity, unit, unit_price, discount, tax_rate, tax_amount, subtotal, total, sort_order, created_at
FK: invoice_id → invoice.id, product_id → product.id

### invoice_payment
id, invoice_id, transaction_id, amount, currency, method, reference, notes, paid_at, recorded_by, created_at
FK: invoice_id → invoice.id, transaction_id → payment_transaction.id, recorded_by → user.id

### subscription
id, organization_id, user_id, product_id, plan_name, external_id, external_customer_id, amount, currency, interval, interval_count, trial_ends_at, status, cancel_at_period_end, canceled_at, cancel_reason, current_period_start, current_period_end, billing_cycle_anchor, metadata, created_at, updated_at
FK: organization_id → organization.id, user_id → user.id, product_id → product.id

---

## Booking Tables

### booking_service
id, organization_id, product_id, name, slug, short_description, description, meta_title, meta_description, meta_keywords, duration, buffer_before, buffer_after, price, currency, price_type, min_price, max_participants, min_advance, max_advance, cancellation_policy, cancellation_hours, requires_confirmation, requires_payment, deposit_amount, color, image, location, location_type, online_meeting_url, notification_email, confirmation_message, reminder_hours, custom_questions, metadata, sort_order, is_featured, is_visible, status, created_by, updated_by, created_at, updated_at
FK: organization_id → organization.id, product_id → product.id, created_by → user.id, updated_by → user.id

### booking_availability
id, service_id, day_of_week, start_time, end_time, max_participants, is_active, valid_from, valid_until, created_at, updated_at
FK: service_id → booking_service.id

### booking_exception
id, service_id, organization_id, date, type, reason, start_time, end_time, max_participants, all_day, is_recurring, created_by, created_at, updated_at
FK: service_id → booking_service.id, organization_id → organization.id, created_by → user.id

### booking
id, organization_id, service_id, booking_number, user_id, customer_email, customer_name, customer_phone, customer_notes, custom_answers, date, start_time, end_time, duration, participants, price, currency, payment_status, payment_method, transaction_id, deposit_paid, status, confirmation_token, confirmed_at, canceled_at, cancel_reason, canceled_by, refund_amount, completed_at, check_in_at, check_in_token, admin_notes, location, online_meeting_url, reminder_sent_at, feedback_sent_at, rating, feedback, original_booking_id, rescheduled_to_id, ics_generated, ip_address, user_agent, metadata, created_at, updated_at
FK: organization_id → organization.id, service_id → booking_service.id, user_id → user.id, transaction_id → payment_transaction.id, original_booking_id → booking.id (self-ref), rescheduled_to_id → booking.id (self-ref)

---

## CRM Tables

### crm_contact_tag
id, organization_id, name, slug, color, description, usage_count, status, created_by, created_at, updated_at
FK: organization_id → organization.id, created_by → user.id

### crm_contact
id, organization_id, user_id, type, status, source, first_name, last_name, company, job_title, email, phone, mobile, website, address_line1, address_line2, city, state, postal_code, country, timezone, language, avatar_url, score, lifetime_value, order_count, last_order_at, last_contacted_at, last_activity_at, newsletter_subscribed, marketing_consent, gdpr_consent_at, notes, custom_fields, social_profiles, assigned_to, created_by, created_at, updated_at
FK: organization_id → organization.id, user_id → user.id, assigned_to → user.id, created_by → user.id

### crm_contact_tag_relation
contact_id (PK), tag_id (PK), created_at
FK: contact_id → crm_contact.id, tag_id → crm_contact_tag.id

### crm_contact_activity
id, contact_id, deal_id, type, direction, subject, description, outcome, scheduled_at, completed_at, duration_minutes, is_pinned, entity_type, entity_id, metadata, created_by, created_at, updated_at
FK: contact_id → crm_contact.id, deal_id → crm_deal.id, created_by → user.id

### crm_deal
id, organization_id, contact_id, name, value, currency, stage, probability, expected_close_date, actual_close_date, source, description, lost_reason, product_ids, assigned_to, last_activity_at, won_value, metadata, created_by, created_at, updated_at
FK: organization_id → organization.id, contact_id → crm_contact.id, assigned_to → user.id, created_by → user.id

---

## Community Tables

### community
id, organization_id, name, slug, description, meta_title, meta_description, meta_keywords, cover_image, icon, color, type, join_policy, features, settings, member_count, post_count, organization_count, channel_count, status, created_by, created_at, updated_at
FK: organization_id → organization.id, created_by → user.id

### community_member
id, community_id, user_id, role, status, notifications, joined_at, approved_by, approved_at, last_visited_at, post_count, created_at, updated_at
FK: community_id → community.id, user_id → user.id, approved_by → user.id

### community_organization
id, community_id, organization_id, role, tier, permissions, settings, member_count, invited_by, invited_at, approved_by, approved_at, joined_at, expires_at, status, created_at, updated_at
FK: community_id → community.id, organization_id → organization.id, invited_by → user.id, approved_by → user.id
Roles: sponsor, partner, member | Tiers: 1=basic, 2=plus, 3=premium

### community_channel
id, community_id, organization_id, name, slug, description, icon, color, type, visibility, settings, post_count, last_post_at, last_post_by, is_default, is_locked, sort_order, status, created_by, created_at, updated_at
FK: community_id → community.id, organization_id → organization.id (nullable), created_by → user.id, last_post_by → user.id
Types: discussion, announcements, files, events | Visibility: public, members, org_only, private

### community_organization_invitation
id, community_id, organization_id, role, token, message, invited_by, expires_at, accepted_at, declined_at, created_at
FK: community_id → community.id, organization_id → organization.id, invited_by → user.id

### community_post
id, community_id, channel_id, user_id, parent_id, type, title, content, content_html, attachments, poll_data, is_pinned, is_locked, like_count, reply_count, view_count, last_reply_at, last_reply_by, status, moderated_by, moderated_at, moderation_reason, ip_address, created_at, updated_at
FK: community_id → community.id, channel_id → community_channel.id, user_id → user.id, parent_id → community_post.id (self-ref), last_reply_by → user.id

### community_post_like
post_id (PK), user_id (PK), reaction, created_at
FK: post_id → community_post.id, user_id → user.id

### community_message
id, community_id, sender_id, recipient_id, thread_id, subject, content, attachments, is_read, read_at, sender_deleted, recipient_deleted, created_at
FK: community_id → community.id, sender_id → user.id, recipient_id → user.id

---

## Affiliate Tables

### affiliate
id, organization_id, user_id, code, status, commission_rate, commission_type, fixed_amount, cookie_days, payment_method, payment_details, minimum_payout, total_clicks, total_conversions, total_earned, total_paid, pending_balance, approved_at, approved_by, notes, created_at, updated_at
FK: organization_id → organization.id, user_id → user.id, approved_by → user.id

### affiliate_click
id, affiliate_id, landing_page, referrer, ip_address, user_agent, country, converted, conversion_id, conversion_type, converted_at, created_at
FK: affiliate_id → affiliate.id

### affiliate_commission
id, affiliate_id, click_id, order_id, subscription_id, description, order_amount, commission_rate, commission_amount, currency, status, approved_at, approved_by, rejection_reason, payout_id, created_at, updated_at
FK: affiliate_id → affiliate.id, click_id → affiliate_click.id, order_id → shop_order.id, subscription_id → subscription.id, approved_by → user.id, payout_id → affiliate_payout.id

### affiliate_payout
id, affiliate_id, amount, currency, payment_method, payment_details, transaction_id, status, processed_at, processed_by, notes, failure_reason, created_at, updated_at
FK: affiliate_id → affiliate.id, processed_by → user.id

---

## Variable Tables

### variable
id, variable_key, entity_type, data_type, name, description, placeholder, default_value, options, validation_rules, ui_config, variable_group, view_roles, edit_roles, show_in_settings, show_in_admin, is_required, is_system, is_encrypted, sort_order, status, created_at, created_by, updated_at, updated_by, deleted_at
FK: created_by → user.id, updated_by → user.id

### variable_value
id, variable_id, entity_type, entity_id, value, created_at, created_by, updated_at, updated_by
FK: variable_id → variable.id, created_by → user.id

---

## Email Campaign Tables

### email_campaign
id, organization_id, name, subject, preview_text, from_name, from_email, reply_to, content_blocks (JSON), content_html, content_text, linked_entity_type, linked_entity_id, type (manual/scheduled/automated), status (draft/scheduled/sending/sent/paused/cancelled), scheduled_at, started_at, completed_at, total_recipients, sent_count, failed_count, opened_count, clicked_count, unsubscribed_count, bounced_count, settings (JSON), created_at, updated_at, created_by, updated_by, deleted_at
FK: organization_id → organization.id, created_by → user.id, updated_by → user.id

### email_campaign_list
id, organization_id, name, description, criteria (JSON), recipient_count, last_synced_at, status, created_at, updated_at, created_by
FK: organization_id → organization.id, created_by → user.id

### email_campaign_recipient
id, campaign_id, subscriber_id, contact_id, user_id, email, name, merge_data (JSON), status (pending/queued/sent/failed/bounced/unsubscribed), email_log_id, queued_at, sent_at, opened_at, clicked_at, error_message
FK: campaign_id → email_campaign.id, subscriber_id → subscriber.id, contact_id → crm_contact.id, user_id → user.id, email_log_id → email_log.id
Unique: (campaign_id, email)

### email_campaign_list_campaign
campaign_id (PK), list_id (PK)
FK: campaign_id → email_campaign.id, list_id → email_campaign_list.id
