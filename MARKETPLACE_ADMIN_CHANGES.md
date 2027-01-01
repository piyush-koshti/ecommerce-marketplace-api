# Admin Changes

Piyush Koshti - development - 2 January 2027 - 53411df

## UI-08 customer management

Operations > Customers uses routes/web.php, app/Http/Controllers/AdminPortalController.php and resources/views/admin/{portal,customer,customer-events}.blade.php. User::customerAccounts excludes seller and staff identities. RequireAdminSession records successful customer access. The following permissions apply within the admin session.

- GET /admin/customers requires customers.view. Filter by ID, name, group or status. The paginated list excludes notes and addresses. CSV and XLSX group totals additionally require reports.view.
- GET /admin/customers/{customer} requires customers.view. View shows registration, verification, group and saved shipping or billing localities. Street lines stay hidden. Only super_admin with orders.manage sees contact details and active custom answers.
- GET /admin/customers/{customer}/history requires customers.view and orders.view. Linked orders, adjustments, returns and refund statuses exclude gateway references. Support tickets require support.view and super_admin or support_agent. Orders, tickets and notes paginate independently.
- Private notes are internal to super_admin, operations_admin and support_agent with customers.view. POST /admin/notes/customer/{record} requires a nonempty string of at most 1,000 characters. Render escaped text and audit the author. Customer-facing order messages are separate.
- GET /admin/customers/{customer}/edit and PATCH /admin/customers/{customer}/membership require customers.view and customers.update. Choose an active group or Follow default. Existing inactive assignments persist until replaced. Cancel returns to View.
- PATCH /admin/customers/{customer} requires customers.update and the administrator's current password. Confirm the customer ID in the UI. Active and suspended are the allowed states. A repeated state returns 409. The action clears remember credentials, revokes tokens and records the change without saving a pending group selection. Mutations retain CSRF protection and throttling.
- Personal information, addresses and custom answers stay read-only. No new role, password or verification editing rights. See ADMIN_PANEL_USER_GUIDE.md and tests/Feature/AdminPortalTest.php for procedures and access checks.

Chromium covered List, View and Edit at 390, 768, 1024, 1440 and 1920 px. The 20 local PNGs in storage/app/customer-management-qa comprise five original lists and 15 updated pages. View and Edit were new. Group and export checks covered 390 and 768 px only.

## Administration

/admin/login uses the web session. Check both role and permission on direct requests. Navigation visibility alone cannot enforce access. Overview, storefront content, marketing, notices, customer management, seller review, catalogue, commerce, support, reporting, settings and finance use conditional links. Shared admin-shell, admin-icon, admin.js and app.css supply the sidebar, breadcrumb, dialogs, labels and narrow layouts. Menu uses lg:hidden. Inspect focus, overflow and keyboard access on tables, expanded filters and drawers. Compare filtered totals before export and preserve query parameters across pages. Check import preview and row errors before applying changes. Keep approval, record detail and edit permissions separate.

Customers now separates list, View, Edit and events. Group assignment and status changes remain distinct. Verify mixed-role denial, escaped private notes, restricted addresses, adjustment history, CSV and XLSX totals. Review ADMIN_PANEL_USER_GUIDE.md alongside these handlers for field-level procedures.

- The desktop sidebar keeps server-authorized links in their original groups. Its bottom control stores the preference in local browser storage. Collapsed navigation keeps icons, active styling and hover and focus labels. The mobile drawer remains independent.
- Dashboard destinations respect the route roles and permissions. Counts without a permitted destination stay plain. The customer metric now excludes staff and seller accounts just like Customers. The new inventory threshold option includes depleted stock while preserving the prior positive-only Low stock filter. Open returns lists individual cases so two cases against one order count twice. Payouts use requested and settlements use pending. Only order links inherit overview dates and exclusive seller scope. Confirmed orders remain visible at zero.

### Navigation hierarchy

resources/js/admin.js orders the authorized groups as Catalogue, Operations, Administration and Finance. Catalogue prioritizes categories, products, brands, attributes, inventory and content. Operations prioritizes customers, orders, sellers, order statuses, shipping, tax, support and coupons. Administration collects other settings and management destinations. Finance contains reports, balances and settlements. Customer fields and groups share customer highlighting, locations use settings and campaigns use marketing. The active group opens automatically. Dynamic finance reports below map the section parameter to the controller table and column selection.

```php
'invoice-gst' => ['seller_orders', ['id', 'seller_order_number', 'order_id', 'seller_account_id', 'status', 'created_at']],
        'seller-gst' => ['seller_orders', ['id', 'seller_order_number', 'order_id', 'seller_account_id', 'status', 'created_at']],
        'gst-review' => ['orders', ['id', 'order_number', 'status', 'payment_status', 'currency', 'tax_total', 'created_at']],
        'commissions' => ['commission_rules', ['id', 'seller_account_id', 'category_id', 'priority', 'rate_bps', 'hold_days', 'effective_from', 'effective_until', 'actor_id', 'created_at']],
        'issued-invoices' => ['invoice_versions', ['id', 'number', 'version', 'order_id', 'seller_order_id', 'created_at']],
        'credit-notes' => ['invoice_versions', ['id', 'number', 'version', 'order_id', 'seller_order_id', 'created_at']],
        'order-summaries' => ['invoice_versions', ['id', 'number', 'version', 'order_id', 'created_at']],
        'earned-commissions' => ['seller_ledger', ['id', 'seller_account_id', 'seller_order_id', 'event_key', 'amount_minor', 'commission_minor', 'created_at']],
        'ledger' => ['seller_ledger', ['id', 'seller_account_id', 'seller_order_id', 'event_key', 'amount_minor', 'commission_minor', 'hold_days', 'created_at']],
        'settlements' => ['seller_settlements', ['id', 'seller_account_id', 'net_minor', 'status', 'created_by', 'reviewed_by', 'reason', 'created_at', 'updated_at']],
        'payouts' => ['seller_payouts', ['id', 'seller_account_id', 'amount_minor', 'status', 'seller_settlement_id', 'request_key', 'created_at']],
        'payments' => ['payment_intents', ['id', 'order_id', 'provider', 'provider_payment_id', 'amount_minor', 'currency', 'status', 'failure_code', 'reconciled_at', 'created_at']],
        'discrepancies' => ['payment_intents', ['id', 'order_id', 'provider', 'provider_payment_id', 'amount_minor', 'currency', 'status', 'captured_at', 'created_at']],
        'transactions' => ['payment_transactions', ['id', 'payment_intent_id', 'provider_transaction_id', 'transaction_type', 'status', 'amount', 'created_at']],
        'collections' => ['cod_collections', ['id', 'seller_order_id', 'amount_minor', 'reference', 'created_at']],
        'webhooks' => ['payment_webhook_events', ['id', 'provider', 'event_id', 'event_type', 'processing_status', 'processed_at', 'created_at']],
        'adjustments' => ['order_adjustments', ['id', 'seller_order_id', 'payment_intent_id', 'refund_reference', 'kind', 'status', 'amount_minor', 'shipping_minor', 'created_at']],
```

