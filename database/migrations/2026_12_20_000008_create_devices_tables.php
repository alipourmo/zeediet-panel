<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 200);
            $table->string('device_type', 50)->index();
            $table->string('model', 200)->nullable();
            $table->string('serial_number', 100)->nullable()->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('device_services', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['device_id', 'service_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_services');
        Schema::dropIfExists('devices');
    }
};
