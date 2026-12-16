<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_account_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('rate_bps');
            $table->unsignedSmallInteger('hold_days');
            $table->timestamp('created_at');
            $table->index(['seller_account_id', 'category_id', 'id']);
        });
        Schema::create('seller_ledger', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_account_id')->constrained()->restrictOnDelete();
            $table->foreignId('seller_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_adjustment_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('event_key')->unique();
            $table->bigInteger('amount_minor');
            $table->bigInteger('commission_minor')->nullable();
            $table->unsignedSmallInteger('hold_days')->nullable();
            $table->json('lines');
            $table->timestamp('created_at');
            $table->index(['seller_account_id', 'created_at']);
        });
        Schema::create('seller_payouts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_account_id')->constrained()->restrictOnDelete();
            $table->foreignId('seller_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->uuid('request_key')->unique();
            $table->unsignedBigInteger('amount_minor');
            $table->string('status', 24);
            $table->timestamps();
            $table->index(['seller_account_id', 'status']);
        });
        Schema::create('payout_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_payout_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 24);
            $table->string('reason', 500);
            $table->timestamp('created_at');
        });
    }
};
