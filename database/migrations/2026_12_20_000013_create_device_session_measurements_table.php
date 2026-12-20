<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_session_measurements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('session_id')->constrained('device_sessions')->cascadeOnDelete();
            $table->string('measurement_type', 50);
            $table->decimal('value', 6, 2)->nullable();
            $table->string('unit', 20)->nullable();
            $table->string('text_value', 200)->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['session_id', 'measurement_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_session_measurements');
    }
};
