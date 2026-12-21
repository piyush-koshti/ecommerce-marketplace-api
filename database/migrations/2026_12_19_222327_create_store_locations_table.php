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
        Schema::create('store_locations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->foreignId('seller_account_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('address', 500);
            $table->string('contact', 180);
            $table->string('hours', 240);
            $table->boolean('active');
            $table->unsignedInteger('revision')->default(1);
            $table->index(['active', 'name']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_locations');
    }
};
