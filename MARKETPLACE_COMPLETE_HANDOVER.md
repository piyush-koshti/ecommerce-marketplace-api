# Complete Handover

Piyush Koshti - development - 2 January 2027 - 53411df

2 January 2027 | Account transfer | Piyush Koshti

C:/laragon/www/ecommerce-marketplace/api on development. HEAD and remote refs/heads/development 53411dfaf351b6094daccf922a7817b8e5acb10b. Remote default HEAD 82527762f5a6fe3700b2baead5a7e53a9d1b20d2. Clean start. No commit, push or release. Transfer the working documents separately from Git. Start with MARKETPLACE_COMPLETE_HANDOVER.md.

Historical original 43/44 locally verified, 15.12 incomplete. Supplementary 359/366 locally verified, six partial and one external. Combined register rows 402/410 with eight open rows. Supplement 17.3 depends on original 15.12. These are register counts only. No unique feature percentage or production acceptance inferred. Earlier 9-12 has 45 entries, 42 recorded complete and three external (9.3, 9.4, 9.9). Its overlapping work and the 13 audit delta rows (10 local, one partial QA, one deferred, one owner example) add zero to 402. IDs are scoped to their registers.

The latest recorded Customer Management run passed 238 tests and 4,326 assertions in 600.827 seconds on isolated SQLite. The focused 5 tests and 126 assertions are reported separately and are not added to the suite total. The prior baseline was 237 tests and 4,302 assertions. Dirty Pint, JavaScript syntax checks, Vite build and Git diff whitespace checks passed. Vite reported an optional fontaine warning.

Chromium covered List, View and Edit at 390, 768, 1024, 1440 and 1920 px. The 20 local PNGs in storage/app/customer-management-qa comprise five original lists and 15 updated pages. View and Edit were new. Group and export checks covered 390 and 768 px only.

See PHASE_15_FINAL_QA_REPORT.md lines 1218-1224 and the Customer management section of ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md. This review checked records and screenshot dimensions only. It did not rerun regression tests.

Dependency status is unverified for this transfer. Historical records include clean Composer runs and a report of eight advisories affecting four packages. The recorded zero npm vulnerabilities is also historical. The Customer Management report contains no fresh dependency audit. Neither audit was rerun.

UI-08 covers the customer listing, details, history, private notes, group assignment and independent account status controls. See MARKETPLACE_ADMIN_CHANGES.md for permission restrictions.

 Test Mode success observed. First open task is seller terms and invoice exception reconciliation. No approved rates inferred. 136 images imported, 311 deferred. This checkpoint takes precedence over older progress notes.

## Delivery

Eight new MARKETPLACE_ documents and two updated history files below are the intended uncommitted changes. Keep prior reports and guides. The repository alone omits local screenshots, incoming media, database and backup evidence. Transfer only authorized, sanitized artifacts. Never transfer .env, raw dumps, sessions or private uploads through chat.

- MARKETPLACE_COMPLETE_HANDOVER.md
- MARKETPLACE_LATEST_REQUIREMENTS.md
- MARKETPLACE_REQUIREMENT_STATUS.md
- MARKETPLACE_FRONTEND_CHANGES.md
- MARKETPLACE_ADMIN_CHANGES.md
- MARKETPLACE_PAYMENT_ISSUE_REPORT.md
- MARKETPLACE_PENDING_TASKS.md
- MARKETPLACE_LATEST_QA_REPORT.md
- CODEX_HANDOVER.txt
- DEVELOPMENT_PROGRESS.md

## Environment

PHP CLI 8.5.12, Laravel framework 13.46.0, Composer 2.11.2, MySQL client and server 8.4.13, Node v22.12.0, npm 10.9.0, PHPUnit 12.5.44. composer.json requests PHP ^8.3, Laravel ^13.17 and PHPUnit ^12.5.12. package.json requests Vite ^8.0.0, Tailwind ^4.0.0 and laravel-vite-plugin ^3.1 without Node or npm engines. Local ecommerce_marketplace uses MySQL, database queue and cache. phpunit.xml isolates SQLite in memory. Synthetic verified customer demo-qa-customer1@example.test and seller_owner demo-qa-seller1@example.test use /account/login, /account and /seller. API login POST /api/v1/auth/login. Admin /admin/login. No synthetic admin credentials verified.

## Catalogue and inventory

Master catalogue-image-manifest.json SHA-256 f5f3c4cdf63520059b32018541a327fb53c33a57d54ccad14f8737141ed9c078. Master summary {'total_units': 6712, 'excluded_units': 790, 'products': 100, 'eligible': 87, 'protected_ids': [2, 3, 6, 42, 54, 68, 76, 82, 84, 91, 92, 99, 100], 'categories': 12, 'brands': 4, 'variants': 870, 'allocated_units': 5922, 'product_images': 435, 'category_images': 12, 'total_images': 447}. Local storage/app/catalogue-refresh has 136 incoming WebPs, 136 matching filename checksums, 136 distinct hashes. Of 136 reconciliation paths, 136 match current selected media and category DB paths, 136 files found under storage/app/public and 0 distinct public hashes match incoming. app/Services/ClothingImport.php writes encoder output. Direct source and destination hashes are therefore not an integrity comparison for transformed files. Current encoded bytes versus the post-import baseline remain unverified. ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md records 107 original public files unchanged, 50 original variants retained as size M and 200 added. Product 28 has four views. The other 24 have five each.

