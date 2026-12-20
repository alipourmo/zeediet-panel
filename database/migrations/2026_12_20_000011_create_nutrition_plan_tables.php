<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nutrition_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('nutritionist_id')->constrained('users')->restrictOnDelete();
            $table->string('title', 200);
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['client_id', 'status']);
            $table->index(['nutritionist_id', 'status']);
        });

        Schema::create('nutrition_plan_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plan_id')->constrained('nutrition_plans')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->longText('content');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['plan_id', 'version_number']);
            $table->index(['plan_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nutrition_plan_versions');
        Schema::dropIfExists('nutrition_plans');
    }
};
