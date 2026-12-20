<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('follow_up_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('task_type', 100);
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->dateTime('due_at');
            $table->string('status', 20)->default('open')->index();
            $table->string('priority', 20)->default('normal')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'due_at']);
            $table->index(['assigned_to', 'status', 'due_at']);
        });

        Schema::create('follow_up_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_id')->constrained('follow_up_tasks')->cascadeOnDelete();
            $table->string('action', 30);
            $table->string('channel', 24)->nullable();
            $table->string('outcome', 50)->nullable();
            $table->text('summary')->nullable();
            $table->dateTime('follow_up_at')->nullable();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['task_id', 'created_at']);
        });

        Schema::create('follow_up_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_id')->constrained('follow_up_tasks')->cascadeOnDelete();
            $table->dateTime('remind_at');
            $table->timestamp('sent_at')->nullable();
            $table->string('status', 20)->default('scheduled')->index();
            $table->timestamps();
            $table->index(['status', 'remind_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_up_reminders');
        Schema::dropIfExists('follow_up_histories');
        Schema::dropIfExists('follow_up_tasks');
    }
};
