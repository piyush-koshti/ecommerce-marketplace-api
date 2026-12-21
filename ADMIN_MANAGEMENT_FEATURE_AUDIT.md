# Admin management feature audit

1 Implemented and verified. 2 Implemented but verification pending. 3 Partially implemented. 4 Not implemented. 5 Blocked by external requirements. Scores reflect the admin scope. A partial module score does not establish individual test coverage. A dash means no separate layer required. Browser 4 means no dedicated journey identified.

|ID|Module|Feature|Existing implementation|Overall|Backend|Frontend|Database|Authorization|Automated|Browser|Missing|Next task|
|---|---|---|---|---|---|---|---|---|---|---|---|---|
|3.1|Navigation|Header|Admin shell|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|3.2|Navigation|Breadcrumbs|Admin shell|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|3.3|Navigation|Responsive links|Admin shell|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|3.4|Navigation|Confirmation dialog|Admin shell|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|3.5|Navigation|Loading and success feedback|Admin shell|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|3.6|Navigation|Permission navigation|Admin shell|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Permission navigation and close gaps|
|3.7|Navigation|Empty and error states|Admin shell|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Empty and error states and close gaps|
|3.8|Navigation|Tables forms pagination|Admin shell|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Tables forms pagination and close gaps|
|3.9|Navigation|Sorting search filters|Admin shell|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Sorting search filters and close gaps|
|3.10|Navigation|Notifications|Admin shell|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Notifications and close gaps|
|3.11|Navigation|Sidebar collapse|Admin shell and admin.js|1|-|1|-|-|1|1|Repeat in regression|Retain Chromium coverage|
|3.12|Navigation|Expandable groups|Admin shell and admin.js|1|-|1|-|-|1|1|Repeat in regression|Retain Chromium coverage|
|3.13|Navigation|Active link|Admin shell and admin.js|1|-|1|-|-|1|1|Repeat in regression|Retain Chromium coverage|
|3.14|Navigation|Profile dropdown|Admin shell and admin.js|1|-|1|-|-|1|1|Repeat in regression|Retain Chromium coverage|
|4.1|Dashboard|Seven-day order comparison|AdminPortalController populated period comparisons and Chromium chart values|1|1|1|1|1|1|1|Retain historic commission fixture|Regression|
|4.2|Dashboard|Revenue comparison|AdminPortalController populated period comparisons and Chromium chart values|1|1|1|1|1|1|1|Retain historic commission fixture|Regression|
|4.3|Dashboard|Date ranges|AdminPortalController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Date ranges and close gaps|
|4.4|Dashboard|Gross and net sales|AdminPortalController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Gross and net sales and close gaps|
|4.5|Dashboard|Marketplace commission|AdminPortalController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Marketplace commission and close gaps|
|4.6|Dashboard|Seller earnings|AdminPortalController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Seller earnings and close gaps|
|4.7|Dashboard|Refund treatment|AdminPortalController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Refund treatment and close gaps|
|4.8|Dashboard|Sales chart|AdminPortalController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Sales chart and close gaps|
|4.9|Dashboard|Order chart|AdminPortalController populated period comparisons and Chromium chart values|1|1|1|1|1|1|1|Retain historic commission fixture|Regression|
|4.10|Dashboard|Recent orders table|AdminPortalController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Recent orders table and close gaps|
|4.11|Dashboard|Seller performance|AdminPortalController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Seller performance and close gaps|
|4.12|Dashboard|Operational alerts|AdminPortalController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Operational alerts and close gaps|
|4.13|Dashboard|Activity feed|AdminPortalController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Activity feed and close gaps|
|4.14|Dashboard|Total orders|AdminPortalController metrics, dashboard_separates and Chromium 390/768/1440|1|1|1|1|1|1|1|Retain coverage|Regression|
|4.15|Dashboard|Customers|AdminPortalController metrics, dashboard_separates and Chromium 390/768/1440|1|1|1|1|1|1|1|Retain coverage|Regression|
|4.16|Dashboard|Sellers|AdminPortalController metrics, dashboard_separates and Chromium 390/768/1440|1|1|1|1|1|1|1|Retain coverage|Regression|
|4.17|Dashboard|Active sellers|AdminPortalController metrics, dashboard_separates and Chromium 390/768/1440|1|1|1|1|1|1|1|Retain coverage|Regression|
|4.18|Dashboard|Pending sellers|AdminPortalController metrics, dashboard_separates and Chromium 390/768/1440|1|1|1|1|1|1|1|Retain coverage|Regression|
|4.19|Dashboard|Pending products|AdminPortalController metrics, dashboard_separates and Chromium 390/768/1440|1|1|1|1|1|1|1|Retain coverage|Regression|
|4.20|Dashboard|Pending returns|Dashboard cards, lifecycle and stock tests, responsive browser counts|1|1|1|1|1|1|1|Retain coverage|Regression|
|4.21|Dashboard|Pending payouts|Dashboard cards, lifecycle and stock tests, responsive browser counts|1|1|1|1|1|1|1|Retain coverage|Regression|
|4.22|Dashboard|Low stock|Dashboard cards, lifecycle and stock tests, responsive browser counts|1|1|1|1|1|1|1|Retain coverage|Regression|
|4.23|Dashboard|Visitor tracking and exclusions|RecordStorefrontVisit, visit_browser.py and visit_conversion PHPUnit|1|1|1|1|1|1|1|Isolated synthetic evidence|Retain HTTPS and checkout tests|
|4.24|Dashboard|Online window|RecordStorefrontVisit, visit_browser.py and visit_conversion PHPUnit|1|1|1|1|1|1|1|Isolated synthetic evidence|Retain HTTPS and checkout tests|
|4.25|Dashboard|Conversion attribution|RecordStorefrontVisit, visit_browser.py and visit_conversion PHPUnit|1|1|1|1|1|1|1|Isolated synthetic evidence|Retain HTTPS and checkout tests|
|4.26|Dashboard|Previous week visits|RecordStorefrontVisit, visit_browser.py and visit_conversion PHPUnit|1|1|1|1|1|1|1|Isolated synthetic evidence|Retain HTTPS and checkout tests|
|4.27|Dashboard|Timezone and coverage disclosure|RecordStorefrontVisit, visit_browser.py and visit_conversion PHPUnit|1|1|1|1|1|1|1|Isolated synthetic evidence|Retain HTTPS and checkout tests|
|5.1|Catalogue|Category lifecycle|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Category lifecycle and close gaps|
|5.2|Catalogue|Products|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Products and close gaps|
|5.3|Catalogue|Brands|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Brands and close gaps|
|5.4|Catalogue|Options and variants|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Options and variants and close gaps|
|5.5|Catalogue|Attributes|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Attributes and close gaps|
|5.6|Catalogue|Groups|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|1|3|Taxonomy and product filters tested|Verify remaining review and group workflows|
|5.7|Catalogue|Reviews and ratings|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Reviews and ratings and close gaps|
|5.8|Catalogue|Product media|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Product media and close gaps|
|5.9|Catalogue|Featured products|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Featured products and close gaps|
|5.10|Catalogue|Stock visibility|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Stock visibility and close gaps|
|5.11|Catalogue|Bulk import|AdminReviewController and MarketplaceExport|3|2|2|1|2|2|2|Approved product SEO only|Extend catalogue file coverage Verify Bulk import and close gaps|
|5.12|Catalogue|Bulk export|AdminReviewController, MarketplaceExport, filtered CSV and XLSX Chromium downloads|1|1|1|1|1|1|1|Retain permission and filtering tests|Regression|
|5.13|Catalogue|Search|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Search and close gaps|
|5.14|Catalogue|Filters|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|1|3|Taxonomy and product filters tested|Verify remaining review and group workflows|
|5.15|Catalogue|Sorting|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|1|3|Taxonomy and product filters tested|Verify remaining review and group workflows|
|5.16|Catalogue|Pagination|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|1|3|Taxonomy and product filters tested|Verify remaining review and group workflows|
|5.17|Catalogue|Validation|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Validation and close gaps|
|5.18|Catalogue|Duplicate prevention|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Duplicate prevention and close gaps|
|5.19|Catalogue|Metadata|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Metadata and close gaps|
|5.20|Catalogue|Slugs|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Slugs and close gaps|
|5.21|Catalogue|Product links|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Product links and close gaps|
|5.22|Catalogue|Variant links|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Variant links and close gaps|
|5.23|Catalogue|Offer links|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Offer links and close gaps|
|5.24|Catalogue|History|AdminTaxonomyController and AdminReviewController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify History and close gaps|
|5.25|Catalogue|Product approval|ProductModerationController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|6.1|Orders|Listing|AdminReviewController and ReturnController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Listing and close gaps|
|6.2|Orders|Detail|AdminReviewController and ReturnController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Detail and close gaps|
|6.3|Orders|Search and filters|AdminReviewController and ReturnController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Search and filters and close gaps|
|6.4|Orders|Seller splits|AdminReviewController and ReturnController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Seller splits and close gaps|
|6.5|Orders|Payments|AdminReviewController and ReturnController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Payments and close gaps|
|6.6|Orders|Addresses|AdminReviewController and ReturnController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Addresses and close gaps|
|6.7|Orders|History|AdminReviewController and ReturnController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify History and close gaps|
|6.8|Orders|Shipment controls|AdminReviewController and ReturnController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Shipment controls and close gaps|
|6.9|Orders|Tracking|AdminReviewController and ReturnController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Tracking and close gaps|
|6.10|Orders|Cancellation|AdminReviewController and ReturnController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Cancellation and close gaps|
|6.11|Orders|Returns|AdminReviewController and ReturnController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Returns and close gaps|
|6.12|Orders|Refunds|AdminReviewController and ReturnController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Refunds and close gaps|
|6.13|Orders|Evidence|AdminReviewController and ReturnController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Evidence and close gaps|
|6.14|Orders|Approvals|AdminReviewController and ReturnController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Approvals and close gaps|
|6.15|Orders|Private notes|AdminReviewController and ReturnController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Private notes and close gaps|
|6.16|Orders|Invoices|InvoiceController, RequireAdminSession, ShoppingCheckoutOrdersTest and visit_browser.py|1|1|1|1|1|1|1|External statutory review separate|Retain PDF ownership and audit regression|
|6.17|Orders|Credit notes|InvoiceController, RequireAdminSession, ShoppingCheckoutOrdersTest and visit_browser.py|1|1|1|1|1|1|1|External statutory review separate|Retain PDF ownership and audit regression|
|6.18|Orders|Customer-visible order notes|AdminReviewController, owner order API and admin_browser.py|1|1|1|1|1|1|1|None in local scope|Retain ownership and private-note tests Implement Customer-visible order notes|
|6.19|Orders|Order export|AdminReviewController, registered multi-seller COD test and HTTPS Chromium filtered exports|1|1|1|1|1|1|1|Preserve address exclusion|Regression|
|6.20|Vouchers|Code generation|AdminVoucherController and GiftVouchers|3|3|3|1|1|1|3|Partial workflow coverage|Verify Code generation with isolated fixtures and permission checks|
|6.21|Vouchers|Value|AdminVoucherController, draft isolation PHPUnit and HTTPS Chromium|1|1|1|1|1|1|1|Unissued test drafts only|Retain live redemption block|
|6.22|Vouchers|Currency|AdminVoucherController, draft isolation PHPUnit and HTTPS Chromium|1|1|1|1|1|1|1|Unissued test drafts only|Retain live redemption block|
|6.23|Vouchers|Recipient|AdminVoucherController, draft isolation PHPUnit and HTTPS Chromium|1|1|1|1|1|1|1|Unissued test drafts only|Retain live redemption block|
|6.24|Vouchers|Issue date|AdminVoucherController and GiftVouchers|3|3|3|1|1|1|3|Partial workflow coverage|Verify Issue date with isolated fixtures and permission checks|
|6.25|Vouchers|Expiry|AdminVoucherController, draft isolation PHPUnit and HTTPS Chromium|1|1|1|1|1|1|1|Unissued test drafts only|Retain live redemption block|
|6.26|Vouchers|Activation|AdminVoucherController and GiftVouchers|3|3|3|1|1|1|3|Partial workflow coverage|Verify Activation with isolated fixtures and permission checks|
|6.27|Vouchers|Redemption journal|AdminVoucherController and GiftVouchers|3|3|3|1|1|1|3|Partial workflow coverage|Verify Redemption journal with isolated fixtures and permission checks|
|6.28|Vouchers|Balance|AdminVoucherController and GiftVouchers|3|3|3|1|1|1|3|Partial workflow coverage|Verify Balance with isolated fixtures and permission checks|
|6.29|Vouchers|Duplicate prevention|AdminVoucherController and GiftVouchers|3|3|3|1|1|1|3|Partial workflow coverage|Verify Duplicate prevention with isolated fixtures and permission checks|
|6.30|Vouchers|Locks|AdminVoucherController and GiftVouchers|3|3|3|1|1|1|3|Partial workflow coverage|Verify Locks with isolated fixtures and permission checks|
|6.31|Vouchers|Idempotency|AdminVoucherController and GiftVouchers|3|3|3|1|1|1|3|Partial workflow coverage|Verify Idempotency with isolated fixtures and permission checks|
|6.32|Vouchers|Audit|AdminVoucherController, draft isolation PHPUnit and HTTPS Chromium|1|1|1|1|1|1|1|Unissued test drafts only|Retain live redemption block|
|6.33|Vouchers|Management|AdminVoucherController and GiftVouchers|3|3|3|1|1|1|3|Partial workflow coverage|Verify Management with isolated fixtures and permission checks|
|6.34|Vouchers|Real financial redemption|Commercial approval|5|5|5|5|5|3|4|Approved policy absent|Keep disabled|
|7.1|Sellers|Directory|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Directory and close gaps|
|7.2|Sellers|Onboarding|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Onboarding and close gaps|
|7.3|Sellers|Approval and rejection|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Approval and rejection and close gaps|
|7.4|Sellers|Activation and suspension|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Activation and suspension and close gaps|
|7.5|Sellers|Business profile|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Business profile and close gaps|
|7.6|Sellers|Documents|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Documents and close gaps|
|7.7|Sellers|GST|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify GST and close gaps|
|7.8|Sellers|Bank masking|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Bank masking and close gaps|
|7.9|Sellers|Staff|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Staff and close gaps|
|7.10|Sellers|Products|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Products and close gaps|
|7.11|Sellers|Orders|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Orders and close gaps|
|7.12|Sellers|Performance|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Performance and close gaps|
|7.13|Sellers|Stock|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Stock and close gaps|
|7.14|Sellers|Commission|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Commission and close gaps|
|7.15|Sellers|Balance|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Balance and close gaps|
|7.16|Sellers|Statements|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Statements and close gaps|
|7.17|Sellers|Payout requests|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Payout requests and close gaps|
|7.18|Sellers|Approval|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Approval and close gaps|
|7.19|Sellers|Payout history|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Payout history and close gaps|
|7.20|Sellers|Suspension propagation|AdminReviewController and SellerFinance|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Suspension propagation and close gaps|
|7.21|Sellers|Seller grouping|AdminReviewController groups, locked revisions, audited assignment and filters|1|1|1|1|1|1|1|No financial effects|Retain regression coverage|
|8.1|Finance|Transactions|AdminFinanceController transaction filters, mock capture and HTTPS Chromium|3|3|3|1|1|1|3|Browser verification uses empty reference result|Check populated transaction drilldown|
|8.2|Finance|Commission|AdminFinanceController and SettlementReview|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Commission and close gaps|
|8.3|Finance|Payables|AdminFinanceController and SettlementReview|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Payables and close gaps|
|8.4|Finance|Ledger|AdminFinanceController and SettlementReview|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Ledger and close gaps|
|8.5|Finance|Settlements|AdminFinanceController and SettlementReview|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Settlements and close gaps|
|8.6|Finance|Payouts|AdminFinanceController and SettlementReview|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Payouts and close gaps|
|8.7|Finance|Refund matching|AdminFinanceController and SettlementReview|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Refund matching and close gaps|
|8.8|Finance|Payment matching|AdminFinanceController and SettlementReview|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Payment matching and close gaps|
|8.9|Finance|Discrepancies|AdminFinanceController and SettlementReview|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Discrepancies and close gaps|
|8.10|Finance|Adjustments|AdminFinanceController and SettlementReview|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Adjustments and close gaps|
|8.11|Finance|Statements|SettlementReview, scoped CSV and XLSX export, Chromium and split packing|1|1|1|1|1|1|1|Approved statements only|Retain mismatch and ownership coverage|
|8.12|Finance|GST reports|InvoiceTaxReport, CreditNoteReview, AdminFinanceController, MarketplaceExport and finance Blade|1|1|1|1|1|1|1|Statutory and live refund verification separate|Retain InvoiceTaxReportTest and HTTPS finance regression|
|8.13|Finance|Exports|MarketplaceExport and finance filters|3|3|3|1|1|1|3|Partial workbook and filter matrix|Verify additional workbooks|
|8.14|Finance|Concurrent ledger claim exclusion|mysql_recovery.py|1|1|-|1|1|1|-|Repeat in regression|Retain test|
|9.1|Customers|Listing|AdminPortalController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Listing and close gaps|
|9.2|Customers|Details|AdminPortalController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Details and close gaps|
|9.3|Customers|Search and filters|AdminPortalController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Search and filters and close gaps|
|9.4|Customers|Addresses|AdminPortalController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Addresses and close gaps|
|9.5|Customers|Orders|AdminPortalController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Orders and close gaps|
|9.6|Customers|Activity|AdminPortalController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Activity and close gaps|
|9.7|Customers|Suspension and reactivation|AdminPortalController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|9.8|Groups|Name|AdminPortalController and customer memberships|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.9|Groups|Description|AdminPortalController and customer memberships|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.10|Groups|Status|AdminPortalController and customer memberships|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.11|Groups|Default|AdminPortalController and customer memberships|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.12|Groups|Assignment|AdminPortalController and customer memberships|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.13|Groups|Filters and reports|AdminPortalController and MarketplaceExport|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.14|Custom fields|Text|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.15|Custom fields|Textarea|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.16|Custom fields|Number|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.17|Custom fields|Select|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.18|Custom fields|Radio|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.19|Custom fields|Checkbox|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.20|Custom fields|Date|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.21|Custom fields|Required flags|AdminCustomerFieldController and profile retirement/re-activation browser test|1|1|1|1|1|1|1|Retain historical answer checks|Regression|
|9.22|Custom fields|Ordering|AdminCustomerFieldController and profile retirement/re-activation browser test|1|1|1|1|1|1|1|Retain historical answer checks|Regression|
|9.23|Custom fields|Status|AdminCustomerFieldController and profile retirement/re-activation browser test|1|1|1|1|1|1|1|Retain historical answer checks|Regression|
|9.24|Custom fields|Registration|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.25|Custom fields|Profile|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.26|Custom fields|Address|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.27|Custom fields|Validation|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.28|Custom fields|Rendering|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.29|Custom fields|Historical preservation|AdminCustomerFieldController and profile retirement/re-activation browser test|1|1|1|1|1|1|1|Retain historical answer checks|Regression|
|10.1|Marketing|Marketplace coupons|AdminCheckoutController and StorefrontContent|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Marketplace coupons and close gaps|
|10.2|Marketing|Seller coupons|AdminCheckoutController and StorefrontContent|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Seller coupons and close gaps|
|10.3|Marketing|Banners|AdminCheckoutController and StorefrontContent|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Banners and close gaps|
|10.4|Marketing|Restrictions|AdminCheckoutController and StorefrontContent|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Restrictions and close gaps|
|10.5|Marketing|Validity|AdminCheckoutController and StorefrontContent|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Validity and close gaps|
|10.6|Marketing|Limits|AdminCheckoutController and StorefrontContent|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Limits and close gaps|
|10.7|Marketing|Audit|AdminCheckoutController and StorefrontContent|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Audit and close gaps|
|10.8|Marketing|Consent|Customer notification preferences and consent history|3|3|3|1|1|1|2|No retrospective consent evidence|Verify consent history in Activity|
|10.9|Marketing|Overview|Marketing report, existing notice deliveries|3|3|3|1|1|2|2|Current audience and historical status counts only|Verify campaign-level reporting and permissions Add suppression and consent history Implement Overview|
|10.10|Marketing|Campaigns|AdminNoticeController version-pinned campaign drafts and archive|3|3|3|1|1|1|1|Draft lifecycle only|Add consent-aware simulated queue|
|10.11|Marketing|Subscribers|Marketing report, existing notice deliveries|3|3|3|1|1|2|2|Current audience and historical status counts only|Verify campaign-level reporting and permissions Add suppression and consent history Implement Subscribers|
|10.12|Marketing|Abandoned carts|AdminPortalController inactivity cutoff and eligible audience|3|3|3|1|1|1|1|Report only, no follow-up queue|Verify consent before simulated follow-up|
|10.13|Marketing|Marketing email|Campaign drafts and isolated MIME test|3|3|3|1|1|1|1|No campaign delivery queue|Implement isolated queued simulation|
|10.14|Marketing|Performance|Marketing report, existing notice deliveries|3|3|3|1|1|2|2|Current audience and historical status counts only|Verify campaign-level reporting and permissions Add suppression and consent history Implement Performance|
|10.15|Marketing|Segmentation|Marketing report, existing notice deliveries|3|3|3|1|1|2|2|Current audience and historical status counts only|Verify campaign-level reporting and permissions Add suppression and consent history Implement Segmentation|
|10.16|Marketing|Unsubscribe|NotificationController, OrderNotices, marketing suppression and Chromium|1|1|1|1|1|1|1|Verified for account-based marketing|Retain queued suppression and opt-out tests Implement Unsubscribe|
|10.17|Marketing|Suppression|NotificationController, OrderNotices, marketing suppression and Chromium|1|1|1|1|1|1|1|Verified for account-based marketing|Retain queued suppression and opt-out tests Implement Suppression|
|10.18|Marketing|Preview|AdminNoticeController inactive email drafts|3|3|3|1|1|2|2|Plain text preview only|Complete subject, HTML, fallback and safe event integration Implement Preview|
|10.19|Marketing|Test send|Campaign preview using ArrayTransport and synthetic recipients|1|1|1|1|1|1|1|No external delivery by design|Keep isolated transport|
|10.20|Marketing|Queue|CampaignPreview and DeliverOrderNotice via database queue|3|3|3|1|1|1|1|Consent-aware simulation only|Production campaign workflow requires separate authorization|
|10.21|Marketing|Duplicate prevention|Unique key, conditional claim, retry tests and MySQL contention e87e79213ea8|3|3|3|1|1|1|1|Proof covers simulated delivery only|Verify provider idempotency before external activation|
|10.22|Marketing|Outcomes|Campaign preview status counts and delivery reporting|3|3|3|1|1|1|1|Simulation outcomes only at campaign level|Preserve separation from provider outcomes|
|10.23|Marketing|Permissions|Marketing report, existing notice deliveries|3|3|3|1|1|2|2|Current audience and historical status counts only|Verify campaign-level reporting and permissions Implement Permissions|
|11.1|Templates|Order confirmation|AdminNoticeController and OrderNotices|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Order confirmation and close gaps|
|11.2|Templates|Order status|AdminNoticeController and OrderNotices|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Order status and close gaps|
|11.3|Templates|Shipment|AdminNoticeController and OrderNotices|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Shipment and close gaps|
|11.4|Templates|Delivery|AdminNoticeController and OrderNotices|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Delivery and close gaps|
|11.5|Templates|Cancellation|AdminNoticeController and OrderNotices|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Cancellation and close gaps|
|11.6|Templates|Return request|AdminNoticeController and OrderNotices|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Return request and close gaps|
|11.7|Templates|Return approval|AdminNoticeController and OrderNotices|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Return approval and close gaps|
|11.8|Templates|Refund|AdminNoticeController and OrderNotices|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Refund and close gaps|
|11.9|Templates|Seller approval|AdminNoticeController and OrderNotices|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Seller approval and close gaps|
|11.10|Templates|Payout|AdminNoticeController and OrderNotices|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Payout and close gaps|
|11.11|Templates|Variables|AdminNoticeController and OrderNotices|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Variables and close gaps|
|11.12|Templates|Preview|AdminNoticeController and OrderNotices|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Preview and close gaps|
|11.13|Templates|Activation|AdminNoticeController and OrderNotices|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Activation and close gaps|
|11.14|Templates|Versions|AdminNoticeController and OrderNotices|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Versions and close gaps|
|11.15|Templates|Fallback|AdminNoticeController and OrderNotices|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Fallback and close gaps|
|11.16|Templates|Plain text|AdminNoticeController and OrderNotices|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Plain text and close gaps|
|11.17|Templates|Mock delivery|ArrayTransport for marketing and cart templates|3|3|3|1|1|1|1|Other topics lack test delivery|Extend isolated preview to other topics|
|11.18|Templates|Registration|AdminNoticeController versioned email drafts|3|3|3|1|1|2|2|Inactive preview only|Verify fallback and event integration|
|11.19|Templates|Verification|AdminNoticeController versioned email drafts|3|3|3|1|1|2|2|Inactive preview only|Verify fallback and event integration|
|11.20|Templates|Reset|AdminNoticeController versioned email drafts|3|3|3|1|1|2|2|Inactive preview only|Verify fallback and event integration|
|11.21|Templates|Payment confirmation|AdminNoticeController versioned email drafts|3|3|3|1|1|2|2|Inactive preview only|Verify fallback and event integration|
|11.22|Templates|Seller registration|AdminNoticeController versioned email drafts|3|3|3|1|1|2|2|Inactive preview only|Verify fallback and event integration|
|11.23|Templates|Gift voucher|AdminNoticeController versioned email drafts|3|3|3|1|1|2|2|Inactive preview only|Verify fallback and event integration|
|11.24|Templates|Abandoned cart|AdminNoticeController versioned email drafts|3|3|3|1|1|2|2|Inactive preview only|Verify fallback and event integration|
|11.25|Templates|Marketing|AdminNoticeController versioned email drafts|3|3|3|1|1|2|2|Inactive preview only|Verify fallback and event integration|
|11.26|Templates|Name|Template name stored per email revision|3|3|3|1|1|1|1|Draft metadata only|Verify integration with approved transactional templates|
|11.27|Templates|Subject|Header-safe subject stored per email revision|3|3|3|1|1|1|1|Draft metadata only|Verify integration with approved transactional templates|
|11.28|Templates|Sanitized HTML|Restricted HTML stored per email revision|3|3|3|1|1|1|1|Draft metadata only|Verify integration with approved transactional templates|
|12.1|Localisation|Location name|AdminSettingsController and StorefrontContentController|1|1|1|1|1|1|1|Retain coverage|Regression|
|12.2|Localisation|Address|AdminSettingsController and StorefrontContentController|1|1|1|1|1|1|1|Retain coverage|Regression|
|12.3|Localisation|Contact|AdminSettingsController and StorefrontContentController|1|1|1|1|1|1|1|Retain coverage|Regression|
|12.4|Localisation|Hours|AdminSettingsController and StorefrontContentController|1|1|1|1|1|1|1|Retain coverage|Regression|
|12.5|Localisation|Active|AdminSettingsController and StorefrontContentController|1|1|1|1|1|1|1|Retain coverage|Regression|
|12.6|Localisation|Ownership|AdminSettingsController and StorefrontContentController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.7|Localisation|Stock labels|MarketplaceLabels and AdminSettingsController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.8|Localisation|Availability mapping|MarketplaceLabels and AdminSettingsController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.9|Localisation|Status ordering|MarketplaceLabels and inventory status filter|1|1|1|1|1|1|1|Retain stock calculation safeguards|Repeat inventory_monitor and visit_browser.py|
|12.10|Localisation|Order labels|MarketplaceLabels and AdminSettingsController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.11|Localisation|Descriptions|MarketplaceLabels and AdminSettingsController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.12|Localisation|Safe activation|MarketplaceLabels and AdminSettingsController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.13|Localisation|Awaiting products|MarketplaceLabels and return settings|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.14|Localisation|Complete|MarketplaceLabels and return settings|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.15|Localisation|Pending|MarketplaceLabels and return settings|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.16|Localisation|Credit issued|MarketplaceLabels and return settings|3|2|2|1|1|2|2|No corresponding financial or replacement event|Verify event mapping without deriving events from labels Implement Credit issued|
|12.17|Localisation|Refunded|MarketplaceLabels and return settings|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.18|Localisation|Replacement sent|MarketplaceLabels and return settings|3|2|2|1|1|2|2|No corresponding financial or replacement event|Verify event mapping without deriving events from labels Implement Replacement sent|
|12.19|Localisation|Dead on arrival|ReturnReasons and ReturnController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.20|Localisation|Faulty|ReturnReasons and ReturnController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.21|Localisation|Order error|ReturnReasons and ReturnController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.22|Localisation|Other|ReturnReasons and ReturnController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.23|Localisation|Wrong item|ReturnReasons and ReturnController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.24|Localisation|Details required|ReturnReasons and ReturnController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.25|Localisation|Reason history|ReturnReasons and ReturnController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.26|Localisation|Centimeter|ProductMeasurements and AdminSettingsController|1|1|1|1|1|1|1|Retain coverage|Regression|
|12.27|Localisation|Inch|ProductMeasurements and AdminSettingsController|1|1|1|1|1|1|1|Retain coverage|Regression|
|12.28|Localisation|Millimeter|ProductMeasurements and saved unit settings in Chromium|1|1|1|1|1|1|1|Stored units unchanged|Regression|
|12.29|Localisation|Gram|ProductMeasurements and AdminSettingsController|1|1|1|1|1|1|1|Retain coverage|Regression|
|12.30|Localisation|Kilogram|ProductMeasurements and AdminSettingsController|1|1|1|1|1|1|1|Retain coverage|Regression|
|12.31|Localisation|Ounce|ProductMeasurements and saved unit settings in Chromium|1|1|1|1|1|1|1|Stored units unchanged|Regression|
|12.32|Localisation|Pound|ProductMeasurements and saved unit settings in Chromium|1|1|1|1|1|1|1|Stored units unchanged|Regression|
|12.33|Localisation|Countries|Versioned settings and location directory|1|1|1|1|1|1|1|Directory labels only|Retain seller suspension tests Implement Countries|
|12.34|Localisation|Zones|Versioned settings and location directory|1|1|1|1|1|1|1|Directory labels only|Retain seller suspension tests Implement Zones|
|12.35|Localisation|Languages|Versioned settings and location directory|1|1|1|1|1|1|1|Directory labels only|Retain seller suspension tests Implement Languages|
|12.36|Localisation|Tax rates|CheckoutConfigurationController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Tax rates and close gaps|
|12.37|Localisation|Classes|CheckoutConfigurationController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Classes and close gaps|
|12.38|Localisation|Regions|CheckoutConfigurationController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Regions and close gaps|
|12.39|Localisation|Effective dates|CheckoutConfigurationController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Effective dates and close gaps|
|12.40|Localisation|Assignments|CheckoutConfigurationController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Assignments and close gaps|
|12.41|Localisation|Historical reference|CheckoutConfigurationController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Historical reference and close gaps|
|12.42|Localisation|States|Versioned settings and location directory|1|1|1|1|1|1|1|Directory labels only|Retain seller suspension tests Verify States and close gaps|
|12.43|Localisation|Currencies|CheckoutConfigurationController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Currencies and close gaps|
|12.44|Localisation|Timezone|CheckoutConfigurationController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Timezone and close gaps|
|13.1|Reports|Sales|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Sales and close gaps|
|13.2|Reports|Orders|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Orders and close gaps|
|13.3|Reports|Products|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Products and close gaps|
|13.4|Reports|Product performance|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Product performance and close gaps|
|13.5|Reports|Customers|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Customers and close gaps|
|13.6|Reports|Seller performance|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Seller performance and close gaps|
|13.7|Reports|Seller sales|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Seller sales and close gaps|
|13.8|Reports|Inventory|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Inventory and close gaps|
|13.9|Reports|Movements|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Movements and close gaps|
|13.10|Reports|Returns|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Returns and close gaps|
|13.11|Reports|Refunds|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Refunds and close gaps|
|13.12|Reports|Coupons|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Coupons and close gaps|
|13.13|Reports|Tax|InvoiceTaxReport, CreditNoteReview, AdminFinanceController, MarketplaceExport and finance Blade|1|1|1|1|1|1|1|Statutory and live refund verification separate|Retain InvoiceTaxReportTest and HTTPS finance regression|
|13.14|Reports|Commission|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Commission and close gaps|
|13.15|Reports|Settlement|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Settlement and close gaps|
|13.16|Reports|Payout|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Payout and close gaps|
|13.17|Reports|Reconciliation|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Reconciliation and close gaps|
|13.18|Reports|Dates|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Dates and close gaps|
|13.19|Reports|Seller filters|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Seller filters and close gaps|
|13.20|Reports|Category filters|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Category filters and close gaps|
|13.21|Reports|Status|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Status and close gaps|
|13.22|Reports|Pagination|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Pagination and close gaps|
|13.23|Reports|Totals|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Totals and close gaps|
|13.24|Reports|Charts|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Charts and close gaps|
|13.25|Reports|CSV|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify CSV and close gaps|
|13.26|Reports|Excel|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Excel and close gaps|
|13.27|Reports|Permission scope|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Permission scope and close gaps|
|13.28|Reports|Formula protection|MarketplaceExport and admin controllers|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Formula protection and close gaps|
|13.29|Reports|Customer groups|Customer group summaries and filtered CSV and XLSX|3|3|3|1|2|2|2|Partial report coverage|Reconcile date, chart, export and permission coverage Implement Customer groups|
|13.30|Reports|Vouchers|AdminVoucherController draft report|3|3|3|1|2|2|2|Partial report coverage|Reconcile date, chart, export and permission coverage Implement Vouchers|
|13.31|Reports|Marketing|Marketing delivery status totals|3|3|3|1|2|2|2|Partial report coverage|Reconcile date, chart, export and permission coverage Implement Marketing|
|13.32|Reports|Visits and conversion|Dashboard visit cohort comparison|3|3|3|1|2|2|2|Partial report coverage|Reconcile date, chart, export and permission coverage Implement Visits and conversion|
|14.1|System|General settings|AdminSettingsController and AdminStaffController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify General settings and close gaps|
|14.2|System|Store details|AdminSettingsController and AdminStaffController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Store details and close gaps|
|14.3|System|Branding|AdminSettingsController and AdminStaffController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Branding and close gaps|
|14.4|System|Email|AdminSettingsController and AdminStaffController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Email and close gaps|
|14.5|System|Notifications|AdminSettingsController and AdminStaffController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Notifications and close gaps|
|14.6|System|Payments|AdminSettingsController and AdminStaffController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Payments and close gaps|
|14.7|System|Shipping|AdminSettingsController and AdminStaffController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Shipping and close gaps|
|14.8|System|Checkout|AdminSettingsController and AdminStaffController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Checkout and close gaps|
|14.9|System|Users|AdminSettingsController and AdminStaffController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Users and close gaps|
|14.10|System|Roles|AdminSettingsController and AdminStaffController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Roles and close gaps|
|14.11|System|Activity|AdminSettingsController and AdminStaffController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Activity and close gaps|
|14.12|System|Audit|AdminSettingsController and AdminStaffController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Audit and close gaps|
|14.13|System|Health|AdminSettingsController and AdminStaffController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Health and close gaps|
|14.14|System|Queue|AdminSettingsController and AdminStaffController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Queue and close gaps|
|14.15|System|Scheduler|AdminSettingsController and AdminStaffController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Scheduler and close gaps|
|14.16|System|Backup|AdminSettingsController and AdminStaffController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Backup and close gaps|
|14.17|System|Maintenance|AdminSettingsController and AdminStaffController|3|3|3|3|3|3|4|End-to-end coverage incomplete|Verify Maintenance and close gaps|
|15.1|Standards|Authorization|Laravel middleware and domain services|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Authorization and close gaps|
|15.2|Standards|CSRF|Laravel middleware and domain services|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify CSRF and close gaps|
|15.3|Standards|IDOR|Laravel middleware and domain services|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify IDOR and close gaps|
|15.4|Standards|SQL safety|Laravel middleware and domain services|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify SQL safety and close gaps|
|15.5|Standards|Escaping|Laravel middleware and domain services|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Escaping and close gaps|
|15.6|Standards|Mass assignment|Laravel middleware and domain services|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Mass assignment and close gaps|
|15.7|Standards|Privacy|Laravel middleware and domain services|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Privacy and close gaps|
|15.8|Standards|Transactions|Laravel middleware and domain services|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Transactions and close gaps|
|15.9|Standards|API compatibility|Laravel middleware and domain services|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify API compatibility and close gaps|
|15.10|Standards|Migration preservation|Laravel middleware and domain services|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Migration preservation and close gaps|
|15.11|Standards|Indexes|Laravel middleware and domain services|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Indexes and close gaps|
|15.12|Standards|Query growth|Laravel middleware and domain services|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Query growth and close gaps|
|15.13|Standards|Responsive UI|Laravel middleware and domain services|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Responsive UI and close gaps|
|16.1|Verification|Authentication|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Authentication and close gaps|
|16.2|Verification|Role matrix|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Role matrix and close gaps|
|16.3|Verification|Denied routes|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Denied routes and close gaps|
|16.4|Verification|Validation|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Validation and close gaps|
|16.5|Verification|Status|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Status and close gaps|
|16.6|Verification|History|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify History and close gaps|
|16.7|Verification|Search|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Search and close gaps|
|16.8|Verification|Pagination|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Pagination and close gaps|
|16.9|Verification|Exports|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Exports and close gaps|
|16.10|Verification|Isolation|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Isolation and close gaps|
|16.11|Verification|Groups|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Groups and close gaps|
|16.12|Verification|Fields|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Fields and close gaps|
|16.13|Verification|Localisation|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Localisation and close gaps|
|16.14|Verification|Conversions|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Conversions and close gaps|
|16.15|Verification|Voucher safety|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Voucher safety and close gaps|
|16.16|Verification|Template security|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Template security and close gaps|
|16.17|Verification|Consent|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Consent and close gaps|
|16.18|Verification|Finance|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Finance and close gaps|
|16.19|Verification|Analytics|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Analytics and close gaps|
|16.20|Verification|SQLite|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify SQLite and close gaps|
|16.21|Verification|MySQL|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify MySQL and close gaps|
|16.22|Verification|Regression|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Regression and close gaps|
|16.23|Verification|Browser widths|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Browser widths and close gaps|
|16.24|Verification|Pint|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Pint and close gaps|
|16.25|Verification|JS|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify JS and close gaps|
|16.26|Verification|Build|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Build and close gaps|
|16.27|Verification|Composer checks|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Composer checks and close gaps|
|16.28|Verification|Dependency audits|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Dependency audits and close gaps|
|16.29|Verification|Whitespace|PHPUnit and Chromium|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Whitespace and close gaps|
|17.1|Integration|Phase 13 additions|Original register|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Phase 13 additions and close gaps|
|17.2|Integration|Phase 14 additions|Original register|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Phase 14 additions and close gaps|
|17.3|Integration|Phase 15 integration|Original register|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Phase 15 integration and close gaps|
|18.1|Documentation|Audit|Phase reports|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Audit and close gaps|
|18.2|Documentation|Supplementary acceptance|Phase reports|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Supplementary acceptance and close gaps|
|18.3|Documentation|Implementation report|Phase reports|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Implementation report and close gaps|
|18.4|Documentation|User guide|Phase reports|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify User guide and close gaps|
|18.5|Documentation|Progress|Phase reports|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Progress and close gaps|
|18.6|Documentation|Master report|Phase reports|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Master report and close gaps|
|18.7|Documentation|Phase reports|Phase reports|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Phase reports and close gaps|
|19.1|Safeguards|Data preservation|Git and QA isolation|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Data preservation and close gaps|
|19.2|Safeguards|External side effects|Git and QA isolation|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify External side effects and close gaps|
|19.3|Safeguards|Dependencies|Git and QA isolation|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Dependencies and close gaps|
|19.4|Safeguards|Release controls|Git and QA isolation|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Release controls and close gaps|
|20.1|Acceptance|Totals and evidence|Phase reports|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Totals and evidence and close gaps|
|20.2|Acceptance|Release assessment|Phase reports|3|-|3|-|-|3|4|End-to-end coverage incomplete|Verify Release assessment and close gaps|
