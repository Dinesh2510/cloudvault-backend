<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('folders', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_folder_id')->nullable()->constrained('folders')->cascadeOnDelete();
            $table->string('name', 255);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['user_id', 'parent_folder_id', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('folders');
    }
};