Shell route references in source order (conditional) - admin.home, admin.content, admin.marketing, admin.notices, admin.templates, admin.settings, admin.health, admin.support, admin.inventory, admin.checkout, admin.statuses.index, admin.reports, admin.finance, admin.taxonomy, admin.customers, admin.activity, admin.staff, admin.ratings, admin.profile, admin.logout

Each route below is registered locally. View keys resolve under resources/views with dots as directories and .blade.php as suffix. Middleware lists route gates. Controllers, policies, requests and services may narrow them further. Fields, operations and template markers are extracted from literal source and may include adjacent branches. A dash means no static match. Dynamic JS forms and inherited styles require the linked assets. Registration proves surface presence only. Use LATEST_QA_REPORT for actual journey coverage. Every other action and breakpoint awaits verification at HEAD.

## Overview

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin|admin.home|app/Http/Controllers/AdminPortalController.php @overview|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession|admin.portal|conversion, seller_account_id|validate|

## Activity

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/activity|admin.activity|app/Http/Controllers/AdminPortalController.php @audits|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckPermission:audit_logs.view|admin.portal|actor_id, module, action|validate, orderBy, paginate|

## Balances

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/balances/{seller}|admin.balance|app/Http/Controllers/AdminReviewController.php @balance|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,finance_admin, App\Http\Middleware\CheckPermission:finance.view|admin.balance|-|orderBy, paginate|
|POST /admin/balances/{seller}/commission|admin.commission|app/Http/Controllers/AdminReviewController.php @commission|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:5,1,commission, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,finance_admin, App\Http\Middleware\CheckPermission:finance.reconcile|-|current_password, latest_rule|validate|
|GET /admin/balances/{seller}/statement|admin.balance.statement|app/Http/Controllers/AdminFinanceController.php @accountStatement|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,finance_admin, App\Http\Middleware\CheckPermission:finance.view|-|from, until, format|validate, download|

## Campaigns

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/campaigns|admin.campaigns|app/Http/Controllers/AdminNoticeController.php @campaigns|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage, App\Http\Middleware\CheckPermission:customers.view, App\Http\Middleware\CheckPermission:reports.view|admin.campaigns|group|validate, orderBy, paginate|
|GET /admin/campaigns/create|admin.campaigns.create|app/Http/Controllers/AdminNoticeController.php @campaigns|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage, App\Http\Middleware\CheckPermission:customers.view, App\Http\Middleware\CheckPermission:reports.view|admin.campaigns|group|validate, orderBy, paginate|
|POST /admin/campaigns/deliveries/{delivery}/reconcile|admin.campaigns.reconcile|app/Http/Controllers/AdminNoticeController.php @reconcileCampaign|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,campaign-reconcile, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage, App\Http\Middleware\CheckPermission:customers.view, App\Http\Middleware\CheckPermission:reports.view|-|current_password|validate|
|POST /admin/campaigns/{campaign?}|admin.campaigns.save|app/Http/Controllers/AdminNoticeController.php @campaign|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,campaigns, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage, App\Http\Middleware\CheckPermission:customers.view, App\Http\Middleware\CheckPermission:reports.view|-|current_password, name, template_id, group_id, mode, customer_id, available_at|validate, lockForUpdate|

## Cancellations

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|POST /admin/cancellations/{group}|admin.cancellation|app/Http/Controllers/AdminReviewController.php @cancel|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,cancellation, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:orders.manage|-|current_password|validate|

## Cases

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|POST /admin/cases/{adjustment}|admin.case.decide|app/Http/Controllers/AdminReviewController.php @decideCase|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,case-review, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:orders.manage|-|current_password, status|validate|
|GET /admin/cases/{adjustment}/evidence|admin.case.evidence|app/Http/Controllers/Api/V1/Orders/ReturnController.php @evidence|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:orders.manage|-|-|download|

## Catalogue

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/catalogue/{section}|admin.taxonomy|app/Http/Controllers/AdminTaxonomyController.php @index|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin|admin.taxonomy|search, state, group, type, sort|validate, orderBy, paginate|
|GET /admin/catalogue/{section}/create|admin.taxonomy.create|app/Http/Controllers/AdminTaxonomyController.php @form|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin|admin.taxonomy-form|-|orderBy|
|POST /admin/catalogue/{section}/{record?}|admin.taxonomy.save|app/Http/Controllers/AdminTaxonomyController.php @save|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin|-|group_name, choices, meta_title, meta_description|store, validate|
|GET /admin/catalogue/{section}/{record}/edit|admin.taxonomy.edit|app/Http/Controllers/AdminTaxonomyController.php @form|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin|admin.taxonomy-form|-|orderBy|

## Categories

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|POST /admin/categories/{category}/feature|admin.category.feature|app/Http/Controllers/AdminReviewController.php @featureCategory|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:categories.update|-|-|-|
|POST /admin/categories/{category}/mapping|admin.taxonomy.map|app/Http/Controllers/AdminTaxonomyController.php @mapAttribute|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:categories.update,attributes.view|-|attribute_id, is_required, is_filterable, sort_order|validate|

## Checkout

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/checkout/{type}|admin.checkout|app/Http/Controllers/AdminCheckoutController.php @index|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin,finance_admin|admin.checkout|code, seller, edit, copy, tax_class, scope, status, kind|validate, orderBy, paginate|
|POST /admin/checkout/{type}|admin.checkout.save|app/Http/Controllers/AdminCheckoutController.php @save|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,checkout-admin, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin,finance_admin|-|current_password, code, revision|validate, lockForUpdate|
|GET /admin/checkout/{type}/create|admin.checkout.create|app/Http/Controllers/AdminCheckoutController.php @index|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin,finance_admin|admin.checkout|code, seller, edit, copy, tax_class, scope, status, kind|validate, orderBy, paginate|
|GET /admin/checkout/{type}/{rule}/edit|admin.checkout.edit|app/Http/Controllers/AdminCheckoutController.php @index|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin,finance_admin|admin.checkout|code, seller, edit, copy, tax_class, scope, status, kind|validate, orderBy, paginate|

