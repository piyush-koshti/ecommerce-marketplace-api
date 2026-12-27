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
        Schema::create('campaign_provider_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->constrained('campaign_simulation_receipts')->restrictOnDelete();
            $table->uuid('event_key')->unique();
            $table->string('outcome', 32);
            $table->timestamp('created_at');
            $table->unique(['receipt_id', 'outcome']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaign_provider_events');
    }
};
