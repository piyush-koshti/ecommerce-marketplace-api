<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['categories', 'brands'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->string('image_path')->nullable();
                $table->string('meta_title', 160)->nullable();
                $table->string('meta_description', 320)->nullable();
            });
        }
        Schema::table('attributes', function (Blueprint $table): void {
            $table->string('group_name', 100)->nullable()->index();
            $table->json('allowed_values')->nullable();
        });
        foreach (['products', 'categories'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->unsignedInteger('featured_position')->nullable()->index();
                $table->dateTime('featured_from')->nullable();
                $table->dateTime('featured_until')->nullable();
            });
        }
    }
};
