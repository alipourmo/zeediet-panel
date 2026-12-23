<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table): void {
            foreach (['email', 'landline', 'passport', 'education', 'marital_status', 'occupation', 'city'] as $field) {
                $table->string($field, 255)->nullable();
            }
            $table->text('address')->nullable();
        });

        Schema::create('client_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 20);
            $table->string('original_name');
            $table->string('path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->timestamps();
            $table->index(['client_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_documents');
        Schema::table('clients', function (Blueprint $table): void {
            $table->dropColumn(['email', 'landline', 'passport', 'education', 'marital_status', 'occupation', 'city', 'address']);
        });
    }
};
