<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('folder_id')->nullable()->constrained('folders')->cascadeOnDelete();
            $table->string('original_name', 255);
            $table->string('storage_key', 255)->unique();
            $table->string('thumbnail_key', 255)->nullable();
            $table->string('mime_type', 127);
            $table->string('extension', 20);
            $table->unsignedBigInteger('size_bytes');
            $table->char('checksum', 64)->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['user_id', 'folder_id', 'deleted_at']);
            $table->index(['user_id', 'mime_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('files');
    }
};