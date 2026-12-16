<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('shipments', 'shipments_seller_order_id_index')) {
            Schema::table('shipments', function (Blueprint $table): void {
                $table->index('seller_order_id');
            });
        }
        if (Schema::hasIndex('shipments', 'shipments_seller_order_id_unique')) {
            Schema::table('shipments', function (Blueprint $table): void {
                $table->dropUnique(['seller_order_id']);
            });
        }
        foreach (['invoice_versions', 'seller_ledger', 'marketplace_audits', 'payout_events', 'adjustment_events', 'commission_rules', 'cod_collections'] as $table) {
            foreach (['update', 'delete'] as $event) {
                $name = "protect_{$table}_{$event}";
                if (DB::getDriverName() === 'mysql') {
                    DB::unprepared("CREATE TRIGGER IF NOT EXISTS $name BEFORE $event ON $table FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Append-only history'");
                } elseif (DB::getDriverName() === 'sqlite') {
                    DB::unprepared("CREATE TRIGGER IF NOT EXISTS $name BEFORE $event ON $table BEGIN SELECT RAISE(ABORT, 'Append-only history'); END");
                }
            }
        }
    }
};