Approved limited import covered 1, 4, 5 and 7-28. Current SQL grouped products -> product_variants -> seller_offers -> inventory_items shows 25 products, 250 variants, 1,787 on hand and zero reserved versus 75 products, 150 variants, 4,919 on hand and zero reserved. Total 6,706. Import baseline 1,790 + 4,922 = 6,712. January 1 stock_movements show 200 additions totaling 1,244 and 50 withdrawals totaling 1,244 plus six order commits totaling -6. This explains the net change. Do not reset stock. 124 product_media rows and 12 category paths account for 136 images. Remaining 311 deferred. Keep protected IDs and original media intact. DEVELOPMENT_PROGRESS.md records 96-table backup verification, one receipt and unchanged outside products and historical financial rows at import. No fresh restore or original byte-for-byte historical comparison here.

CatalogueImage.php checks GD WebP support, rejects decode failures, limits longest dimension to 1800 without enlargement and encodes at quality 84. Review resources/js/catalogue-image.js, product_media sort order, category image_path and gallery templates. Historical native boundary tests covered 5 and 10 MiB and one-byte overflow. No import or generation authorized.

## Release decision

Local development only. See PENDING_TASKS for next prompt and external gates, PAYMENT_ISSUE_REPORT for missing seller terms and invoice timing, LATEST_QA_REPORT for evidence limitations. The older local regression began at 7b1ce22. Commit 4edd132 records the workflow changes and 53411df adds customer detail and event templates. Verify a clean checkout before signoff.

## Current schema

96 tables. Nullable marked ?, keys and declared foreign references shown. Logical and JSON relationships require application checks.

