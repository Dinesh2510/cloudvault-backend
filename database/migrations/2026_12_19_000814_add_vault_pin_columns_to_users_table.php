<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'vault_pin_hash')) {
                $table->string('vault_pin_hash')->nullable()->after('password');
            }
            if (!Schema::hasColumn('users', 'vault_failed_attempts')) {
                $table->unsignedTinyInteger('vault_failed_attempts')->default(0)->after('vault_pin_hash');
            }
            if (!Schema::hasColumn('users', 'vault_locked_until')) {
                $table->timestamp('vault_locked_until')->nullable()->after('vault_failed_attempts');
            }
            if (!Schema::hasColumn('users', 'vault_pin_updated_at')) {
                $table->timestamp('vault_pin_updated_at')->nullable()->after('vault_locked_until');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {$table->dropColumn([
                'vault_pin_hash',
                'vault_failed_attempts',
                'vault_locked_until',
                'vault_pin_updated_at',
            ]);
        });
    }
};
