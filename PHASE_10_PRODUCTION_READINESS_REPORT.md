# Phase 10 production readiness

## Current result on 17 December 2026

The [external checks](PHASE_9_TO_12_FINAL_REPORT.md#external-verification-and-historical-exceptions) still require an authorized Razorpay test merchant (9.3), statutory GST review and historical seller evidence (9.4), and email, SMS and WhatsApp delivery receipts (9.9).

All ten criteria passed local verification, including 10.7. Production release is on hold. The consolidated suite passed 124 tests with 1,234 assertions. Earlier status notes below are historical.

### Security and performance

Both the inventory job and direct reports use `app/Support/CsvCell.php` to neutralize spreadsheet formulas. The regression covers SKU, product and variant fields and revocation before download. Signed tracking pages retain a restrictive referrer policy. Authenticated responses and seller and account shells use private, no-store caching. Login, token expiry, rate limiting, file access, invoice isolation and stale seller views were checked. The portal query regression permits at most one additional query when a single page grows from one to six orders. Existing image processing limits WebP dimensions. Keyboard focus, the skip link, busy state and responsive layouts are present. This is a local regression assessment, with no claim of production load capacity or accessibility certification.

PHP 8.5.12, Laravel 13.46.0, Composer 2.11.2 and Node 22.12.0 were used. Dirty and repository-wide Pint, JavaScript syntax, Vite production build, Composer validation and platform requirements, npm audit and Git whitespace passed. The optional fontaine warning remains. The scoped pattern scan found zero matches in application code, routes, migrations, resources, tests, configuration and workflows.

**10.7 passed on the working project.** The previous audit reported 28 advisories across seven transitive packages. Approval covered the previously tested updates. Only those seven package entries changed in composer.lock. The root manifest, development dependencies and all other package entries were preserved. There were no package additions, removals or major upgrades. Installed source references matched the tested candidate. The final project lock SHA-256 is 522A678D20EB1FD670194625007F803C3EE0BC59F1E5C544FFBDD6E2DDD6F8A1.

Composer validation, package discovery, platform requirements, installed audit and locked audit passed on PHP 8.5.12. Both audits reported zero advisories. The project regression passed 124 tests and 1,234 assertions on in-memory SQLite with no failures. Repository-wide Pint left all 246 inspected PHP files unchanged. JavaScript syntax, the production Vite build, npm audit and Git whitespace checks passed. The optional fontaine warning remains.

Chromium used the real local application and the populated QA database. Seller sign-in, owner PDF download, tab switching, logout and revoked-token rejection passed. Guest OTP tracking, signed-link isolation in a second session and responsive layouts passed at 390, 768 and 1440 pixels. The guest email was intercepted. No external message receipt is claimed.

### Backup and restore

- `MARKETPLACE_BACKUP_SCHEDULE_ENABLED=true` enables both scheduled commands. `MARKETPLACE_BACKUP_CRON` defaults to 02:00 in the application timezone. `php artisan schedule:list --no-interaction` showed both backups and five-minute notification recovery. Set `MARKETPLACE_MYSQLDUMP_PATH` to the matching client binary and store a dedicated random `MARKETPLACE_BACKUP_PASSWORD` of at least 24 characters separately from archives.
- `php artisan marketplace:db-backup --no-interaction` produces a private SQL dump. The SQL file is plaintext. Restrict permissions and encrypt the off-host copy. `php artisan marketplace:app-backup --no-interaction` uses AES-encrypted ZIP entries with a SHA-256 manifest. Keep the application key, environment and archive password in separate secure storage. Backups exclude previous archives, environment files and key files. The application archive test restored private and public fixtures and checked each digest.
- Confirm the isolated server identity, create a new empty database and restore only there with the matching MySQL client. Compare sorted row dumps, counts, trigger definitions and control totals. Extract the ZIP in an empty isolated directory, compare every file with the manifest, install locked packages, provide isolated configuration and test private document access. Never point the drill at a live database.
- The 16 December SQL restore used `marketplace_qa_1216_1815` on QA port 13319. All 67 tables matched the data digest and 14 triggers were present. All 43 migrations were applied. Prior forward migration checks retained populated order, invoice and ledger data. The final migration status had nothing outstanding.

### Deployment and recovery procedures

1. Provision a Linux release host with PHP 8.5, Composer, Node 22.12 or a compatible version, MySQL 8.4 client, ZIP AES, GD WebP, Git, curl and flock. Install the reviewed `.github/marketplace-release` as `/usr/local/bin/marketplace-release` with executable permissions on the host. Provide `/srv/marketplace/repository.git` with a trusted origin, `releases`, `shared/.env`, `shared/storage/app/private`, `shared/storage/app/public` and `shared/health-url` containing the host’s HTTPS URL ending in `/api/v1/health`. Serve only `current/public`. Set a shared application group and restrict writable paths.
2. Set `APP_ENV=production`, `APP_DEBUG=false`, an HTTPS `APP_URL`, secure and encrypted session settings, correct database and provider secrets, and explicit operational policies. Use separate staging credentials. Retain `MAIL_MAILER=log` locally. For Redis set `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis`, and supply the Redis client, host, port and authentication. Choose distinct database and key prefixes per environment.
3. Supervise `php artisan queue:work redis --sleep=3 --tries=4 --timeout=60 --no-interaction` from the current release with automatic restart and retry-after longer than timeout. Run `php artisan schedule:run --no-interaction` every minute. Monitor failed jobs, notices awaiting review, worker age, backup age, storage, HTTP 5xx and request IDs. Forward application logs to restricted centralized storage. Use `/up` for boot and `/api/v1/health` for database, cache and release status.
4. After separate authorization, review the main-branch SHA and confirm a restorable backup. Use SSH with verified host keys to invoke the installed helper with that 40-character SHA, or manually dispatch `.github/workflows/deploy.yml` on main. Protect staging and production with required reviewers. Configure environment secrets `SSH_PRIVATE_KEY`, `SSH_KNOWN_HOSTS` and variables `SSH_USER`, `SSH_HOST`. The helper builds the approved revision, links uploads, creates backups, runs forward migrations, switches the current link and checks both health and SHA before restarting workers. For incompatible changes, use a maintenance window with `php artisan down --no-interaction` and `php artisan up --no-interaction` around the work. Restore availability before the health probe.
5. On a failed post-switch probe the helper restores the previous link when available. For manual rollback, verify schema compatibility, point a sibling symlink to the recorded previous release and atomically rename it over `current`. Restart workers, reload PHP if needed, verify health and compare totals. On first release or incompatible schema failure, keep traffic off and prepare a forward fix. Do not reverse migrations or overwrite ledgers. Rehearse recovery on isolated copies.

Both shell bodies passed syntax checks. The probe accepted a healthy matching SHA and rejected stale or unhealthy mock responses. A simulated database failure returned a redacted 503. A separate shell exercise replaced activation, curl and worker restart with test doubles. A matching release selected the restart path. A mismatched release selected the previous version and exited with a failure. This verifies local deployment configuration. No remote workflow, production migration, Redis worker or host rollback ran. Staging rehearsal, approved secrets and monitoring validation remain operational prerequisites.

## Earlier records retained for reference

The current assessment above supersedes the following historical notes and continuation prompts.

<details>
<summary>Previous checkpoints</summary>

Preliminary checks are recorded in [the checkpoint](PHASE_9_TO_12_FINAL_REPORT.md). No deployment approval.

- [ ] Review authentication, tenant permission boundaries, session and token handling, uploads, throttling, redaction and audit logging across all routes.
- [ ] Measure queries and load, verify indexes, cache and queue drivers, failed jobs, scheduling, storage, images, health and structured logging.
- [ ] Complete verified reviews, comparison, recent products, saved items, preferences, SEO, error pages, maintenance and accessibility checks.
- [ ] Implement CI, backup scheduling, integrity checks and an isolated restore drill. Prepare tested SSH, Nginx, PHP-FPM, worker and scheduler instructions. Keep secrets outside Git.
- [ ] Before deploying, validate a backup restore and forward migrations on separate temporary MySQL databases. Build a versioned release, verify environment requirements, switch traffic only after staging checks and retain the previous compatible release for rollback. Never reverse historical transactions to roll back code.
- [ ] Run complete browser, API, performance and security regressions after implementation.


## 2026-12-15 local checkpoint

Local checks passed for SQLite, Vite, JavaScript syntax, Pint, Composer validation, all 18 platform checks, dependency audits and Git whitespace. A limited tracked-diff pattern scan found no matching private key headers, Razorpay key IDs or AWS access IDs at scan time. MySQL, restore, browser, performance and broader security verification remain open.


## 2026-12-15 desktop verification

MySQL 8.4.13 isolated database marketplace_qa_1797277162970 retained. Applied prior migrations, seeded synthetic catalogue and checkout, placed a synthetic two-unit COD order, then migrated forward. SHA-256 467abfd1346c2d0db82cfd17cde1e19d5418b7b3e2266fbf6ddd77d598c916db matched before and after the adjustment migration over orders, items, stock, payment and coupon records. Invalid event FK returned 1452. Later COD, document and notice migrations ran forward. No migration targeted the existing marketplace.

Python Playwright 1.63 Chromium ran real local API checkout and browser cancellation, seller approval, return, seller inspection, three PDF downloads and reorder. Order and cancellation pages fit 1440, 768 and 390 CSS pixels. Reorder returned 201. PHP bootstrap had a leading LF, removed after browser validation caught an extra byte in downloaded PDFs. Provider verification remains mocked. No backup restore or load test is claimed.


## 2026-12-15 desktop pause

The interrupted terminal command finished with exit 0. PHPUnit on SQLite memory passed **112 tests, 954 assertions, zero failures**. Seller JS syntax and Vite build passed. Dirty Pint applied fixes. Git diff whitespace check passed with line-ending warnings. No regression run was started for this pause. Reviews, lists, SEO, errors, audit controls and .github/workflows/deploy.yml now exist. Playwright on isolated data also saved preferences (200), restored a cart item (201), cleared recent views (200) and checked lists at 1440/768/390. The backup restore in marketplace_qa_1797277162970_restore matched nine tables including 100 products, 203 movements and three invoice versions. This is an earlier snapshot, not the final schema. Composer validation, platform checks, both audits and repository Pint ran earlier. Repeat final checks including scoped secret scan, security and performance after implementation. No deployment performed. The workflow needs provisioned SSH secrets, trusted host keys, environment approvals and /usr/local/bin/marketplace-release.

## 2026-12-15 resumed development

New isolated MySQL 8.4.13 server on loopback 3309 with temporary data directory marketplace-qa-1215-8924. The previous instance was offline. All 40 prior migrations and the forward shipment/history migration passed. Seeded eleven-table digest before and after 2AACBCF36B588F1233F974A5EFD09589E713A63884CB7917F1B30E10CEBF2472. Order, ledger and invoice tables empty in this fresh fixture. Earlier historical checks remain separate.

## 2026-12-15 integration checks

Chromium verified two compatible product comparisons, removal, filtered noindex, pagination and structured data. Isolated backup marketplace-20261215-173205-947925.sql restored into marketplace_qa_1215_restore with matching digest, 102 products, 201 movements, 36 audit records and 14 triggers. Two MySQL clients demonstrated inventory and seller row lock timeouts (1205), rollback and reacquisition. Update of a synthetic audit row rejected. No negative availability or reservation mismatches. This snapshot predates refund_submissions.

## 2026-12-15 populated QA and workflow checks

Migration 2026_12_15_174952_index_marketplace_activity_for_portal added composite indexes for seller date filtering, notification recovery and audit history. The populated eleven-table data digest stayed EE5238611E119ADB7D3C17B4B03AD030F74E199E81CB12294BD5C20FD61E2642. The earlier refund_submissions migration retained DDA78B5330279E3AD4026DC4D5C45E423421D533900BF5503EE6DFF138A018F7. Private response headers, production secure cookie default, encrypted session default and configurable SANCTUM_EXPIRATION in minutes were added. Dashboard query count grew by at most one query between one and six orders.

</details>
