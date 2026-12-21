# Admin panel guide

Use Menu to collapse or expand navigation. Tab to a section and press Enter to toggle it. Account opens My profile and Sign out. A missing section can reflect your role. Access checks also run on the server.

Finance users can filter Overview by order creation dates. The comparison defaults to seven calendar days ending today, including the partial current day. A custom range compares with an equally long immediately preceding range in the displayed application timezone. Other cards retain their own labels and filters.

Gross merchandise value sums order subtotals before discounts and returns. Order totals include tax and shipping. Recorded marketplace revenue is ledger commission including reversals. Seller earnings are ledger amounts less commission, separate from balances after payout reservations. Refunds are reported from refunded adjustments. Avoid subtracting a reversal twice. Net merchandise sales would require item discounts and merchandise-only reversals excluding tax and shipping. The comparison does not report that figure.

## Visits and conversion

Finance dashboard comparisons count sessions starting in each date range in the displayed application timezone. A session converts once when any linked quote results in an order, including later online confirmation. Cancellations and refunds do not reverse placement. Divide converted sessions by measured sessions. A missing denominator shows no data. People online counts sessions seen within five minutes, not unique people. The earliest observation does not guarantee continuous coverage.

Measurement is off by default. After privacy review and migration, MARKETPLACE_MEASURE_VISITS=true enables production HTTPS tracking. An opaque Secure HttpOnly cookie expires after 30 idle minutes. Only a hash and timestamps are stored for visits. Quote links can indirectly identify customers and need restricted access and a retention policy. Eligible storefront page views exclude web staff sessions, known bots, prefetches and DNT or GPC signals. Unidentified automation and clients refusing cookies can skew counts. Local and testing environments do not contribute production data.

## Catalogue filters

Use Categories or Brands to find active or inactive entries. Attributes offers a filter for use in search facets. Choose alphabetical or creation order, then Search. Pagination retains these selections. Reset filters restores the full authorized listing.

Under Products, combine a category or brand ID with an exact barcode, seller ID or SKU. Seller and SKU must describe the same offer on the matching variant. Results show the entire matching product and its related offers for comparison. Filtering does not alter offer data.

## Customer groups

Under Customers, super administrators can open Manage customer groups to create or edit a name, description and status. Making a group the default replaces the previous default. Unassigned customers follow the current default. Changing the default does not change explicit assignments. Inactive groups retain assignments and cannot receive new ones.

Staff with both customer view and update permissions can select an active group or Follow default for an eligible customer. Confirm the update. Refresh after a conflict before reapplying a change. Filter by group to see matching customer counts. This does not authorize marketing, apply discounts or change account roles.

Under Attributes, enter the exact group name and value type to narrow a catalogue search. Group labels are stored per attribute.

Administrators with customers.view and reports.view can export the applied customer filters as CSV or XLSX. Each nonempty group has a customer total and suspended count. Suspended customers are already included in the total. Downloads exclude names of individual customers, addresses and email. Each export request is audited.

## Configuring customer fields

Super administrators with both customer permissions can open Customers, expand Manage customer groups and follow Configure customer fields. Create a field in the registration, profile or address context. Select and radio options use one line per distinct choice. Lower positions appear first. Fields start inactive unless activated. Preview changes on an isolated instance before requiring answers. Required checkboxes require affirmative selection. Number fields allow six decimal places. Dates use YYYY-MM-DD. Never ask for credentials, payment data or unnecessary personal details.

A label, context, type and choice list stay fixed once saved. To replace a definition, deactivate it and create a distinct label. Deactivation hides stored answers. Reactivation makes those answers available again to the same account in the original context. Registration answers are not returned by the public definition endpoint. Existing assignments are separate from group membership.

## Product measurements and returns

In Settings, select the length and weight units and confirm with your current password. Product variant details convert recorded millimeters and grams for display, rounded to six decimal places. Missing measurements are omitted. Centimeters and kilograms are the defaults. Catalogue values, shipping quotes and transaction currency stay unchanged.

For each return reason select inactive, active with optional details, or active with required details. With no active reasons the existing free-text workflow applies. A coded request records the code, label and any details together in its history. Changes do not rewrite existing reasons. The existing free-text API remains available. Selecting a reason does not approve a return or trigger a refund.

