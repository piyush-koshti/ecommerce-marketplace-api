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
        Schema::create('customer_fields', function (Blueprint $table) {
            $table->id();
            $table->string('context', 20);
            $table->string('label', 100);
            $table->string('kind', 20);
            $table->json('choices');
            $table->boolean('required');
            $table->boolean('active');
            $table->unsignedSmallInteger('position');
            $table->unsignedInteger('revision')->default(1);
            $table->unique(['context', 'label']);
            $table->index(['context', 'active', 'position']);
            $table->timestamps();
        });
        Schema::create('customer_field_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->constrained('customer_fields')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('address_key')->default(0);
            $table->text('answer')->nullable();
            $table->unique(['user_id', 'address_key', 'field_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_field_answers');
        Schema::dropIfExists('customer_fields');
    }
};
