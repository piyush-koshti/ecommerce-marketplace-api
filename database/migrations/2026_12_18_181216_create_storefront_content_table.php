<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storefront_content', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 16);
            $table->string('slug', 100)->unique();
            $table->string('title', 160);
            $table->text('body');
            $table->string('destination')->nullable();
            $table->string('desktop')->nullable();
            $table->string('mobile')->nullable();
            $table->string('meta_title', 160)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->unsignedInteger('position');
            $table->boolean('active');
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->index(['kind', 'active', 'position']);
        });
    }
};