## Order exports

Open Orders and apply filters before downloading. The CSV and Excel links require orders.view, finance.view and reports.view. Each matching order appears once. A seller filter identifies matching orders, while totals include every seller in those orders. Customer addresses and payment credentials are excluded.

## Voucher drafts

Finance staff with finance.view can open Finance and then Voucher drafts. Only super administrators with finance.reconcile may change drafts. Enter amounts in INR paise, supply a planned issue date, optional expiry and recipient email, then confirm with the current password. Recipient email is encrypted and omitted from listings. Drafts start disabled. Enabling a draft does not issue a voucher, send a message or create financial value. The random identifier is discarded after hashing and cannot be retrieved. There is no live redemption route. Do not enter real recipients during testing.

Filter by draft ID or state. Redemption history is read-only. The displayed unused amount is a draft calculation and is never a payable balance. Funding, liability, tax, expiry and refund policies still require approval.

## Store directory and display labels

Under Settings, open Manage store locations. Enter a unique lowercase code, public name, street address, public contact details and operating hours. Blank ownership creates a marketplace location. For a seller location use the ID of an approved seller. The owner and code cannot change. Confirm with your password. Set inactive to remove a location from the directory. Seller suspension also hides the location from the public directory. Public locations are available through Store locations in the footer.

Under Stock and order display labels, configure a caption, description and position. The order filter retains its original four status keys. Disabled overrides fall back to their standard captions. Order filter positions control listing order. Stock quantity is always calculated from existing balances. Display preferences cannot alter an order, stock quantity, tax or shipping amount.

## Orders, catalogue and regional settings

In Orders, expand the matching order. Operations and super administrators with order viewing and management rights can publish a permanent plain-text message to the registered buyer. Check the order number and confirm publication. The buyer sees the message in account order details. Use the private note form for staff discussion. No external message is sent.

In Products, use Catalogue CSV or XLSX for the filtered product list, newest first. Reports access is required. The metadata importer accepts a separate UTF-8 CSV with header `id,meta_title,meta_description` and up to 100 unique approved product IDs. Blank cells clear metadata. Review all rows before confirming. A conflict or invalid record rejects the batch. This tool cannot change offers, prices, inventory or approval.

In Settings, enter one directory choice per line for countries, states, zones and service languages. Select these values when editing a store location. Removing a choice preserves existing locations. Return labels are display text only. No label issues credit or dispatches a replacement.

Marketing requires super administrator access with role management, customer and report permissions. The group filter applies to current subscribers. The date range applies to email delivery records across all groups. Neither report grants permission to send a campaign.

### Consent and previews

Customers can select Unsubscribe from marketing in Notifications without changing other preferences. To block future opt-ins, use Marketing, expand Suppress marketing for the matching account and confirm with your current password. Release leaves marketing off. The customer must explicitly opt back in. Essential notices remain separate.

In Notifications, select an email draft topic and load settings. Use only the listed variables and plain text. The preview uses synthetic values. Saving retains an inactive revision. Drafts cannot activate campaigns or change verification and password reset messages.

## Marketing drafts and consent

In Notifications choose Marketing or Abandoned cart and save an inactive email revision with a name, a single-line subject and all required body variables. Optional HTML accepts only p, strong, em and br without attributes. In Marketing open Campaign drafts, select the version and optional active group, enter a unique campaign name and confirm with your current password. Later edits do not change that draft. Test in memory uses synthetic content and never contacts subscribers. Archive disables further tests.

Review current eligible subscribers shows current consent, not past membership. A disabled target group makes this link unavailable. Choose Cart inactivity before to review candidate carts in application time. An empty result does not prove there are no abandoned carts. No reminder is scheduled. Staff with audit access can open Customer consent changes and filter by actor. The history starts with recorded customer changes. Administrative suppressions are separate and releasing one does not restore consent.

## Seller groups

Staff with seller view and approval permissions can create a named group in Sellers. Open a seller, select Change seller group, choose the group or Unassigned and confirm with the current password. Refresh after a stale edit. Use the Seller group filter to narrow the list. Grouping is administrative only and changes neither commissions nor access rights. Staff cannot group a seller they belong to.