|Table|Columns|
|---|---|
|addresses|id bigint unsigned PRI, user_id bigint unsigned MUL -> users.id, label varchar(40) , recipient_name varchar(150) , mobile varchar(20) , address_line_1 varchar(255) , address_line_2 varchar(255)? , landmark varchar(150)? , city varchar(100) , state varchar(100) , country_code varchar(2) , postal_code varchar(12) , is_default tinyint(1) , created_at timestamp? , updated_at timestamp? , is_default_billing tinyint(1) |
|adjustment_events|id bigint unsigned PRI, order_adjustment_id bigint unsigned MUL -> order_adjustments.id, actor_id bigint unsigned MUL -> users.id, status varchar(32) , reason varchar(500) , created_at timestamp |
|admin_notes|id bigint unsigned PRI, author_id bigint unsigned MUL -> users.id, customer_id bigint unsigned? MUL -> users.id, order_id bigint unsigned? MUL -> orders.id, body text , created_at timestamp |
|attributes|id bigint unsigned PRI, name varchar(150) , slug varchar(180) UNI, data_type varchar(30) , is_filterable tinyint(1) , created_at timestamp? , updated_at timestamp? , group_name varchar(100)? MUL, allowed_values json? |
|brands|id bigint unsigned PRI, name varchar(150) , slug varchar(180) UNI, description text? , is_active tinyint(1) MUL, created_at timestamp? , updated_at timestamp? , image_path varchar(255)? , meta_title varchar(160)? , meta_description varchar(320)? |
|cache|key varchar(255) PRI, value mediumtext , expiration bigint MUL|
|cache_locks|key varchar(255) PRI, owner varchar(255) , expiration bigint MUL|
|campaign_provider_events|id bigint unsigned PRI, receipt_id bigint unsigned MUL -> campaign_simulation_receipts.id, event_key char(36) UNI, outcome varchar(32) , created_at timestamp |
|campaign_simulation_receipts|id bigint unsigned PRI, delivery_id bigint unsigned UNI -> notice_deliveries.id, template_id bigint unsigned MUL -> notice_templates.id, delivery_key varchar(100) UNI, captured_at timestamp , created_at timestamp? , updated_at timestamp? |
|cart_items|id bigint unsigned PRI, cart_id bigint unsigned MUL -> carts.id, seller_offer_id bigint unsigned MUL -> seller_offers.id, quantity int unsigned , created_at timestamp? , updated_at timestamp? |
|carts|id bigint unsigned PRI, user_id bigint unsigned? MUL -> users.id, guest_token_hash char(64)? UNI, status varchar(20) MUL, expires_at timestamp? MUL, created_at timestamp? , updated_at timestamp? |
|catalogue_moderation_events|id bigint unsigned PRI, actor_id bigint unsigned MUL -> users.id, seller_offer_id bigint unsigned? MUL -> seller_offers.id, product_review_id bigint unsigned? MUL -> product_reviews.id, previous varchar(30) , status varchar(30) , reason text? , created_at timestamp |
|categories|id bigint unsigned PRI, parent_id bigint unsigned? MUL -> categories.id, name varchar(150) , slug varchar(180) UNI, description text? , is_active tinyint(1) MUL, sort_order int unsigned , created_at timestamp? , updated_at timestamp? , image_path varchar(255)? , meta_title varchar(160)? , meta_description varchar(320)? , featured_position int unsigned? MUL, featured_from datetime? , featured_until datetime? |
|category_attributes|id bigint unsigned PRI, category_id bigint unsigned MUL -> categories.id, attribute_id bigint unsigned MUL -> attributes.id, is_required tinyint(1) , is_filterable tinyint(1) , sort_order int unsigned , created_at timestamp? , updated_at timestamp? |
|checkout_items|id bigint unsigned PRI, checkout_session_id bigint unsigned MUL -> checkout_sessions.id, seller_offer_id bigint unsigned MUL -> seller_offers.id, quantity int unsigned , product_name varchar(255) , variant_name varchar(255)? , seller_name varchar(255) , seller_sku varchar(100) , unit_price decimal(12,2) , line_total decimal(12,2) , created_at timestamp? , updated_at timestamp? |
|checkout_rules|id bigint unsigned PRI, scope bigint unsigned , type varchar(16) MUL, code varchar(64) , coupon_code varchar(40)? UNI, settings json , created_at timestamp? , updated_at timestamp? |
|checkout_sessions|id bigint unsigned PRI, public_id char(36) UNI, user_id bigint unsigned? MUL -> users.id, cart_id bigint unsigned MUL -> carts.id, address_id bigint unsigned? MUL -> addresses.id, status varchar(20) MUL, currency char(3) , subtotal decimal(12,2) , discount_total decimal(12,2) , shipping_total decimal(12,2) , tax_total decimal(12,2) , grand_total decimal(12,2) , pricing_snapshot json , expires_at timestamp MUL, created_at timestamp? , updated_at timestamp? |
|cod_collections|id bigint unsigned PRI, seller_order_id bigint unsigned UNI -> seller_orders.id, actor_id bigint unsigned MUL -> users.id, amount_minor bigint unsigned , reference varchar(100) UNI, created_at timestamp |
|commission_rule_events|id bigint unsigned PRI, commission_rule_id bigint unsigned MUL -> commission_rules.id, actor_id bigint unsigned MUL -> users.id, active tinyint(1) , reason varchar(500) , created_at timestamp |
|commission_rules|id bigint unsigned PRI, seller_account_id bigint unsigned? MUL -> seller_accounts.id, category_id bigint unsigned? MUL -> categories.id, actor_id bigint unsigned MUL -> users.id, rate_bps smallint unsigned , hold_days smallint unsigned , created_at timestamp , priority int unsigned , effective_from datetime? , effective_until datetime? |
|coupon_redemptions|id bigint unsigned PRI, checkout_rule_id bigint unsigned MUL -> checkout_rules.id, order_id bigint unsigned UNI -> orders.id, customer_key char(64) , created_at timestamp |
|customer_field_answers|id bigint unsigned PRI, field_id bigint unsigned MUL -> customer_fields.id, user_id bigint unsigned MUL -> users.id, address_key bigint unsigned , answer text? , created_at timestamp? , updated_at timestamp? |
|customer_fields|id bigint unsigned PRI, context varchar(20) MUL, label varchar(100) , kind varchar(20) , choices json , required tinyint(1) , active tinyint(1) , position smallint unsigned , revision int unsigned , created_at timestamp? , updated_at timestamp? |
|customer_groups|id bigint unsigned PRI, name varchar(100) UNI, description varchar(500)? , active tinyint(1) , default_slot tinyint(1)? UNI, revision int unsigned , created_at timestamp? , updated_at timestamp? |
|customer_memberships|user_id bigint unsigned PRI -> users.id, group_id bigint unsigned? MUL -> customer_groups.id|
|customer_profiles|id bigint unsigned PRI, user_id bigint unsigned UNI -> users.id, first_name varchar(100)? , last_name varchar(100)? , created_at timestamp? , updated_at timestamp? |
|data_operations|id bigint unsigned PRI, user_id bigint unsigned MUL -> users.id, seller_account_id bigint unsigned MUL -> seller_accounts.id, operation_type varchar(40) , status varchar(20) MUL, source_path varchar(255)? , result_path varchar(255)? , summary json? , started_at timestamp? , completed_at timestamp? , created_at timestamp? , updated_at timestamp? |
|email_otps|id bigint unsigned PRI, email varchar(255) MUL, otp_hash varchar(255) , expires_at timestamp , attempts tinyint unsigned , consumed_at timestamp? , created_at timestamp? , updated_at timestamp? |
|failed_jobs|id bigint unsigned PRI, uuid varchar(255) UNI, connection varchar(255) MUL, queue varchar(255) , payload longtext , exception longtext , failed_at timestamp |
|gift_voucher_redemptions|id bigint unsigned PRI, voucher_id bigint unsigned MUL -> gift_vouchers.id, request_key char(36) UNI, amount_minor bigint unsigned , remaining_minor bigint unsigned , created_at timestamp |
|gift_vouchers|id bigint unsigned PRI, request_key char(36) UNI, actor_id bigint unsigned MUL -> users.id, code_hash char(64) UNI, suffix char(4) , recipient text , value_minor bigint unsigned , currency char(3) , issue_on date , expires_on date? , enabled tinyint(1) , synthetic tinyint(1) , revision int unsigned , created_at timestamp? , updated_at timestamp? |
|inventory_items|id bigint unsigned PRI, seller_offer_id bigint unsigned UNI -> seller_offers.id, quantity_on_hand int unsigned , quantity_reserved int unsigned , quantity_damaged int unsigned , quantity_returned int unsigned , quantity_in_transit int unsigned , low_stock_threshold int unsigned , lock_version int unsigned , created_at timestamp? , updated_at timestamp? |
|invoice_sequences|series varchar(10) PRI, last_number bigint unsigned |
|invoice_versions|id bigint unsigned PRI, order_id bigint unsigned MUL -> orders.id, seller_order_id bigint unsigned? MUL -> seller_orders.id, document_key varchar(80) MUL, version int unsigned , number varchar(16) UNI, snapshot longtext , created_at timestamp |
|job_batches|id varchar(255) PRI, name varchar(255) , total_jobs int , pending_jobs int , failed_jobs int , failed_job_ids longtext , options mediumtext? , cancelled_at int? , created_at int , finished_at int? |
|jobs|id bigint unsigned PRI, queue varchar(255) MUL, payload longtext , attempts smallint unsigned , reserved_at int unsigned? , available_at int unsigned , created_at int unsigned |
|ledger_accounts|id bigint unsigned PRI, code varchar(60) UNI, name varchar(120) , account_type varchar(30) , is_system tinyint(1) , created_at timestamp? , updated_at timestamp? |
|ledger_entries|id bigint unsigned PRI, transaction_group char(36) MUL, ledger_account_id bigint unsigned MUL -> ledger_accounts.id, order_id bigint unsigned? MUL -> orders.id, payment_transaction_id bigint unsigned? MUL -> payment_transactions.id, entry_type varchar(30) , debit decimal(12,2) , credit decimal(12,2) , currency varchar(3) , description varchar(255) , posted_at timestamp , created_at timestamp? , updated_at timestamp? |
|marketing_campaigns|id bigint unsigned PRI, name varchar(100) UNI, template_id bigint unsigned MUL -> notice_templates.id, group_id bigint unsigned? MUL -> customer_groups.id, actor_id bigint unsigned MUL -> users.id, archived_at timestamp? , created_at timestamp? , updated_at timestamp? |
|marketplace_audits|id bigint unsigned PRI, actor_id bigint unsigned? MUL, action varchar(160) MUL, method varchar(10) , entities json , transition varchar(40)? , response_status smallint unsigned , created_at timestamp MUL|
|marketplace_preferences|id bigint unsigned PRI, actor_id bigint unsigned MUL -> users.id, settings json , created_at timestamp |
|migrations|id int unsigned PRI, migration varchar(255) , batch int |
|notice_deliveries|id bigint unsigned PRI, user_id bigint unsigned MUL -> users.id, event_key varchar(100) , channel varchar(16) , status varchar(24) MUL, attempts int unsigned , message varchar(500) , mandatory tinyint(1) , marketing tinyint(1) , created_at timestamp? , updated_at timestamp? , email_snapshot json? , available_at datetime? , reminder_cart_id bigint unsigned? MUL, reminded_at timestamp? |
|notice_templates|id bigint unsigned PRI, topic varchar(40) MUL, channel varchar(16) , body varchar(500) , active tinyint(1) , actor_id bigint unsigned MUL -> users.id, created_at timestamp , template_name varchar(100)? , subject varchar(160)? , html_body text? |
|notification_preferences|user_id bigint unsigned PRI -> users.id, email tinyint(1) , sms tinyint(1) , whatsapp tinyint(1) , in_app tinyint(1) , marketing tinyint(1) , updated_at timestamp , marketing_suppressed_at timestamp? MUL|
|notifications|id char(36) PRI, type varchar(255) , notifiable_type varchar(255) MUL, notifiable_id bigint unsigned , data text , read_at timestamp? , created_at timestamp? , updated_at timestamp? |
|order_adjustments|id bigint unsigned PRI, seller_order_id bigint unsigned MUL -> seller_orders.id, payment_intent_id bigint unsigned? MUL -> payment_intents.id, requested_by bigint unsigned MUL -> users.id, kind varchar(20) , status varchar(32) , previous_status varchar(30) , amount_minor bigint unsigned , shipping_minor bigint unsigned , lines json , evidence varchar(255)? , refund_reference varchar(255)? UNI, created_at timestamp? , updated_at timestamp? |
|order_customer_notes|id bigint unsigned PRI, order_id bigint unsigned MUL -> orders.id, author_id bigint unsigned MUL -> users.id, body text , created_at timestamp |
|order_items|id bigint unsigned PRI, seller_order_id bigint unsigned MUL -> seller_orders.id, seller_offer_id bigint unsigned? MUL -> seller_offers.id, product_variant_id bigint unsigned MUL -> product_variants.id, product_name varchar(255) , variant_name varchar(255)? , seller_name varchar(255) , seller_sku varchar(100) , quantity int unsigned , unit_price decimal(12,2) , line_total decimal(12,2) , tax_snapshot json? , created_at timestamp? , updated_at timestamp? |
|order_status_history|id bigint unsigned PRI, order_id bigint unsigned MUL -> orders.id, seller_order_id bigint unsigned? MUL -> seller_orders.id, actor_id bigint unsigned? MUL -> users.id, from_status varchar(30)? , to_status varchar(30) , source varchar(30) , reason varchar(500)? , created_at timestamp? , updated_at timestamp? |
|orders|id bigint unsigned PRI, order_number varchar(40) UNI, user_id bigint unsigned? MUL -> users.id, checkout_session_id bigint unsigned UNI -> checkout_sessions.id, status varchar(30) MUL, payment_status varchar(30) MUL, payment_method varchar(30) , currency char(3) , subtotal decimal(12,2) , discount_total decimal(12,2) , shipping_total decimal(12,2) , tax_total decimal(12,2) , grand_total decimal(12,2) , shipping_address_snapshot json , placed_at timestamp , created_at timestamp? , updated_at timestamp? , billing_address_snapshot json? , pricing_snapshot json? , guest_email varchar(255)? |
|password_reset_tokens|email varchar(255) PRI, token varchar(255) , created_at timestamp? |
|payment_intents|id bigint unsigned PRI, order_id bigint unsigned? MUL -> orders.id, provider varchar(50) MUL, provider_reference varchar(255)? UNI, status varchar(30) MUL, amount decimal(12,2) , currency char(3) , provider_payload json? , created_at timestamp? , updated_at timestamp? , checkout_session_id bigint unsigned? MUL -> checkout_sessions.id, cart_id bigint unsigned? UNI -> carts.id, attempt_id char(36)? UNI, environment varchar(10)? , method varchar(30)? , amount_minor bigint unsigned? , provider_payment_id varchar(255)? UNI, failure_code varchar(50)? , failure_description varchar(255)? , authorized_at timestamp? , captured_at timestamp? , failed_at timestamp? , reconciled_at timestamp? |
|payment_reviews|id bigint unsigned PRI, payment_intent_id bigint unsigned MUL -> payment_intents.id, actor_id bigint unsigned MUL -> users.id, finding varchar(255) , decision varchar(255) , reason varchar(500) , created_at timestamp |
|payment_transactions|id bigint unsigned PRI, payment_intent_id bigint unsigned MUL -> payment_intents.id, provider_transaction_id varchar(255)? UNI, transaction_type varchar(30) , status varchar(30) , amount decimal(12,2) , safe_response json? , created_at timestamp? , updated_at timestamp? |
|payment_webhook_events|id bigint unsigned PRI, provider varchar(50) MUL, event_id varchar(150) , event_type varchar(100) , processing_status varchar(20) , safe_payload json? , processed_at timestamp? , created_at timestamp? , updated_at timestamp? |
|payout_events|id bigint unsigned PRI, seller_payout_id bigint unsigned MUL -> seller_payouts.id, actor_id bigint unsigned MUL -> users.id, status varchar(24) , reason varchar(500) , created_at timestamp |
|permissions|id bigint unsigned PRI, name varchar(150) UNI, module varchar(100) MUL, display_name varchar(150) , description text? , created_at timestamp? , updated_at timestamp? |
|personal_access_tokens|id bigint unsigned PRI, tokenable_type varchar(255) MUL, tokenable_id bigint unsigned , name text , token varchar(64) UNI, abilities text? , last_used_at timestamp? , expires_at timestamp? MUL, created_at timestamp? , updated_at timestamp? |
|product_media|id bigint unsigned PRI, product_id bigint unsigned MUL -> products.id, disk varchar(40) , path varchar(500) , mime_type varchar(100) , size_bytes bigint unsigned , alt_text varchar(250)? , sort_order int unsigned , created_at timestamp? , updated_at timestamp? |
|product_reviews|id bigint unsigned PRI, product_id bigint unsigned MUL -> products.id, user_id bigint unsigned MUL -> users.id, order_item_id bigint unsigned MUL -> order_items.id, rating tinyint unsigned , body text , status varchar(16) MUL, moderator_id bigint unsigned? MUL -> users.id, reason varchar(500)? , created_at timestamp? , updated_at timestamp? |
|product_variants|id bigint unsigned PRI, product_id bigint unsigned MUL -> products.id, name varchar(180)? , attribute_values json? , barcode varchar(100)? MUL, weight_grams int unsigned? , length_mm int unsigned? , width_mm int unsigned? , height_mm int unsigned? , is_active tinyint(1) MUL, created_at timestamp? , updated_at timestamp? |
|products|id bigint unsigned PRI, created_by_seller_account_id bigint unsigned? MUL -> seller_accounts.id, category_id bigint unsigned MUL -> categories.id, brand_id bigint unsigned? MUL -> brands.id, created_by bigint unsigned MUL -> users.id, approved_by bigint unsigned? MUL -> users.id, name varchar(220) , slug varchar(240) UNI, description longtext? , tax_classification_code varchar(80)? , status varchar(30) MUL, moderation_note text? , submitted_at timestamp? , approved_at timestamp? , created_at timestamp? , updated_at timestamp? , featured_position int unsigned? MUL, featured_from datetime? , featured_until datetime? , meta_title varchar(160)? , meta_description varchar(320)? |
|refund_submissions|id bigint unsigned PRI, order_adjustment_id bigint unsigned UNI -> order_adjustments.id, actor_id bigint unsigned MUL -> users.id, request_key char(36) UNI, amount_minor bigint unsigned , provider_reference varchar(100)? UNI, status varchar(24) , created_at timestamp? , updated_at timestamp? |
|replacements|id bigint unsigned PRI, order_item_id bigint unsigned UNI -> order_items.id, quantity int unsigned , status varchar(20) , shipment_reference varchar(80)? UNI, reservation_id bigint unsigned? UNI -> stock_reservations.id, created_at timestamp? , updated_at timestamp? |
|role_permissions|id bigint unsigned PRI, role_id bigint unsigned MUL -> roles.id, permission_id bigint unsigned MUL -> permissions.id, created_at timestamp? , updated_at timestamp? |
|roles|id bigint unsigned PRI, name varchar(100) UNI, group_key varchar(50) MUL, display_name varchar(150) , description text? , is_system tinyint(1) , created_at timestamp? , updated_at timestamp? |
|seller_accounts|id bigint unsigned PRI, legal_business_name varchar(200) , display_name varchar(200)? , slug varchar(220) UNI, business_type varchar(80)? , contact_email varchar(255)? , contact_mobile varchar(20)? , status varchar(30) MUL, reviewed_by bigint unsigned? MUL -> users.id, submitted_at timestamp? , reviewed_at timestamp? , reviewer_note text? , created_at timestamp? , updated_at timestamp? |
|seller_group_memberships|seller_account_id bigint unsigned PRI -> seller_accounts.id, seller_group_id bigint unsigned? MUL -> seller_groups.id, revision int unsigned , created_at timestamp? , updated_at timestamp? |
|seller_groups|id bigint unsigned PRI, name varchar(100) UNI, created_at timestamp? , updated_at timestamp? |
|seller_ledger|id bigint unsigned PRI, seller_account_id bigint unsigned MUL -> seller_accounts.id, seller_order_id bigint unsigned MUL -> seller_orders.id, order_adjustment_id bigint unsigned? UNI -> order_adjustments.id, event_key varchar(255) UNI, amount_minor bigint , commission_minor bigint? , hold_days smallint unsigned? , lines json , created_at timestamp |
|seller_offers|id bigint unsigned PRI, seller_account_id bigint unsigned MUL -> seller_accounts.id, product_variant_id bigint unsigned MUL -> product_variants.id, seller_sku varchar(100) , condition varchar(40) , price decimal(12,2) , dispatch_sla_days smallint unsigned? , status varchar(30) MUL, created_at timestamp? , updated_at timestamp? |
|seller_orders|id bigint unsigned PRI, order_id bigint unsigned MUL -> orders.id, seller_account_id bigint unsigned MUL -> seller_accounts.id, seller_order_number varchar(50) UNI, status varchar(30) MUL, created_at timestamp? , updated_at timestamp? |
|seller_payouts|id bigint unsigned PRI, seller_account_id bigint unsigned MUL -> seller_accounts.id, seller_profile_id bigint unsigned MUL -> seller_profiles.id, requested_by bigint unsigned MUL -> users.id, request_key char(36) UNI, amount_minor bigint unsigned , status varchar(24) , created_at timestamp? , updated_at timestamp? , seller_settlement_id bigint unsigned? MUL -> seller_settlements.id|
|seller_profiles|id bigint unsigned PRI, seller_account_id bigint unsigned MUL -> seller_accounts.id, submitted_by bigint unsigned MUL -> users.id, details longtext , status varchar(20) , reason varchar(500)? , reviewed_by bigint unsigned? MUL -> users.id, reviewed_at timestamp? , created_at timestamp |
|seller_settlements|id bigint unsigned PRI, seller_account_id bigint unsigned MUL -> seller_accounts.id, created_by bigint unsigned MUL -> users.id, reviewed_by bigint unsigned? MUL -> users.id, status varchar(20) MUL, reason varchar(500)? , net_minor bigint , created_at timestamp? , updated_at timestamp? |
|seller_users|id bigint unsigned PRI, seller_account_id bigint unsigned MUL -> seller_accounts.id, user_id bigint unsigned MUL -> users.id, membership_role varchar(20) , status varchar(20) MUL, assigned_by bigint unsigned? MUL -> users.id, created_at timestamp? , updated_at timestamp? , permissions json? |
|sessions|id varchar(255) PRI, user_id bigint unsigned? MUL, ip_address varchar(45)? , user_agent text? , payload longtext , last_activity int MUL|
|settlement_entries|id bigint unsigned PRI, seller_settlement_id bigint unsigned MUL -> seller_settlements.id, ledger_id bigint unsigned MUL -> seller_ledger.id, claimed_ledger_id bigint unsigned? UNI|
|shipment_items|id bigint unsigned PRI, shipment_id bigint unsigned MUL -> shipments.id, order_item_id bigint unsigned MUL -> order_items.id, quantity int unsigned , created_at timestamp? , updated_at timestamp? |
|shipments|id bigint unsigned PRI, seller_order_id bigint unsigned MUL -> seller_orders.id, carrier_name varchar(100) MUL, tracking_number varchar(150)? , status varchar(30) MUL, shipped_at timestamp? , delivered_at timestamp? , created_at timestamp? , updated_at timestamp? |
|shopping_lists|id bigint unsigned PRI, owner varchar(50) MUL, kind varchar(12) , product_id bigint unsigned MUL -> products.id, target_id bigint unsigned , quantity int unsigned , created_at timestamp |
|stock_movements|id bigint unsigned PRI, inventory_item_id bigint unsigned MUL -> inventory_items.id, actor_id bigint unsigned? MUL -> users.id, movement_type varchar(40) , reason varchar(500) , reference_type varchar(100)? , reference_id varchar(100)? , quantity_change int unsigned , quantity_before int unsigned , quantity_after int unsigned , created_at timestamp? , updated_at timestamp? |
|stock_reservations|id bigint unsigned PRI, inventory_item_id bigint unsigned MUL -> inventory_items.id, reference_type varchar(80) MUL, reference_id varchar(100) , quantity int unsigned , status varchar(20) MUL, expires_at timestamp MUL, committed_at timestamp? , released_at timestamp? , created_at timestamp? , updated_at timestamp? |
|store_locations|id bigint unsigned PRI, code varchar(64) UNI, seller_account_id bigint unsigned? MUL -> seller_accounts.id, name varchar(120) , address varchar(500) , contact varchar(180) , hours varchar(240) , active tinyint(1) MUL, revision int unsigned , created_at timestamp? , updated_at timestamp? , country varchar(80)? , region_state varchar(80)? , zone varchar(80)? , service_language varchar(80)? |
|storefront_content|id bigint unsigned PRI, kind varchar(16) MUL, slug varchar(100) UNI, title varchar(160) , body text , destination varchar(255)? , desktop varchar(255)? , mobile varchar(255)? , meta_title varchar(160)? , meta_description varchar(320)? , position int unsigned , active tinyint(1) , starts_at datetime? , ends_at datetime? , version int unsigned , created_at timestamp? , updated_at timestamp? |
|storefront_visits|id bigint unsigned PRI, fingerprint char(64) UNI, started_at datetime MUL, seen_at datetime MUL|
|support_messages|id bigint unsigned PRI, support_ticket_id bigint unsigned MUL -> support_tickets.id, author_id bigint unsigned MUL -> users.id, kind varchar(20) , body text , created_at timestamp |
|support_tickets|id bigint unsigned PRI, customer_id bigint unsigned MUL -> users.id, order_id bigint unsigned? MUL -> orders.id, agent_id bigint unsigned? MUL -> users.id, subject varchar(160) , category varchar(30) , priority varchar(16) , status varchar(16) MUL, version int unsigned , created_at timestamp? , updated_at timestamp? |
|user_roles|id bigint unsigned PRI, user_id bigint unsigned MUL -> users.id, role_id bigint unsigned MUL -> roles.id, assigned_by bigint unsigned? MUL -> users.id, created_at timestamp? , updated_at timestamp? |
|users|id bigint unsigned PRI, name varchar(255) , email varchar(255) UNI, mobile varchar(20)? UNI, email_verified_at timestamp? , password varchar(255) , remember_token varchar(100)? , created_at timestamp? , updated_at timestamp? , suspended_at timestamp? MUL, admin_session_version bigint unsigned |
|visit_quotes|visit_id bigint unsigned MUL -> storefront_visits.id, checkout_session_id bigint unsigned PRI -> checkout_sessions.id|
|voucher_funding_references|id bigint unsigned PRI, reference char(36) UNI, amount_minor bigint unsigned , currency char(3) , source varchar(255) , synthetic tinyint(1) , approved_at timestamp? , voucher_id bigint unsigned? UNI -> gift_vouchers.id, recipient_id bigint unsigned? MUL -> users.id, approver_id bigint unsigned? MUL -> users.id, liability_owner varchar(255)? , claimed_at timestamp? , cancelled_at timestamp? , created_at timestamp? , updated_at timestamp? |
|voucher_ledger_entries|id bigint unsigned PRI, voucher_id bigint unsigned MUL -> gift_vouchers.id, funding_id bigint unsigned MUL -> voucher_funding_references.id, actor_id bigint unsigned MUL -> users.id, event_key varchar(100) UNI, kind varchar(24) , delta_minor bigint , amount_minor bigint unsigned , order_id bigint unsigned? UNI -> orders.id, other_minor bigint unsigned? , payment_reference varchar(100)? UNI, original_id bigint unsigned? UNI -> voucher_ledger_entries.id, reason varchar(255)? , created_at timestamp |
|wishlist_items|id bigint unsigned PRI, wishlist_id bigint unsigned MUL -> wishlists.id, product_id bigint unsigned MUL -> products.id, created_at timestamp? , updated_at timestamp? |
|wishlists|id bigint unsigned PRI, user_id bigint unsigned MUL -> users.id, name varchar(100) , created_at timestamp? , updated_at timestamp? |

