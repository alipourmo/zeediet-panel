<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_categories', function (Blueprint $table): void {
            $table->foreignId('parent_id')->nullable()->after('id')->constrained('service_categories')->nullOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0)->after('appointment_resource');
        });

        Schema::table('services', function (Blueprint $table): void {
            $table->string('code', 40)->nullable()->unique()->after('id');
            $table->string('service_type', 32)->nullable()->index()->after('name');
            $table->string('delivery_mode', 20)->nullable()->after('service_type');
            $table->boolean('requires_operator')->default(false)->after('duration_minutes');
            $table->boolean('requires_specialist')->default(false)->after('requires_operator');
        });

        Schema::create('body_regions', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 100)->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('service_body_regions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('body_region_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['service_id', 'body_region_id']);
        });

        Schema::table('appointments', function (Blueprint $table): void {
            $table->foreignId('assigned_operator_id')->nullable()->after('assigned_staff_id')->constrained('users')->nullOnDelete();
            $table->index(['assigned_operator_id', 'appointment_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropIndex(['assigned_operator_id', 'appointment_date', 'status']);
            $table->dropConstrainedForeignId('assigned_operator_id');
        });

        Schema::dropIfExists('service_body_regions');
        Schema::dropIfExists('body_regions');

        Schema::table('services', function (Blueprint $table): void {
            $table->dropUnique(['code']);
            $table->dropIndex(['service_type']);
            $table->dropColumn(['code', 'service_type', 'delivery_mode', 'requires_operator', 'requires_specialist']);
        });

        Schema::table('service_categories', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn('sort_order');
        });
    }
};
