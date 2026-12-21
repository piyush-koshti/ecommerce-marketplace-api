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
        Schema::create('gift_vouchers', function (Blueprint $table) {
            $table->id();
            $table->uuid('request_key')->unique();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->char('code_hash', 64)->unique();
            $table->char('suffix', 4);
            $table->text('recipient');
            $table->unsignedBigInteger('value_minor');
            $table->char('currency', 3);
            $table->date('issue_on');
            $table->date('expires_on')->nullable();
            $table->boolean('enabled')->default(false);
            $table->boolean('synthetic')->default(false);
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
        });
        Schema::create('gift_voucher_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained('gift_vouchers')->restrictOnDelete();
            $table->uuid('request_key')->unique();
            $table->unsignedBigInteger('amount_minor');
            $table->unsignedBigInteger('remaining_minor');
            $table->timestamp('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gift_voucher_redemptions');
        Schema::dropIfExists('gift_vouchers');
    }
};
