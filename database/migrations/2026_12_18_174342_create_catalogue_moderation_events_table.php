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
        Schema::create('catalogue_moderation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('seller_offer_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('product_review_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('previous', 30);
            $table->string('status', 30);
            $table->text('reason')->nullable();
            $table->timestamp('created_at');
            $table->index(['product_review_id', 'id']);
            $table->index(['seller_offer_id', 'id']);
        });
    }
};
