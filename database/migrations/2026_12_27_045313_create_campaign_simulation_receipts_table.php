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
        Schema::create('campaign_simulation_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->unique()->constrained('notice_deliveries')->restrictOnDelete();
            $table->foreignId('template_id')->constrained('notice_templates')->restrictOnDelete();
            $table->string('delivery_key', 100)->unique();
            $table->timestamp('captured_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaign_simulation_receipts');
    }
};