## Content

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/content|admin.content|app/Http/Controllers/StorefrontContentController.php @index|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:categories.update|admin.content-form, admin.content|search, edit, kind|validate, orderBy|
|GET /admin/content/create|admin.content.create|app/Http/Controllers/StorefrontContentController.php @index|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:categories.update|admin.content-form, admin.content|search, edit, kind|validate, orderBy|
|POST /admin/content/{content?}|admin.content.save|app/Http/Controllers/StorefrontContentController.php @save|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:15,1,content, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:categories.update|-|version, kind, slug, title, body, active, position, starts_at, ends_at, meta_title, meta_description|validate, lockForUpdate, store|
|GET /admin/content/{content}/edit|admin.content.edit|app/Http/Controllers/StorefrontContentController.php @index|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:categories.update|admin.content-form, admin.content|search, edit, kind|validate, orderBy|

## Customer-Fields

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/customer-fields|admin.fields.index|app/Http/Controllers/AdminCustomerFieldController.php @index|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:customers.view,customers.update|admin.customer-fields|search|validate, orderBy|
|GET /admin/customer-fields/create|admin.fields.create|app/Http/Controllers/AdminCustomerFieldController.php @form|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:customers.view,customers.update|admin.customer-field-form|-|-|
|POST /admin/customer-fields/{field?}|admin.fields.save|app/Http/Controllers/AdminCustomerFieldController.php @save|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:20,1, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:customers.view,customers.update|-|required, active, position, revision|validate, lockForUpdate|
|GET /admin/customer-fields/{field}/edit|admin.fields.edit|app/Http/Controllers/AdminCustomerFieldController.php @form|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:customers.view,customers.update|admin.customer-field-form|-|-|

## Customer-Groups

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/customer-groups|admin.groups.index|app/Http/Controllers/AdminPortalController.php @customerGroups|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:customers.view,customers.update|admin.customer-groups|search|validate, orderBy|
|GET /admin/customer-groups/create|admin.groups.create|app/Http/Controllers/AdminPortalController.php @customerGroupForm|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:customers.view,customers.update|admin.customer-group-form|-|-|
|POST /admin/customer-groups/{group?}|admin.groups.save|app/Http/Controllers/AdminPortalController.php @saveCustomerGroup|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:20,1, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:customers.view,customers.update|-|name, description, mode, revision, previous_default|lockForUpdate, validate|
|GET /admin/customer-groups/{group}/edit|admin.groups.edit|app/Http/Controllers/AdminPortalController.php @customerGroupForm|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:customers.view,customers.update|admin.customer-group-form|-|-|

## Customers

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/customers|admin.customers|app/Http/Controllers/AdminPortalController.php @customers|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckPermission:customers.view|admin.portal|customer_id, search, status, group, format|validate, orderBy, download, paginate|
|GET /admin/customers/{customer}|admin.customers.show|app/Http/Controllers/AdminPortalController.php @customer|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckPermission:customers.view|admin.customer|-|orderBy, paginate|
|PATCH /admin/customers/{customer}|admin.customers.update|app/Http/Controllers/AdminPortalController.php @updateCustomer|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:5,1,admin-customer, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckPermission:customers.update|-|status, current_password|validate, lockForUpdate|
|GET /admin/customers/{customer}/edit|admin.customers.edit|app/Http/Controllers/AdminPortalController.php @customer|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckPermission:customers.view,customers.update|admin.customer|-|orderBy, paginate|
|GET /admin/customers/{customer}/history|admin.customer.history|app/Http/Controllers/AdminPortalController.php @customerHistory|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckPermission:customers.view,orders.view|admin.portal|-|-|
|PATCH /admin/customers/{customer}/membership|admin.groups.assign|app/Http/Controllers/AdminPortalController.php @assignCustomerGroup|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:20,1, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckPermission:customers.view,customers.update|-|group_id, previous|validate, lockForUpdate|

## Email-Templates

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/email-templates|admin.templates|app/Http/Controllers/AdminNoticeController.php @templates|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage|admin.email-templates|search|validate, orderBy, paginate|
|GET /admin/email-templates/create|admin.templates.create|app/Http/Controllers/AdminNoticeController.php @editor|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage|admin.email-editor|-|-|
|GET /admin/email-templates/{event}/edit|admin.templates.edit|app/Http/Controllers/AdminNoticeController.php @editor|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage|admin.email-editor|-|-|

## Finance

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|POST /admin/finance/commissions|admin.finance.rule|app/Http/Controllers/AdminFinanceController.php @rule|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,finance-review, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,finance_admin, App\Http\Middleware\CheckPermission:finance.view, App\Http\Middleware\CheckPermission:finance.reconcile|-|current_password, marketplace, seller_account_id, category_id|validate|
|POST /admin/finance/commissions/{rule}|admin.finance.toggle|app/Http/Controllers/AdminFinanceController.php @toggle|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,finance-review, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,finance_admin, App\Http\Middleware\CheckPermission:finance.view, App\Http\Middleware\CheckPermission:finance.reconcile|-|current_password, active, reason|validate, lockForUpdate|
|POST /admin/finance/ledger|admin.finance.adjust|app/Http/Controllers/AdminFinanceController.php @adjust|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,finance-review, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,finance_admin, App\Http\Middleware\CheckPermission:finance.view, App\Http\Middleware\CheckPermission:finance.reconcile|-|seller_account_id, seller_order_id, direction, amount_minor, reason, reference, current_password|validate, lockForUpdate|
|POST /admin/finance/payments/{intent}/review|admin.finance.review|app/Http/Controllers/AdminFinanceController.php @reviewPayment|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,finance-review, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,finance_admin, App\Http\Middleware\CheckPermission:finance.view, App\Http\Middleware\CheckPermission:finance.reconcile|-|decision, reason, current_password|validate, lockForUpdate|
|POST /admin/finance/payouts/{payout}|admin.finance.payout|app/Http/Controllers/AdminFinanceController.php @payout|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,finance-review, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,finance_admin, App\Http\Middleware\CheckPermission:finance.view, App\Http\Middleware\CheckPermission:finance.reconcile, App\Http\Middleware\CheckPermission:payouts.view|-|current_password|validate|
|GET /admin/finance/{section}|admin.finance|app/Http/Controllers/AdminFinanceController.php @report|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,finance_admin, App\Http\Middleware\CheckPermission:finance.view|admin.finance|number, event_key, provider_payment_id, provider_transaction_id, provider, transaction_type, kind, request_key, format, seller_account_id, seller_order_id, order_id, status, processing_status, category_id, payment_intent_id, totals, page, currency, reconciliation, seller_settlement_id, references, entry_type, statement_id, payout_id|validate, download, orderBy, paginate|

