<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_preferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->json('settings');
            $table->timestamp('created_at');
        });
        Schema::table('products', function (Blueprint $table): void {
            $table->string('meta_title', 160)->nullable();
            $table->string('meta_description', 320)->nullable();
        });
    }
};
