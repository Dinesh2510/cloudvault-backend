<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->uuid('uuid')->unique()->after('id');
            // 50 GB in bytes = 50 * 1024 * 1024 * 1024 = 53,687,091,200
            $table->unsignedBigInteger('storage_limit_bytes')->default(53687091200)->after('password');
            $table->unsignedBigInteger('storage_used_bytes')->default(0)->after('storage_limit_bytes');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['uuid', 'storage_limit_bytes', 'storage_used_bytes']);
        });
    }
};