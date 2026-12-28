<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Upgrade users for multi-agent team inbox
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role', 20)->default('admin')->after('password'); // admin | agent
            }
            if (! Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('role');
            }
            if (! Schema::hasColumn('users', 'avatar_color')) {
                $table->string('avatar_color', 20)->default('#06357A')->after('is_active');
            }
            if (! Schema::hasColumn('users', 'last_seen_at')) {
                $table->timestamp('last_seen_at')->nullable()->after('avatar_color');
            }
        });

        // 2. Upgrade contacts for CRM assignment, status, 24h window & attributes
        Schema::table('contacts', function (Blueprint $table) {
            if (! Schema::hasColumn('contacts', 'assigned_to')) {
                $table->foreignId('assigned_to')->nullable()->after('opted_in')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('contacts', 'conversation_status')) {
                $table->string('conversation_status', 20)->default('open')->after('assigned_to'); // open | pending | resolved
            }
            if (! Schema::hasColumn('contacts', 'source')) {
                $table->string('source', 30)->default('manual')->after('conversation_status'); // manual | whatsapp | csv_import | api
            }
            if (! Schema::hasColumn('contacts', 'custom_attributes')) {
                $table->json('custom_attributes')->nullable()->after('source');
            }
            if (! Schema::hasColumn('contacts', 'last_inbound_at')) {
                $table->timestamp('last_inbound_at')->nullable()->after('last_message_at');
            }
            if (! Schema::hasColumn('contacts', 'last_message_preview')) {
                $table->string('last_message_preview', 255)->nullable()->after('last_inbound_at');
            }
        });

        // 3. Upgrade whatsapp_messages for internal notes, sender, media metadata & campaign link
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            if (! Schema::hasColumn('whatsapp_messages', 'sent_by')) {
                $table->foreignId('sent_by')->nullable()->after('contact_id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('whatsapp_messages', 'campaign_id')) {
                $table->foreignId('campaign_id')->nullable()->after('sent_by')->constrained('whatsapp_campaigns')->nullOnDelete();
            }
            if (! Schema::hasColumn('whatsapp_messages', 'is_internal_note')) {
                $table->boolean('is_internal_note')->default(false)->after('direction');
            }
            if (! Schema::hasColumn('whatsapp_messages', 'media_filename')) {
                $table->string('media_filename', 255)->nullable()->after('media_url');
            }
            if (! Schema::hasColumn('whatsapp_messages', 'media_mime')) {
                $table->string('media_mime', 100)->nullable()->after('media_filename');
            }
            if (! Schema::hasColumn('whatsapp_messages', 'delivered_at')) {
                $table->timestamp('delivered_at')->nullable()->after('status');
            }
            if (! Schema::hasColumn('whatsapp_messages', 'read_at')) {
                $table->timestamp('read_at')->nullable()->after('delivered_at');
            }
        });

        // 4. Upgrade whatsapp_campaigns for segmentation, variables, scheduling & analytics
        Schema::table('whatsapp_campaigns', function (Blueprint $table) {
            if (! Schema::hasColumn('whatsapp_campaigns', 'target_type')) {
                $table->string('target_type', 20)->default('all')->after('language'); // all | tags
            }
            if (! Schema::hasColumn('whatsapp_campaigns', 'target_tags')) {
                $table->string('target_tags', 500)->nullable()->after('target_type');
            }
            if (! Schema::hasColumn('whatsapp_campaigns', 'parameters_json')) {
                $table->json('parameters_json')->nullable()->after('target_tags');
            }
            if (! Schema::hasColumn('whatsapp_campaigns', 'header_media_url')) {
                $table->string('header_media_url', 500)->nullable()->after('parameters_json');
            }
            if (! Schema::hasColumn('whatsapp_campaigns', 'delivered_count')) {
                $table->unsignedInteger('delivered_count')->default(0)->after('sent_count');
            }
            if (! Schema::hasColumn('whatsapp_campaigns', 'read_count')) {
                $table->unsignedInteger('read_count')->default(0)->after('delivered_count');
            }
            if (! Schema::hasColumn('whatsapp_campaigns', 'replied_count')) {
                $table->unsignedInteger('replied_count')->default(0)->after('read_count');
            }
            if (! Schema::hasColumn('whatsapp_campaigns', 'scheduled_at')) {
                $table->timestamp('scheduled_at')->nullable()->after('status');
            }
            if (! Schema::hasColumn('whatsapp_campaigns', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('scheduled_at');
            }
            if (! Schema::hasColumn('whatsapp_campaigns', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('completed_at')->constrained('users')->nullOnDelete();
            }
        });

        // 5. Campaign recipients (per-contact delivery/read/reply tracking)
        if (! Schema::hasTable('campaign_recipients')) {
            Schema::create('campaign_recipients', function (Blueprint $table) {
                $table->id();
                $table->foreignId('campaign_id')->constrained('whatsapp_campaigns')->cascadeOnDelete();
                $table->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
                $table->string('phone', 30);
                $table->string('name', 150)->nullable();
                $table->string('wa_message_id', 150)->nullable()->index();
                $table->string('status', 20)->default('queued')->index(); // queued|sent|delivered|read|replied|failed
                $table->text('error_message')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamp('replied_at')->nullable();
                $table->timestamps();
            });
        }

        // 6. Quick replies / canned responses
        if (! Schema::hasTable('quick_replies')) {
            Schema::create('quick_replies', function (Blueprint $table) {
                $table->id();
                $table->string('shortcut', 60)->unique();
                $table->string('title', 150);
                $table->text('body');
                $table->string('category', 60)->default('General');
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 7. Reusable color-coded tags
        if (! Schema::hasTable('contact_tags')) {
            Schema::create('contact_tags', function (Blueprint $table) {
                $table->id();
                $table->string('name', 60)->unique();
                $table->string('color', 20)->default('#06357A');
                $table->string('description', 200)->nullable();
                $table->timestamps();
            });
        }

        // 8. Contact activity notes timeline
        if (! Schema::hasTable('contact_notes')) {
            Schema::create('contact_notes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('contact_id')->constrained('contacts')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('note');
                $table->timestamps();
            });
        }

        // 9. Upgrade chatbot_rules for interactive buttons, templates, hit counters & fallback
        Schema::table('chatbot_rules', function (Blueprint $table) {
            if (! Schema::hasColumn('chatbot_rules', 'reply_type')) {
                $table->string('reply_type', 20)->default('text')->after('match_type'); // text|buttons|template|media
            }
            if (! Schema::hasColumn('chatbot_rules', 'buttons_json')) {
                $table->json('buttons_json')->nullable()->after('reply_text');
            }
            if (! Schema::hasColumn('chatbot_rules', 'media_url')) {
                $table->string('media_url', 500)->nullable()->after('buttons_json');
            }
            if (! Schema::hasColumn('chatbot_rules', 'template_name')) {
                $table->string('template_name', 150)->nullable()->after('media_url');
            }
            if (! Schema::hasColumn('chatbot_rules', 'hit_count')) {
                $table->unsignedInteger('hit_count')->default(0)->after('is_active');
            }
            if (! Schema::hasColumn('chatbot_rules', 'is_fallback')) {
                $table->boolean('is_fallback')->default(false)->after('hit_count');
            }
        });

        // 10. Multi-step automation flows
        if (! Schema::hasTable('automation_flows')) {
            Schema::create('automation_flows', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('trigger_keyword', 120);
                $table->string('description', 255)->nullable();
                $table->json('steps_json');
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('runs_count')->default(0);
                $table->timestamps();
            });
        }

        // 11. Webhook audit logs
        if (! Schema::hasTable('webhook_logs')) {
            Schema::create('webhook_logs', function (Blueprint $table) {
                $table->id();
                $table->string('event_type', 50)->default('unknown')->index(); // inbound|status|verify|error
                $table->string('phone', 30)->nullable()->index();
                $table->json('payload')->nullable();
                $table->boolean('processed_ok')->default(true);
                $table->text('error_message')->nullable();
                $table->timestamps();
            });
        }

        // 12. External REST API keys
        if (! Schema::hasTable('api_keys')) {
            Schema::create('api_keys', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('token_prefix', 16);
                $table->string('token_hash', 64)->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_used_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('api_keys');
        Schema::dropIfExists('webhook_logs');
        Schema::dropIfExists('automation_flows');
        Schema::dropIfExists('contact_notes');
        Schema::dropIfExists('contact_tags');
        Schema::dropIfExists('quick_replies');
        Schema::dropIfExists('campaign_recipients');
    }
};
