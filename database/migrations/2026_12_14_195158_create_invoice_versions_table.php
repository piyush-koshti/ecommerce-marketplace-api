<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_sequences', function (Blueprint $table): void {
            $table->string('series', 10)->primary();
            $table->unsignedBigInteger('last_number');
        });
        Schema::create('invoice_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('seller_order_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('document_key', 80);
            $table->unsignedInteger('version');
            $table->string('number', 16)->unique();
            $table->longText('snapshot');
            $table->timestamp('created_at');
            $table->unique(['document_key', 'version']);
        });
    }
};
