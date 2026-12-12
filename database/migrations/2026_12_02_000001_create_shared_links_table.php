<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $usersIdType = Schema::getColumnType('users', 'id');
        $filesIdType = Schema::getColumnType('files', 'id');

        Schema::create('shared_links', function (Blueprint $table) use ($usersIdType, $filesIdType) {
            $table->uuid('id')->primary();

            if (in_array($usersIdType, ['bigint', 'int', 'integer', 'unsignedBigInteger'])) {
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            } else {
                $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            }

            if (in_array($filesIdType, ['bigint', 'int', 'integer', 'unsignedBigInteger'])) {
                $table->foreignId('file_id')->constrained('files')->cascadeOnDelete();
            } else {
                $table->foreignUuid('file_id')->constrained('files')->cascadeOnDelete();
            }

            $table->string('token', 64)->unique();
            $table->string('password_hash')->nullable();
            $table->boolean('allow_download')->default(true);
            $table->timestamp('expires_at')->nullable()->index();
            $table->unsignedInteger('download_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['file_id', 'is_active']);
            $table->index(['user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shared_links');
    }
};
