<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('body_assessments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('device_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('nutritionist_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('assessment_date');
            $table->decimal('height_cm', 6, 2)->nullable();
            $table->decimal('body_score', 6, 2)->nullable();
            $table->decimal('target_weight_kg', 6, 2)->nullable();
            $table->decimal('weight_control_kg', 7, 2)->nullable();
            $table->decimal('fat_control_kg', 7, 2)->nullable();
            $table->decimal('muscle_control_kg', 7, 2)->nullable();
            $table->string('report_file_path', 500)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 24)->default('pending_review')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['client_id', 'assessment_date']);
        });

        Schema::create('body_measurements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_id')->constrained('body_assessments')->cascadeOnDelete();
            $table->string('metric_code', 80);
            $table->string('label_snapshot', 150);
            $table->string('measurement_group', 50)->nullable();
            $table->string('body_region', 30)->nullable();
            $table->decimal('frequency_khz', 7, 2)->nullable();
            $table->decimal('value', 12, 4)->nullable();
            $table->string('text_value', 200)->nullable();
            $table->string('unit', 20)->nullable();
            $table->decimal('reference_min', 12, 4)->nullable();
            $table->decimal('reference_max', 12, 4)->nullable();
            $table->string('evaluation', 50)->nullable();
            $table->unsignedSmallInteger('display_order')->nullable();
            $table->timestamps();
            $table->unique(['assessment_id', 'metric_code']);
            $table->index(['assessment_id', 'measurement_group', 'body_region'], 'body_measurements_group_region_idx');
        });

        Schema::create('assessment_approvals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_id')->constrained('body_assessments')->cascadeOnDelete();
            $table->foreignId('approver_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 20);
            $table->text('comment')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['assessment_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_approvals');
        Schema::dropIfExists('body_measurements');
        Schema::dropIfExists('body_assessments');
    }
};
