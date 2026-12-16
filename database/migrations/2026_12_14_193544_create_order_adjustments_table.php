<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_intent_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->string('kind', 20);
            $table->string('status', 32);
            $table->string('previous_status', 30);
            $table->unsignedBigInteger('amount_minor');
            $table->unsignedBigInteger('shipping_minor');
            $table->json('lines');
            $table->string('evidence')->nullable();
            $table->string('refund_reference')->nullable()->unique();
            $table->timestamps();
            $table->index(['seller_order_id', 'kind', 'status']);
        });
        Schema::create('adjustment_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_adjustment_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 32);
            $table->string('reason', 500);
            $table->timestamp('created_at');
        });
    }
};
