<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 200);
            $table->text('description')->nullable();
            $table->unsignedInteger('total_sessions');
            $table->decimal('price', 15, 2);
            $table->unsignedSmallInteger('validity_days')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('package_services', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['package_id', 'service_id']);
        });

        Schema::create('client_packages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('package_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('purchased_sessions');
            $table->decimal('paid_amount', 15, 2);
            $table->date('purchase_date');
            $table->date('start_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['client_id', 'status']);
        });

        Schema::create('package_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_package_id')->constrained()->restrictOnDelete();
            $table->string('transaction_type', 20);
            $table->integer('sessions');
            $table->string('reference_type', 50)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['client_package_id', 'created_at']);
            $table->index(['reference_type', 'reference_id']);
        });

        Schema::create('device_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('device_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->foreignId('client_package_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedInteger('session_number')->nullable();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->date('session_date');
            $table->string('status', 20)->default('scheduled')->index();
            $table->text('status_note')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['client_package_id', 'session_number']);
            $table->index(['client_id', 'session_date']);
            $table->index(['device_id', 'session_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_sessions');
        Schema::dropIfExists('package_transactions');
        Schema::dropIfExists('client_packages');
        Schema::dropIfExists('package_services');
        Schema::dropIfExists('packages');
    }
};
