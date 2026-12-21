<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notice_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('topic', 40);
            $table->string('channel', 16);
            $table->string('body', 500);
            $table->boolean('active');
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
            $table->index(['topic', 'channel', 'id']);
        });
    }
};
