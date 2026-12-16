<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_audits', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable()->index();
            $table->string('action', 160)->index();
            $table->string('method', 10);
            $table->json('entities');
            $table->string('transition', 40)->nullable();
            $table->unsignedSmallInteger('response_status');
            $table->timestamp('created_at')->index();
        });
    }
};
