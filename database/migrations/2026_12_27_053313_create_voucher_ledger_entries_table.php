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
        Schema::create('voucher_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained('gift_vouchers')->restrictOnDelete();
            $table->foreignId('funding_id')->constrained('voucher_funding_references')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('event_key', 100)->unique();
            $table->string('kind', 24);
            $table->bigInteger('delta_minor');
            $table->unsignedBigInteger('amount_minor');
            $table->foreignId('order_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('other_minor')->nullable();
            $table->string('payment_reference', 100)->nullable()->unique();
            $table->foreignId('original_id')->nullable()->unique()->constrained('voucher_ledger_entries')->restrictOnDelete();
            $table->string('reason')->nullable();
            $table->timestamp('created_at');
            $table->index(['voucher_id', 'kind']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('voucher_ledger_entries');
    }
};