## Health

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/health|admin.health|app/Http/Controllers/AdminSettingsController.php @health|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage|admin.health|-|-|

## Inventory

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/inventory|admin.inventory|app/Http/Controllers/AdminInventoryController.php @index|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,warehouse_fulfilment, App\Http\Middleware\CheckPermission:inventory.view|admin.inventory|category_id, seller_account_id, product_id, product_variant_id, seller_offer_id, state, movements, format|validate, download, orderBy, paginate|
|POST /admin/inventory/{offer}|admin.inventory.adjust|app/Http/Controllers/AdminInventoryController.php @adjust|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,inventory-corrections, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,warehouse_fulfilment, App\Http\Middleware\CheckPermission:inventory.view, App\Http\Middleware\CheckPermission:inventory.manage|-|current_password, quantity_change, reason, reference_id, version|validate|

## Locations

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/locations|admin.locations|app/Http/Controllers/AdminSettingsController.php @locations|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage|admin.locations|search, seller, state|validate, orderBy|
|GET /admin/locations/create|admin.locations.create|app/Http/Controllers/AdminSettingsController.php @locationForm|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage|admin.location-form|-|-|
|POST /admin/locations/{location?}|admin.locations.save|app/Http/Controllers/AdminSettingsController.php @saveLocation|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,locations, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage|-|current_password, name, address, contact, hours, active, revision|validate, lockForUpdate|
|GET /admin/locations/{location}/edit|admin.locations.edit|app/Http/Controllers/AdminSettingsController.php @locationForm|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage|admin.location-form|-|-|

## Login

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/login|admin.login|Illuminate/Routing/ViewController|web|-|-|-|
|POST /admin/login|admin.authenticate|app/Http/Controllers/AdminPortalController.php @login|web, Illuminate\Routing\Middleware\ThrottleRequests:5,1,admin-login|-|email, password|validate|

## Logout

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|POST /admin/logout|admin.logout|app/Http/Controllers/AdminPortalController.php @logout|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession|-|-|-|

## Marketing

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/marketing|admin.marketing|app/Http/Controllers/AdminPortalController.php @marketing|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage, App\Http\Middleware\CheckPermission:customers.view, App\Http\Middleware\CheckPermission:reports.view|admin.marketing|outcomes, inactive_before, group, from, until|validate, orderBy, paginate|
|POST /admin/marketing/{customer}/suppression|admin.marketing.suppression|app/Http/Controllers/AdminPortalController.php @suppression|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,marketing, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage, App\Http\Middleware\CheckPermission:customers.view, App\Http\Middleware\CheckPermission:reports.view|-|current_password, mode|validate, lockForUpdate|

## Notes

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|POST /admin/notes/{subject}/{record}|admin.notes|app/Http/Controllers/AdminPortalController.php @note|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:30,1,staff-notes, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin,support_agent|-|body|validate, lockForUpdate|

## Notices

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/notices|admin.notices|app/Http/Controllers/AdminNoticeController.php @index|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage|admin.notices|topic, channel, status, event_only|validate, orderBy, paginate|
|POST /admin/notices|admin.notices.save|app/Http/Controllers/AdminNoticeController.php @save|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,notice-settings, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage|-|current_password, topic, channel, body, active, revision, template_name, subject, html_body, save_draft, attach_invoice|validate, lockForUpdate|
|POST /admin/notices/{delivery}/retry|admin.notices.retry|app/Http/Controllers/AdminNoticeController.php @retry|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,notice-retry, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage|-|current_password|validate|
|POST /admin/notices/{version}/preview|admin.notices.preview|app/Http/Controllers/AdminNoticeController.php @preview|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,notice-preview, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage|-|current_password|validate|

## Offers

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|POST /admin/offers/{offer}|admin.offer.review|app/Http/Controllers/AdminReviewController.php @moderateOffer|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:products.approve|-|status, reason|validate|

## Order-Statuses

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/order-statuses|admin.statuses.index|app/Http/Controllers/AdminOrderStatusController.php @index|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:orders.manage, App\Http\Middleware\CheckPermission:orders.view|admin.statuses|search, sort|validate|
|GET /admin/order-statuses/create|admin.statuses.create|app/Http/Controllers/AdminOrderStatusController.php @form|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:orders.manage, App\Http\Middleware\CheckPermission:orders.view|admin.status-form|-|-|
|POST /admin/order-statuses/{code?}|admin.statuses.save|app/Http/Controllers/AdminOrderStatusController.php @save|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:orders.manage, App\Http\Middleware\CheckPermission:orders.view|-|label, description, colour, position, active|validate, lockForUpdate|
|GET /admin/order-statuses/{code}/edit|admin.statuses.edit|app/Http/Controllers/AdminOrderStatusController.php @form|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:orders.manage, App\Http\Middleware\CheckPermission:orders.view|admin.status-form|-|-|

## Orders

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/orders|admin.orders|app/Http/Controllers/AdminReviewController.php @orders|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckPermission:orders.view|admin.review|seller_account_id, status, search, customer, seller, tracking, split, payment, from, until, sort, format|paginate, validate, orderBy, download|
|POST /admin/orders/{group}/shipments/{parcel}/tracking|admin.orders.tracking|app/Http/Controllers/AdminReviewController.php @tracking|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:15,1,tracking, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:orders.manage, App\Http\Middleware\CheckPermission:orders.view|-|-|-|
|GET /admin/orders/{order}|admin.orders.show|app/Http/Controllers/AdminReviewController.php @showOrder|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckPermission:orders.view|admin.order|-|orderBy|
|POST /admin/orders/{order}/customer-notes|admin.orders.publish|app/Http/Controllers/AdminReviewController.php @publishNote|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,customer-notes, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:orders.manage, App\Http\Middleware\CheckPermission:orders.view|-|body, publish|validate, lockForUpdate|
|POST /admin/orders/{order}/document|admin.document|app/Http/Controllers/Api/V1/Orders/InvoiceController.php @download|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:15,1,admin-documents, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:orders.view,orders.manage|-|seller_order_id, credit_id|validate|

