<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_preferences', function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            foreach (['email', 'sms', 'whatsapp', 'in_app', 'marketing'] as $flag) {
                $table->boolean($flag)->default($flag === 'in_app');
            }
            $table->timestamp('updated_at');
        });
        Schema::create('notice_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('event_key', 100);
            $table->string('channel', 16);
            $table->string('status', 24)->index();
            $table->unsignedInteger('attempts')->default(0);
            $table->string('message', 500);
            $table->boolean('mandatory');
            $table->boolean('marketing');
            $table->timestamps();
            $table->unique(['user_id', 'event_key', 'channel']);
        });
    }
};
