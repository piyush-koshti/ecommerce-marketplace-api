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
        Schema::create('seller_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('seller_group_memberships', function (Blueprint $table) {
            $table->foreignId('seller_account_id')->primary()->constrained()->restrictOnDelete();
            $table->foreignId('seller_group_id')->nullable()->constrained()->restrictOnDelete();
            $table->index('seller_group_id');
            $table->unsignedInteger('revision');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seller_group_memberships');
        Schema::dropIfExists('seller_groups');
    }
};