## Password

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|POST /admin/password|admin.password|app/Http/Controllers/AdminPortalController.php @password|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:5,1,admin-password, Illuminate\Session\Middleware\AuthenticateSession|-|current_password, password|validate|

## Products

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|POST /admin/products|admin.product.store|app/Http/Controllers/AdminCatalogueController.php @save|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:15,1,catalogue, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:products.view, App\Http\Middleware\CheckPermission:products.approve, App\Http\Middleware\CheckPermission:products.create|-|name, slug, category_id, brand_id, description, tax_classification_code, meta_title, meta_description, photos, alt, alt.*, remove, remove.*, position, position.*, caption, caption.*, variant_name, barcode, attributes_json, pending_order, pending_order.*, upload_count, primary, submit_review|validate, lockForUpdate|
|GET /admin/products|admin.products|app/Http/Controllers/AdminReviewController.php @products|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:products.view|-|product_id, variant_id, category, brand, seller, sku, barcode, sort, search, format, status|validate, orderBy, download|
|POST /admin/products/bulk-review|admin.product.bulk|app/Http/Controllers/AdminReviewController.php @bulkReview|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:products.approve|-|products, products.*, decision, reason|validate|
|GET /admin/products/create|admin.product.create|app/Http/Controllers/AdminCatalogueController.php @form|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:products.view, App\Http\Middleware\CheckPermission:products.approve, App\Http\Middleware\CheckPermission:products.create|admin.product-form|-|-|
|POST /admin/products/import-metadata|admin.product.import|app/Http/Controllers/AdminReviewController.php @importMetadata|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:5,1,metadata, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:products.approve, App\Http\Middleware\CheckPermission:products.view|-|sheet, rows, rows.*.description|validate|
|POST /admin/products/{product}|admin.product.update|app/Http/Controllers/AdminCatalogueController.php @save|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:15,1,catalogue, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:products.view, App\Http\Middleware\CheckPermission:products.approve, App\Http\Middleware\CheckPermission:products.update|-|name, slug, category_id, brand_id, description, tax_classification_code, meta_title, meta_description, photos, alt, alt.*, remove, remove.*, position, position.*, caption, caption.*, variant_name, barcode, attributes_json, pending_order, pending_order.*, upload_count, primary, submit_review|validate, lockForUpdate|
|GET /admin/products/{product}/edit|admin.product.edit|app/Http/Controllers/AdminCatalogueController.php @form|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:products.view, App\Http\Middleware\CheckPermission:products.approve, App\Http\Middleware\CheckPermission:products.update|admin.product-form|-|-|
|POST /admin/products/{product}/feature|admin.product.feature|app/Http/Controllers/AdminReviewController.php @feature|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:products.approve|-|-|-|
|GET /admin/products/{product}/images/{image}|admin.product.image|app/Http/Controllers/Api/V1/Admin/ProductModerationController.php @preview|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:products.view|-|-|-|
|POST /admin/products/{product}/metadata|admin.product.metadata|app/Http/Controllers/AdminReviewController.php @metadata|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:products.approve|-|-|validate|
|GET /admin/products/{product}/review|admin.product.show-review|app/Http/Controllers/AdminReviewController.php @showProductReview|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:products.view|admin.product-review|-|-|
|POST /admin/products/{product}/review|admin.product.review|app/Http/Controllers/AdminReviewController.php @reviewProduct|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:products.approve|-|decision, reason|validate|

## Profile

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/profile|admin.profile|Illuminate/Routing/ViewController|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession|-|-|-|

## Ratings

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/ratings|admin.ratings|app/Http/Controllers/AdminReviewController.php @ratings|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:products.approve|admin.ratings|product_id, user_id, rating, sort, status|validate, orderBy, paginate|
|POST /admin/ratings/{review}|admin.rating.review|app/Http/Controllers/AdminReviewController.php @moderateRating|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:products.approve|-|revision, reason|validate|

## Replacements

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|POST /admin/replacements/{replacement}/approve|admin.replacements.approve|app/Http/Controllers/AdminReviewController.php @approveReplacement|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,replacement-approve, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:orders.manage, App\Http\Middleware\CheckPermission:orders.view|-|current_password|validate|

## Reports

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/reports|admin.reports|app/Http/Controllers/AdminReportController.php @index|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckPermission:reports.view, App\Http\Middleware\CheckPermission:orders.view|admin.reports|report, category_id, seller_account_id, status, sort, direction, page, format|orderBy, validate, paginate|

## Seller-Groups

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|POST /admin/seller-groups/{seller?}|admin.seller.group|app/Http/Controllers/AdminReviewController.php @sellerGroup|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,seller-groups, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:sellers.view, App\Http\Middleware\CheckPermission:sellers.approve|-|current_password, name, revision|validate, lockForUpdate|

## Sellers

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/sellers|admin.sellers|app/Http/Controllers/AdminReviewController.php @sellers|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:sellers.view|-|group, search|validate|
|GET /admin/sellers/groups/create|admin.seller.group.create|Illuminate/Routing/ViewController|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:sellers.view, App\Http\Middleware\CheckPermission:sellers.approve|-|-|-|
|GET /admin/sellers/{sellerAccount}/profiles/{profile}/{field}|admin.seller.file|app/Http/Controllers/Api/V1/Seller/PortalController.php @file|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:sellers.approve|-|-|download|
|POST /admin/sellers/{seller}/review|admin.seller.review|app/Http/Controllers/AdminReviewController.php @reviewSeller|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,operations_admin, App\Http\Middleware\CheckPermission:sellers.approve|-|decision, reason|validate|

