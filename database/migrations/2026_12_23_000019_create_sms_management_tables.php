<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sms_providers', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->string('identifier', 80)->unique();
            $t->string('driver', 50);
            $t->text('credentials');
            $t->string('sender', 80)->nullable();
            $t->string('base_url', 255)->nullable();
            $t->boolean('enabled')->default(false);
            $t->decimal('credit', 18, 4)->nullable();
            $t->timestamp('credit_checked_at')->nullable();
            $t->timestamps();
        });
        Schema::create('sms_templates', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->string('category', 40);
            $t->text('body');
            $t->boolean('enabled')->default(true);
            $t->timestamps();
        });
        Schema::create('sms_rules', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->string('event', 40)->default('appointment_reminder');
            $t->foreignId('template_id')->constrained('sms_templates')->restrictOnDelete();
            $t->unsignedInteger('minutes_before')->default(1440);
            $t->boolean('enabled')->default(false);
            $t->timestamps();
        });
        Schema::create('sms_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('provider_id')->constrained('sms_providers')->restrictOnDelete();
            $t->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('rule_id')->nullable()->constrained('sms_rules')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('dedupe_key', 100)->nullable()->unique();
            $t->string('category', 40);
            $t->text('recipient');
            $t->text('body');
            $t->string('status', 30)->default('queued');
            $t->timestamp('scheduled_at');
            $t->timestamp('claimed_at')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->timestamp('checked_at')->nullable();
            $t->string('provider_reference', 190)->nullable();
            $t->string('error_code', 80)->nullable();
            $t->unsignedInteger('segments')->default(1);
            $t->decimal('estimated_cost', 18, 4)->nullable();
            $t->timestamps();
            $t->index(['status', 'scheduled_at']);
            $t->index(['provider_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_messages');
        Schema::dropIfExists('sms_rules');
        Schema::dropIfExists('sms_templates');
        Schema::dropIfExists('sms_providers');
    }
};
