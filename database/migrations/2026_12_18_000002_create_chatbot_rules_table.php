<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('chatbot_rules')) {
            Schema::create('chatbot_rules', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('keywords', 500);
                $table->string('match_type', 20)->default('contains'); // contains | exact
                $table->text('reply_text');
                $table->unsignedInteger('priority')->default(10);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_rules');
    }
};
