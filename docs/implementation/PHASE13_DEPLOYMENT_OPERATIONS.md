# Phase 13 — Deployment and Operations

## Queue worker
Configure `QUEUE_CONNECTION=database` (or a separately approved queue backend), run migrations, then supervise:
```bash
php artisan queue:work database --queue=default --tries=4 --timeout=60 --no-interaction
```
Do not run a worker only in an interactive terminal in production; use a process supervisor and restart workers during releases:
```bash
php artisan queue:restart
```

## Scheduler
Run `php artisan schedule:run --no-interaction` every minute from the current release. Verify the scheduler heartbeat in shared cache, five-minute notice recovery and due simulations. Check the effective backup schedule with `php artisan schedule:list --no-interaction`. Keep the queue retry interval longer than worker timeout. Check the configured connection and queue name before starting a supervised worker. For Redis use the Redis worker procedure in PHASE_10_PRODUCTION_READINESS_REPORT.md.

## Operations status
```bash
php artisan marketplace:ops-status --preflight --no-interaction
php artisan queue:failed
```

Preflight evaluates local configuration against the production runbook. Review each CHECK. Confirm the actual host, worker completion, failed jobs, stale scheduler and alert routing independently. Restrict logs and exclude message content, credentials and job payloads. Treat uncertain delivery as a reconciliation task.

## MySQL database backup
Configure `MARKETPLACE_MYSQLDUMP_PATH` if `mysqldump` is not on PATH:
```bash
php artisan marketplace:db-backup
```
The command writes a logical SQL backup to private application storage. It does not back up uploaded media/assets or replicate backups off-site. Restrict access to the backup directory and implement an approved retention/off-site policy.

## Restore drill (DISPOSABLE DATABASE ONLY)
1. Create a new empty disposable MySQL database.
2. Confirm checksum and size for the SQL dump and encrypted application archive. The SQL dump requires separate encryption and access controls. Verify protected off-site copies, key custody and approved retention. Restore uploads to isolated storage. Keep outbound services, schedulers and workers disabled during recovery.
3. Restore using the matching MySQL client and credentials supplied through a protected client option file.
4. Verify migration records, key table counts and representative seller/product/order/inventory relationships.
5. Reconcile historical snapshots, captured payments, credits, seller ledger, settlement claims and payout reservations by currency before accepting the restore. Record differences, recovery point, elapsed time, errors and approver. Verify both health endpoints and the release identifier.
6. Never test restore against production or the developer's active database.

## Release and rollback
1. Back up database and media before a production migration.
2. Review `php artisan migrate:status`.
3. Deploy code and run `php artisan migrate --force` only after approval and backup verification.
4. Clear/rebuild caches as appropriate.
5. Restart queue workers.
6. Verify health endpoint, logs, queue failures and critical API flows.
7. Roll back application release if checks fail. Database rollback must follow a reviewed, migration-specific recovery plan; do not blindly run `migrate:rollback` in production.
