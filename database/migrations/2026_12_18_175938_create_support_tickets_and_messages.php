<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('subject', 160);
            $table->string('category', 30);
            $table->string('priority', 16);
            $table->string('status', 16);
            $table->unsignedInteger('version')->default(0);
            $table->timestamps();
            $table->index(['customer_id', 'id']);
            $table->index(['status', 'id']);
        });
        Schema::create('support_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->restrictOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->string('kind', 20);
            $table->text('body');
            $table->timestamp('created_at');
            $table->index(['support_ticket_id', 'id']);
        });
    }
};
