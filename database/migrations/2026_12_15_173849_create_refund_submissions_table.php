<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refund_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_adjustment_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->uuid('request_key')->unique();
            $table->unsignedBigInteger('amount_minor');
            $table->string('provider_reference', 100)->nullable()->unique();
            $table->string('status', 24);
            $table->timestamps();
        });
    }
};
