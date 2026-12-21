<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commission_rules', function (Blueprint $table): void {
            $table->unsignedInteger('priority')->default(0);
            $table->dateTime('effective_from')->nullable();
            $table->dateTime('effective_until')->nullable();
        });
        Schema::create('commission_rule_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('commission_rule_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->boolean('active');
            $table->string('reason', 500);
            $table->timestamp('created_at');
            $table->index(['commission_rule_id', 'id']);
        });
        Schema::create('seller_settlements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_account_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->index();
            $table->string('reason', 500)->nullable();
            $table->bigInteger('net_minor');
            $table->timestamps();
            $table->index(['seller_account_id', 'id']);
        });
        Schema::create('settlement_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_settlement_id')->constrained()->restrictOnDelete();
            $table->foreignId('ledger_id')->constrained('seller_ledger')->restrictOnDelete();
            $table->unsignedBigInteger('claimed_ledger_id')->nullable()->unique();
            $table->unique(['seller_settlement_id', 'ledger_id']);
        });
    }
};