## Queue a campaign simulation

Under Marketing, open Campaign drafts. Review the current eligible subscribers and enter a customer ID in an unarchived draft. Confirm Queue simulation with your password. The ID checks eligibility only. A worker uses the pinned content with sample values and an in-memory mailbox. No customer address is used for delivery. One simulation is allowed per draft and customer. Use a separate draft for a new test.

Refresh the draft to check totals. Queued means waiting for the configured worker. Captured in memory means the simulated transport accepted the test. Suppressed means the audience, consent or draft no longer qualified. A transient failure can retry. These results are separate from actual delivery statistics. No automatic cart reminder is enabled.

## Dashboard comparisons and ledger lookup

The selected period defaults to seven calendar days through today. The previous period has the same number of days immediately before it. Recorded commission belongs to the order creation period and includes later ledger adjustments. A missing ledger is not evidence of zero revenue. Low stock is counted by offer after reservations and damaged quantities.

Use Event Key in Finance ? Ledger to find an exact ledger reference. CSV and Excel links retain applied filters. Apply the filters before downloading. The end date cannot precede the start date.

## Visit comparisons

Overview shows visit cohorts in UTC. A visit counts as converted once when at least one linked checkout produces an order. The order can occur later. People online counts recently active sessions, not identified people. A session leaves this count after five minutes without activity. After 30 minutes without activity a new visit starts. Missing coverage is not a zero conversion rate.

Finance filters use exact provider and transaction references, payout request keys or adjustment kinds where those columns are available. Apply the filter before exporting.

## Statements and issued documents

Under Finance select Settlements and open Seller statements. Each statement compares the linked ledger amounts, seller, fees and claims with the stored total. A mismatch requires review and prevents approval. Approved matching statements offer CSV and XLSX in INR minor units. Approval and download do not transfer money.

Use Issued Invoices, Credit Notes or Order Summaries to search existing document versions by number or order ID. Obtain an authorized document from its order. An absent record means no matching version was found, not that tax is zero.

## GST review

Open Finance and select GST Review. Filter by order status and creation dates before downloading CSV or Excel. The report includes cancelled and unpaid orders. Each row uses the recorded tax total before credits. A blank component means pricing could not be verified. Check original documents for seller details and HSN warnings. A matching amount does not establish GST compliance. Issued invoices and credit notes also accept a seller account ID. Consolidated order summaries cover the whole order.

## Stock filters

In Settings change the stock label positions to control the order of availability choices under Inventory. A disabled custom label falls back to the standard wording. Available units exclude reserved and damaged stock. The filter also applies to CSV and Excel downloads.

## Seller GST

Select Seller GST under Finance. Filter by seller account, order ID, seller order status and creation date. The row includes historical item and shipping tax before credits. Export the current selection as CSV or Excel. Compare component sums with GST Review for the same order. Never combine the two reports into a single tax total. The seller details warning checks all lines in the order.

## Reviewing credit notes

Open Finance and select Credit Notes. Credit and tax amounts appear as positive INR minor units. The register checks the issued document against the seller order and recorded adjustment. A review warning leaves credit amounts blank. Check the original document and adjustment before using those records. Count only the applicable version and verify payment separately.

## Downloading invoices and credit notes

Open Orders and expand the matching order number. Check the seller order number before selecting Download seller invoice or the credit note for the adjustment. Keep downloaded PDFs private. If a historical document needs review, report the order and adjustment IDs for reconciliation. Do not issue a replacement from current prices.

## Invoice GST reconciliation

In Finance, open Invoice Gst. Filter by seller account, order ID, seller order status or seller order creation dates. Each seller order includes the latest version of its invoice and each associated credit, even when the credit was issued after the selected creation period. Read amounts in INR paise. Net GST equals invoice GST less credited GST. The page totals cover reconciled rows on that page. Filtered CSV and Excel include every matching page and preserve review flags.

A dash is not zero. For review rows check the original seller invoice, the finalized adjustments and the corresponding credit documents. A credit document does not prove that a refund was transferred. Use payment reconciliation separately. This operational report does not determine statutory reporting periods.
