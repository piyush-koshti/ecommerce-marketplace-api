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
        Schema::table('notice_deliveries', function (Blueprint $table): void {
            $table->dateTime('available_at')->nullable();
            $table->index(['status', 'available_at', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notice_deliveries', function (Blueprint $table): void {
            $table->dropIndex(['status', 'available_at', 'id']);
            $table->dropColumn('available_at');
        });
    }
};
