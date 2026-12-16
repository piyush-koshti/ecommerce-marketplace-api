<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('seller_orders', function (Blueprint $table): void {
            $table->index(['seller_account_id', 'created_at', 'status']);
        });
        Schema::table('notice_deliveries', function (Blueprint $table): void {
            $table->index(['status', 'updated_at']);
            $table->index(['user_id', 'channel', 'id']);
        });
        Schema::table('marketplace_audits', function (Blueprint $table): void {
            $table->index(['actor_id', 'action', 'created_at']);
        });
    }
};
