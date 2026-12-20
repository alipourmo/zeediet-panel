<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('file_number', 24)->unique();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('mobile', 20)->unique();
            $table->string('national_code', 10)->nullable()->index();
            $table->date('birth_date')->nullable();
            $table->string('gender', 16)->nullable();
            $table->date('registration_date');
            $table->string('referral_source', 100)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['last_name', 'first_name']);
        });

        Schema::create('client_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('note_type', 24)->default('general')->index();
            $table->text('content');
            $table->timestamps();
            $table->index(['client_id', 'created_at']);
        });

        Schema::create('client_consents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('consent_type', 100);
            $table->boolean('is_granted')->default(false);
            $table->timestamp('granted_at')->nullable();
            $table->timestamps();
            $table->unique(['client_id', 'consent_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_consents');
        Schema::dropIfExists('client_notes');
        Schema::dropIfExists('clients');
    }
};