## Applied migrations under database/migrations

71 recorded.

- 0001_01_01_000000_create_users_table.php
- 0001_01_01_000001_create_cache_table.php
- 0001_01_01_000002_create_jobs_table.php
- 2026_11_15_162215_create_personal_access_tokens_table.php
- 2026_11_16_165003_add_mobile_to_users_table.php
- 2026_11_17_182837_create_email_otps_table.php
- 2026_11_21_120635_create_roles_table.php
- 2026_11_21_120636_create_permissions_table.php
- 2026_11_21_120637_create_user_roles_table.php
- 2026_11_21_120639_create_role_permissions_table.php
- 2026_11_21_130000_create_seller_accounts_table.php
- 2026_11_21_130001_create_seller_users_table.php
- 2026_11_21_130002_create_customer_profiles_table.php
- 2026_11_21_130003_create_addresses_table.php
- 2026_11_21_130004_create_categories_table.php
- 2026_11_21_130005_create_brands_table.php
- 2026_11_21_130006_create_attributes_table.php
- 2026_11_21_130007_create_category_attributes_table.php
- 2026_11_21_140000_create_products_table.php
- 2026_11_21_140001_create_product_variants_table.php
- 2026_11_21_140002_create_product_media_table.php
- 2026_11_21_140003_create_seller_offers_table.php
- 2026_11_21_140004_create_inventory_items_table.php
- 2026_11_21_140005_create_stock_movements_table.php
- 2026_11_21_140006_create_stock_reservations_table.php
- 2026_11_21_150000_create_shopping_checkout_order_finance_tables.php
- 2026_11_21_160000_create_marketplace_operations_tables.php
- 2026_12_04_000001_add_default_billing_to_addresses.php
- 2026_12_10_000001_add_checkout_pricing_rules.php
- 2026_12_12_000001_extend_payment_intents_for_razorpay.php
- 2026_12_14_193544_create_order_adjustments_table.php
- 2026_12_14_194842_create_cod_collections_table.php
- 2026_12_14_195158_create_invoice_versions_table.php
- 2026_12_14_202732_create_notification_preferences_table.php
- 2026_12_14_203742_create_product_reviews_table.php
- 2026_12_14_204134_create_shopping_lists_table.php
- 2026_12_14_204715_create_marketplace_audits_table.php
- 2026_12_14_204935_create_seller_profiles_table.php
- 2026_12_14_205631_add_permissions_to_seller_users_table.php
- 2026_12_14_210534_create_seller_finance_tables.php
- 2026_12_15_172644_support_split_shipments_and_protect_marketplace_history.php
- 2026_12_15_173849_create_refund_submissions_table.php
- 2026_12_15_174952_index_marketplace_activity_for_portal.php
- 2026_12_17_171612_add_suspended_at_to_users_table.php
- 2026_12_17_175856_create_admin_notes_table.php
- 2026_12_17_182316_add_catalogue_display_and_variant_configuration.php
- 2026_12_17_182927_add_finance_review_workflows.php
- 2026_12_18_174342_create_catalogue_moderation_events_table.php
- 2026_12_18_175938_create_support_tickets_and_messages.php
- 2026_12_18_180504_create_notice_templates_table.php
- 2026_12_18_181216_create_storefront_content_table.php
- 2026_12_18_181558_create_marketplace_preferences_and_product_metadata.php
- 2026_12_19_212738_create_storefront_visits_table.php
- 2026_12_19_213914_create_customer_groups_table.php
- 2026_12_19_215557_create_customer_fields_table.php
- 2026_12_19_221235_create_gift_vouchers_table.php
- 2026_12_19_222327_create_store_locations_table.php
- 2026_12_19_223825_create_order_customer_notes_table.php
- 2026_12_19_224349_add_region_fields_to_store_locations_table.php
- 2026_12_19_225751_add_marketing_suppression_to_notification_preferences_table.php
- 2026_12_19_230927_add_email_draft_fields_and_create_marketing_campaigns.php
- 2026_12_20_141341_create_seller_groups_table.php
- 2026_12_22_163722_add_finance_review_links.php
- 2026_12_25_192535_add_email_snapshot_to_notice_deliveries_table.php
- 2026_12_25_195751_add_available_at_to_notice_deliveries_table.php
- 2026_12_26_172120_create_voucher_funding_references_table.php
- 2026_12_26_172406_add_reminder_cart_to_notice_deliveries_table.php
- 2026_12_26_172730_create_replacements_table.php
- 2026_12_27_045313_create_campaign_simulation_receipts_table.php
- 2026_12_27_053313_create_voucher_ledger_entries_table.php
- 2026_12_27_053314_create_campaign_provider_events_table.php
