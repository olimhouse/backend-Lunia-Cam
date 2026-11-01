<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('photos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('frame_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->foreignUuid('effect_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->string('file_name', 255);
            $table->string('raw_path', 500);
            $table->string('final_path', 500);
            $table->string('thumbnail_path', 500);
            $table->unsignedBigInteger('file_size_bytes');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->string('mime_type', 50);
            $table->boolean('is_pinned')->default(false);
            $table->dateTime('expires_at');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['expires_at', 'is_pinned']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('photos');
    }
};

