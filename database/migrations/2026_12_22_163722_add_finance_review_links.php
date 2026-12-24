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
        Schema::table('seller_payouts', function (Blueprint $table): void {
            $table->foreignId('seller_settlement_id')->nullable()->constrained();
        });
        Schema::create('payment_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_intent_id')->constrained();
            $table->foreignId('actor_id')->constrained('users');
            $table->string('finding');
            $table->string('decision');
            $table->string('reason', 500);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_reviews');
        Schema::table('seller_payouts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('seller_settlement_id');
        });
    }
};
