<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->string('_id', 36)->primary();
            $table->text('path');
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedInteger('file_size');
            $table->string('category')->default('general');
            $table->boolean('is_active')->default(true);
            $table->string('alt_text')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('uploaded_by')->nullable();
            $table->json('metadata')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index('category', 'media_category_index');
            $table->index('mime_type', 'media_mime_type_index');
            $table->index('is_active', 'media_is_active_index');
            $table->index('uploaded_by', 'media_uploaded_by_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
