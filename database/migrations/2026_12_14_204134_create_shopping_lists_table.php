<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopping_lists', function (Blueprint $table): void {
            $table->id();
            $table->string('owner', 50);
            $table->string('kind', 12);
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('target_id');
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamp('created_at');
            $table->unique(['owner', 'kind', 'target_id']);
            $table->index(['owner', 'id']);
        });
    }
};
