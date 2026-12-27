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
        Schema::table('notice_deliveries', function (Blueprint $table) {
            $table->unsignedBigInteger('reminder_cart_id')->nullable()->index();
            $table->timestamp('reminded_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notice_deliveries', function (Blueprint $table) {
            $table->dropIndex(['reminder_cart_id']);
            $table->dropColumn(['reminder_cart_id', 'reminded_at']);
        });
    }
};
