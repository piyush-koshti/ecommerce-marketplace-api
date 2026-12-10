<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checkout_sessions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->unsignedBigInteger('address_id')->nullable()->change();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->json('billing_address_snapshot')->nullable();
            $table->json('pricing_snapshot')->nullable();
            $table->string('guest_email')->nullable();
        });
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->unsignedBigInteger('actor_id')->nullable()->change();
        });
        Schema::create('checkout_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('scope')->default(0);
            $table->string('type', 16);
            $table->string('code', 64);
            $table->string('coupon_code', 40)->nullable()->unique();
            $table->json('settings');
            $table->timestamps();
            $table->unique(['type', 'code', 'scope']);
        });
        Schema::create('coupon_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checkout_rule_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->char('customer_key', 64);
            $table->timestamp('created_at');
            $table->index(['checkout_rule_id', 'customer_key']);
        });
    }

    public function down(): void
    {
        if (DB::table('checkout_sessions')->whereNull('user_id')->orWhereNull('address_id')->exists()
            || DB::table('orders')->whereNull('user_id')->orWhereNotNull('pricing_snapshot')->exists()
            || DB::table('checkout_rules')->exists()
            || DB::table('stock_movements')->whereNull('actor_id')->exists()) {
            throw new RuntimeException('Checkout data must be retained.');
        }

        Schema::dropIfExists('coupon_redemptions');
        Schema::dropIfExists('checkout_rules');
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->unsignedBigInteger('actor_id')->nullable(false)->change();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->dropColumn(['billing_address_snapshot', 'pricing_snapshot', 'guest_email']);
        });
        Schema::table('checkout_sessions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->unsignedBigInteger('address_id')->nullable(false)->change();
        });
    }
};
