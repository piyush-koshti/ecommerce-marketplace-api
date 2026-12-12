<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_intents', function (Blueprint $table) {
            $table->unsignedBigInteger('order_id')->nullable()->change();
            $table->foreignId('checkout_session_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('cart_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->uuid('attempt_id')->nullable()->unique();
            $table->string('environment', 10)->nullable();
            $table->string('method', 30)->nullable();
            $table->unsignedBigInteger('amount_minor')->nullable();
            $table->string('provider_payment_id')->nullable()->unique();
            $table->string('failure_code', 50)->nullable();
            $table->string('failure_description')->nullable();
            foreach (['authorized', 'captured', 'failed', 'reconciled'] as $stage) {
                $table->timestamp($stage.'_at')->nullable();
            }
            $table->index(['provider', 'environment', 'status']);
        });
    }
};
