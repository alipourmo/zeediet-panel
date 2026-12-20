<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_packages', function (Blueprint $table): void {
            $table->foreignId('invoice_id')->nullable()->unique()->after('package_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('client_packages', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('invoice_id');
        });
    }
};