## Settings

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/settings|admin.settings|app/Http/Controllers/AdminSettingsController.php @index|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage|admin.settings|-|-|
|POST /admin/settings|admin.settings.save|app/Http/Controllers/AdminSettingsController.php @save|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:5,1,marketplace-settings, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.manage|-|current_password, version, image_limit_mib, finance_timezone, currency_labels, directory, directory.*, display_labels, display_labels.*, display_labels.*.label, display_labels.*.description, display_labels.*.position, display_labels.*.active, return_reasons, return_reasons.*, length_unit, weight_unit, brand_name, contact_email, contact_phone, meta_title, meta_description, maintenance_message, pause_checkout, pause_cod, pause_online, backup_time, logo, favicon, .*|validate, lockForUpdate, store|

## Settlements

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/settlements/{seller}|admin.settlements|app/Http/Controllers/AdminFinanceController.php @settlements|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,finance_admin, App\Http\Middleware\CheckPermission:finance.view|admin.settlements|selected, selected.*|validate, orderBy, paginate|
|POST /admin/settlements/{seller}|admin.settlements.prepare|app/Http/Controllers/AdminFinanceController.php @prepare|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,finance-review, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,finance_admin, App\Http\Middleware\CheckPermission:finance.view, App\Http\Middleware\CheckPermission:finance.reconcile|-|preview, orders, orders.*|validate|
|POST /admin/settlements/{seller}/{batch}|admin.settlements.decide|app/Http/Controllers/AdminFinanceController.php @decide|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,finance-review, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,finance_admin, App\Http\Middleware\CheckPermission:finance.view, App\Http\Middleware\CheckPermission:finance.reconcile|-|current_password, status, reason|validate|
|GET /admin/settlements/{seller}/{batch}/statement|admin.settlements.statement|app/Http/Controllers/AdminFinanceController.php @statement|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,finance_admin, App\Http\Middleware\CheckPermission:finance.view|-|format|validate, download|

## Staff

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/staff|admin.staff|app/Http/Controllers/AdminStaffController.php @index|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.view,permissions.view|admin.staff|search|orderBy, validate|
|GET /admin/staff/create|admin.staff.create|app/Http/Controllers/AdminStaffController.php @form|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.view,permissions.view, App\Http\Middleware\CheckPermission:roles.manage|admin.staff-form|-|orderBy|
|POST /admin/staff/{account?}|admin.staff.save|app/Http/Controllers/AdminStaffController.php @save|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:5,1,staff-access, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.view,permissions.view, App\Http\Middleware\CheckPermission:roles.manage|-|current_password, role, status, name, email|validate, orderBy, lockForUpdate|
|GET /admin/staff/{account}/edit|admin.staff.edit|app/Http/Controllers/AdminStaffController.php @form|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:roles.view,permissions.view, App\Http\Middleware\CheckPermission:roles.manage|admin.staff-form|-|orderBy|

## Support

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/support|admin.support|app/Http/Controllers/SupportTicketController.php @index|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,support_agent, App\Http\Middleware\CheckPermission:support.view|admin.support|status, category, priority, agent_id, customer_id, order_id, ticket|validate, orderBy, paginate|
|POST /admin/support/{ticket}|admin.support.review|app/Http/Controllers/SupportTicketController.php @review|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:30,1,ticket-review, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,support_agent, App\Http\Middleware\CheckPermission:support.view, App\Http\Middleware\CheckPermission:support.manage|-|version, kind, body, agent_id, priority|validate, lockForUpdate|

## Voucher-Entries

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|POST /admin/voucher-entries/{entry}/restore|admin.vouchers.restore|app/Http/Controllers/AdminVoucherController.php @restore|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,voucher-restore, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,finance_admin, App\Http\Middleware\CheckPermission:finance.view, App\Http\Middleware\CheckRole:finance_admin, App\Http\Middleware\CheckPermission:finance.reconcile|-|current_password, scope|validate|

## Vouchers

|Route|Name|Handler|Middleware|View keys|Request or field clues|Operations|
|---|---|---|---|---|---|---|
|GET /admin/vouchers|admin.vouchers|app/Http/Controllers/AdminVoucherController.php @index|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,finance_admin, App\Http\Middleware\CheckPermission:finance.view|admin.vouchers|from, until, format, state, voucher|validate, download, orderBy, paginate|
|GET /admin/vouchers/create|admin.vouchers.create|app/Http/Controllers/AdminVoucherController.php @create|web, App\Http\Middleware\RequireAdminSession, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,finance_admin, App\Http\Middleware\CheckPermission:finance.view, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:finance.reconcile|admin.voucher-form|-|-|
|POST /admin/vouchers/{voucher?}|admin.vouchers.save|app/Http/Controllers/AdminVoucherController.php @save|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,voucher-drafts, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,finance_admin, App\Http\Middleware\CheckPermission:finance.view, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:finance.reconcile|-|current_password, revision, enabled, request_key, recipient, value_minor, currency, issue_on, expires_on|validate, lockForUpdate|
|POST /admin/vouchers/{voucher}/preview|admin.vouchers.preview|app/Http/Controllers/AdminVoucherController.php @preview|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,voucher-preview, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,finance_admin, App\Http\Middleware\CheckPermission:finance.view, App\Http\Middleware\CheckRole:super_admin, App\Http\Middleware\CheckPermission:finance.reconcile, App\Http\Middleware\CheckPermission:roles.manage|-|current_password, revision, template_id|validate, lockForUpdate|
|POST /admin/vouchers/{voucher}/{decision}|admin.vouchers.decide|app/Http/Controllers/AdminVoucherController.php @decide|web, App\Http\Middleware\RequireAdminSession, Illuminate\Routing\Middleware\ThrottleRequests:10,1,voucher-finance, Illuminate\Session\Middleware\AuthenticateSession, App\Http\Middleware\CheckRole:super_admin,finance_admin, App\Http\Middleware\CheckPermission:finance.view, App\Http\Middleware\CheckRole:finance_admin, App\Http\Middleware\CheckPermission:finance.reconcile|-|current_password, revision|validate|

## Shared and module templates

