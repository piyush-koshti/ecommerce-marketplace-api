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
        Schema::create('storefront_visits', function (Blueprint $table) {
            $table->id();
            $table->char('fingerprint', 64)->unique();
            $table->dateTime('started_at')->index();
            $table->dateTime('seen_at')->index();
        });
        Schema::create('visit_quotes', function (Blueprint $table) {
            $table->foreignId('visit_id')->constrained('storefront_visits')->cascadeOnDelete();
            $table->foreignId('checkout_session_id')->primary()->constrained()->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visit_quotes');
        Schema::dropIfExists('storefront_visits');
    }
};
