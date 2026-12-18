<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 120)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->nullable();
            $table->string('phone', 30)->unique();
            $table->string('email', 150)->nullable();
            $table->string('tags', 255)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('opted_in')->default(true);
            $table->unsignedInteger('unread_count')->default(0);
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
        });

        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contact_id')->constrained('contacts')->cascadeOnDelete();
            $table->string('wa_message_id', 150)->nullable()->index();
            $table->string('direction', 20)->default('outbound'); // inbound | outbound
            $table->string('type', 30)->default('text'); // text | image | document | video | template | interactive
            $table->text('body')->nullable();
            $table->string('media_url', 500)->nullable();
            $table->string('template_name', 150)->nullable();
            $table->string('status', 30)->default('sent'); // queued | sent | delivered | read | failed
            $table->text('error_message')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->string('meta_template_id', 120)->nullable();
            $table->string('name', 150);
            $table->string('language', 20)->default('en');
            $table->string('category', 50)->default('UTILITY');
            $table->string('status', 40)->default('APPROVED');
            $table->json('components_json')->nullable();
            $table->timestamps();

            $table->unique(['name', 'language']);
        });

        Schema::create('whatsapp_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('template_name', 150);
            $table->string('language', 20)->default('en');
            $table->unsignedInteger('total_recipients')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->string('status', 30)->default('completed');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_campaigns');
        Schema::dropIfExists('whatsapp_templates');
        Schema::dropIfExists('whatsapp_messages');
        Schema::dropIfExists('contacts');
        Schema::dropIfExists('settings');
    }
};
