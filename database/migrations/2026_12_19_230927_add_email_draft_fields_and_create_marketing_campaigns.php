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
        Schema::table('notice_templates', function (Blueprint $table): void {
            $table->string('template_name', 100)->nullable();
            $table->string('subject', 160)->nullable();
            $table->text('html_body')->nullable();
        });
        Schema::create('marketing_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
            $table->foreignId('template_id')->constrained('notice_templates')->restrictOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('customer_groups')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marketing_campaigns');
        Schema::table('notice_templates', function (Blueprint $table): void {
            $table->dropColumn(['template_name', 'subject', 'html_body']);
        });
    }
};