|Blade file|Headings and controls|Named fields|Responsive and form markers|
|---|---|---|---|
|resources/views/admin/balance.blade.php|Apply filters, Account statement, From, Through, Payout references, Seller-specific commission history, Category ID · leave blank for all categories, Commission in basis points, Hold period in days, Your password, Confirm commission rule|from, until, format, download, latest_rule, category_id, rate_bps, hold_days, current_password|required|
|resources/views/admin/campaigns.blade.php|Campaign name, Template version, Target group, Current password, Simulation results by draft, Draft target group, Simulations from, Simulations through, Filter simulations, Current password for simulation #, Check capture receipt, Test in memory, Eligible customer ID for queue test, Optional simulation time (, Queue simulation, Archive draft|name, template_id, group_id, current_password, plus, group, from, until, mode, customer_id, available_at|disabled, required, sm:grid-cols-2|
|resources/views/admin/checkout.blade.php|Current password, Exact code, Filter by tax class, Seller ID (0 for marketplace), Filter rules, Redemptions for coupons on this page|revision, code, current_password, plus, tax_class, seller, edit|sm:grid-cols-2, required, readonly, sm:grid-cols-3, lg:grid-cols-3|
|resources/views/admin/content-form.blade.php|Page, Slug, Plain text, Local destination such as /products, Search title, Search description, Position, Publication|kind, version, slug, title, body, destination, meta_title, meta_description, position, active|sm:grid-cols-2, required, readonly, sm:col-span-2, disabled|
|resources/views/admin/content.blade.php|Title, Search, Position, Publication|plus, kind, search|overflow-x-auto, disabled|
|resources/views/admin/customer-events.blade.php|-|-|-|
|resources/views/admin/customer-field-form.blade.php|Label, Context, Field type, Options for select or radio, one per line, Display order|revision, label, context, kind, choices, position|sm:grid-cols-2, required|
|resources/views/admin/customer-fields.blade.php|Label, Search, Context, Options, Status, Actions|plus, search|overflow-x-auto|
|resources/views/admin/customer-group-form.blade.php|Group name, Description, Group status|revision, previous_default, name, description, mode|sm:grid-cols-2, required|
|resources/views/admin/customer-groups.blade.php|Group name, Search, Name, Status, Actions|plus, search|overflow-x-auto|
|resources/views/admin/customer.blade.php|Customer group, Assignment for #, Account access, Your password *, Confirm, Contact and custom fields, Shipping and billing locations, Orders, returns and refunds, Support tickets|back, edit, previous, group_id, status, current_password|lg:grid-cols-2, required|
|resources/views/admin/email-editor.blade.php|Event, Load event, Recent revisions|topic|-|
|resources/views/admin/email-templates.blade.php|Search templates, Apply Filters, Version, Event, Template, Revision type, Staff, Action|plus, search|overflow-x-auto|
|resources/views/admin/finance.blade.php|Seller ID, Seller order ID, Direction, Amount (minor units), Reference UUID, Reason · visible in private order notes, Your password, Record adjustment, Scope, Effective from, Effective until, Append commission rule, Currency, Entry type, Apply filters, All filtered records, Review, Review notes, Current password, last_review==='open'?'resolved':'open' }}">, Decision, Reason|seller_account_id, seller_order_id, direction, amount_minor, reference, reason, current_password, marketplace, effective_from, effective_until, download, currency, entry_type, decision, active, status|multiple, sm:grid-cols-2, required, xl:grid-cols-3, xl:grid-cols-4, overflow-x-auto|
|resources/views/admin/health.blade.php|Application and database, Queues and alerts, Log severity counts, Backups|-|sm:grid-cols-2|
|resources/views/admin/inventory.blade.php|Stock updated from (UTC), Through (UTC), Category ID including descendants, Stock status, Apply Filters, Units to add or subtract, Reason, Current password, Record stock correction, Stock movements|format, download, from, until, category_id, state, version, reference_id, quantity_change, reason, current_password|sm:grid-cols-2, lg:grid-cols-3, required|
|resources/views/admin/location-form.blade.php|Code, Approved seller ID (blank for marketplace), Status, Current password|revision, code, seller_account_id, active, current_password|sm:grid-cols-2, required|
|resources/views/admin/locations.blade.php|Location name, Seller ID, Status, Filter locations, Location / Code / Status, Actions|plus, search, seller, state|overflow-x-auto|
|resources/views/admin/marketing.blade.php|Current email audience (, Audience group, Delivery records from, Through, Cart inactivity before, Apply filters, Potentially abandoned carts, Suppressed accounts across all groups, Current password, Marketing email records across all groups|download, group, from, until, inactive_before, mode, current_password|disabled, required|
|resources/views/admin/notice-form.blade.php|Template name, Email subject, Template, Use override, Current password, Save draft, Save template|topic, channel, revision, template_name, subject, html_body, body, active, current_password, attach_invoice, save_draft|required|
|resources/views/admin/notices.blade.php|Event, Channel, Delivery status, Load settings, Password for email test, Test saved email in memory, Current password, Retry in-app delivery #|topic, channel, status, event_only, current_password|sm:grid-cols-2, disabled, required|
|resources/views/admin/order.blade.php|Current password, Approve replacement, Carrier, New tracking number, Save parcel tracking, Reason, Review cancellation, Case #, Completed manual COD refund reference, Record case decision, Download credit note #, Payment attempts ·, Recorded totals, Customer and delivery, Status history, Message for, Publish to customer|back, seller_order_id, download, current_password, previous_carrier, previous_number, carrier_name, tracking_number, status, reason, restock, reference, credit_id, body, publish|xl:grid-cols-4, xl:grid-cols-, required, sm:grid-cols-2|
|resources/views/admin/portal.blade.php|Email, Password, Sign in, Current password, New password, Confirm password, Change password and sign out, Orders, cancellations and returns · current status, Apply filters, Customer group, Customer ID, Customer name, Status, Apply Filters, Filter activity, Time, Actor ID, Action, References, Transition, HTTP, Orders created from, Through, Seller account ID, Filter orders, Order financial snapshots, Period comparison ·, Recorded ledger entries, Daily GMV · latest 14 date and currency combinations, Current seller balances · all dates, Recent seller registrations, Recent staff activity, Recent orders, Order, Created, Welcome,|email, password, current_password, password_confirmation, download, group, customer_id, search, status, from, until, seller_account_id|required, sm:grid-cols-2, xl:grid-cols-3, overflow-x-auto, lg:grid-cols-3, links()|
|resources/views/admin/product-form.blade.php|Name, Description, Slug, Tax classification code, Variant attributes by category slug (JSON object), Variant name, Barcode, Meta title, Meta description|name, description, slug, tax_classification_code, attributes_json, variant_name, barcode, meta_title, meta_description, submit_review|overflow-x-auto, required|
|resources/views/admin/product-review.blade.php|id }}" class="font-semibold">, Reason for offer #, Search title, Search description, Save product metadata|offer_context, status, reason, meta_title, meta_description|required|
|resources/views/admin/ratings.blade.php|Product ID, Customer ID, Status, Rating, Sort, Apply filters, Product and customer, Feedback and history, Moderation, Decision, Reason visible to the customer, Save review decision|product_id, user_id, status, rating, sort, revision, reason|sm:grid-cols-2, overflow-x-auto, required|
|resources/views/admin/reports.blade.php|Seller ID, Apply Filters, Gross share|download, report, category_id, seller_account_id, status|sm:grid-cols-2, lg:grid-cols-3, overflow-x-auto|
|resources/views/admin/review-decision.blade.php|Review reason, Confirm decision for #|decision, reason|required|
|resources/views/admin/review.blade.php|&times;, Import approved product metadata, CSV with header id,meta_title,meta_description, Import metadata, Cancel, Seller group, Exclusive seller ID, Status, Category, Product ID, Variant ID, Brand, Variant barcode, Seller SKU, Sort products, Offer seller ID, Sort orders, Payment status, Apply filters, Bulk action, Bulk rejection reason, Review selected products, Order, Customer, Date, Sellers, Payment, Total, Actions, Product, Category / Brand, Variants / Seller offers, Seller, Review and actions, id }}">View details, id }}">, Back to listing, Assign group, Current password, Save group, Fulfilment performance · all time, Onboarding history, Memberships|sheet, download, upload, plus, group, search, seller_account_id, status, category, product_id, variant_id, brand, barcode, sku, sort, seller, payment, decision, reason, products[], revision, group_id, current_password|links(), required, sm:grid-cols-2, xl:grid-cols-3, sm:grid-cols-3, overflow-x-auto|
|resources/views/admin/seller-group-form.blade.php|Group name, Current password|name, current_password|required|
|resources/views/admin/settings.blade.php|General, Returns, Display labels, Finance timezone, Currency display names, Length unit, Weight unit, Logo, Favicon (PNG), Daily backup time (, Label, Description, Position, Custom label, Current password|image_limit_mib, version, finance_timezone, currency_labels, length_unit, weight_unit, logo, favicon, backup_time, current_password|disabled, sm:grid-cols-2, sm:col-span-2, required|
|resources/views/admin/settlements.blade.php|Apply filters, Eligible orders on this page, Preview selected orders, Statement preview, Prepare statement for review, Decision, Reason, Your password, Record decision for #|orders, selected[], preview, orders[], status, reason, current_password|required|
|resources/views/admin/staff-form.blade.php|Name, Work email, Role, Status, Your password|version, name, email, role, status, current_password|required|
|resources/views/admin/staff.blade.php|Name or email, Search, Staff member, Roles, Status, Actions, Roles and permissions|plus, search|overflow-x-auto|
|resources/views/admin/status-form.blade.php|System state, Display label, Description, Colour, Sort order|code, label, description, colour, position, active|required|
|resources/views/admin/statuses.blade.php|Search, Sort, Apply Filters, Order, System state, Display label, Override, Actions|plus, search, sort|overflow-x-auto|
|resources/views/admin/support.blade.php|Filter tickets, Action, Agent ID for assignment, New priority, Message or private reason, Record action|view, version, kind, agent_id, priority, body|sm:grid-cols-3, required|
|resources/views/admin/taxonomy-form.blade.php|Name, Slug, Sort order, Attribute group, Value type, Filterable, Description, Search title, Search description, Image · JPEG, PNG or WebP up to, Status, Homepage collections, Attribute mappings, Attribute ID, Add or update mapping|name, slug, parent_id, sort_order, group_name, choices, data_type, is_filterable, description, meta_title, meta_description, remove_image, image, is_active, attribute_id|required|
|resources/views/admin/taxonomy.blade.php|Name, Exact group, Value type filter, Apply Filters, Slug, Actions|plus, search, state, group, type, sort|overflow-x-auto|
|resources/views/admin/voucher-form.blade.php|Recipient email, Value in paise, Planned issue date, Expiry date (optional), Current password|request_key, currency, recipient, value_minor, issue_on, expires_on, current_password|disabled, sm:grid-cols-2, required|
|resources/views/admin/vouchers.blade.php|Draft ID, Draft state, Issue date from, Through, Apply Filters, All synthetic liabilities today (paise), Draft #, Preview password, Test voucher email #, Approved synthetic funding reference, Current password, Recovery password, Invalidate unused code and allow another reveal, Simulation scope, Finance password, Review or restore voucher component|format, download, plus, voucher, state, from, until, revision, template_id, current_password, reference, scope, enabled|disabled, required|

|Blade file|Headings and controls|Named fields|Responsive and form markers|
|---|---|---|---|
|resources/views/components/admin-badge.blade.php|-|-|-|
|resources/views/components/admin-empty.blade.php|-|-|-|
|resources/views/components/admin-filters.blade.php|-|filter|-|
|resources/views/components/admin-form-actions.blade.php|-|-|-|
|resources/views/components/admin-icon.blade.php|-|-|-|
|resources/views/components/admin-notes.blade.php|Add private note|body|required|
|resources/views/components/admin-offers.blade.php|-|-|-|
|resources/views/components/admin-pages.blade.php|-|-|sm:hidden, links()|
|resources/views/components/admin-placement.blade.php|Homepage position · clear to remove priority, Start (, End (, Save homepage placement|featured_position, featured_from, featured_until|-|
|resources/views/components/admin-product-image-card.blade.php|Alternative text, Order|primary, remove[]|required|
|resources/views/components/admin-product-images.blade.php|Saved images (, Pending uploads, Upload images|photos[], upload_count|sm:grid-cols-2, lg:grid-cols-3, 2xl:grid-cols-4, multiple, disabled|
|resources/views/components/admin-shell.blade.php|Menu, &times;, Confirm this change, Cancel, Confirm|robots, viewport, back, user, down, logout|lg:flex, lg:w-64, lg:shrink-0, lg:hidden, md:p-10, md:text-3xl, required|
|resources/views/components/admin-size.blade.php|-|sequence, sort, per_page|-|
|resources/views/components/admin-table.blade.php|-|-|overflow-x-auto|
|resources/views/components/parcel-summary.blade.php|-|-|-|
