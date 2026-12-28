<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Attachments - create new
        if (! Schema::hasTable('attachments')) {
            Schema::create('attachments', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('company_id', 36);
                $table->char('attachable_type', 255);
                $table->string('attachable_id', 36);
                $table->char('filename', 255);
                $table->text('path');
                $table->char('mime_type', 100);
                $table->unsignedBigInteger('file_size');
                $table->string('uploaded_by', 36)->nullable();
                $table->char('category', 50)->default('other');
                $table->json('metadata')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                $table->foreign('uploaded_by')->references('_id')->on('users')->onDelete('set null');
                $table->index(['attachable_type', 'attachable_id'], 'attachments_attachable_index');
                $table->index('category', 'attachments_category_index');
            });
        }

        // Settings - alter existing table
        if (Schema::hasTable('settings')) {
            Schema::table('settings', function (Blueprint $table) {
                if (! Schema::hasColumn('settings', 'company_id')) {
                    $table->string('company_id', 36)->nullable()->after('_id');
                }
                if (! Schema::hasColumn('settings', 'type')) {
                    $table->char('type', 20)->default('string')->after('value');
                }
                if (! Schema::hasColumn('settings', 'is_public')) {
                    $table->boolean('is_public')->default(false)->after('type');
                }
                if (! Schema::hasColumn('settings', 'description')) {
                    $table->text('description')->nullable()->after('is_public');
                }
            });

            Schema::table('settings', function (Blueprint $table) {
                if (Schema::hasColumn('settings', 'company_id')) {
                    try {
                        $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                    } catch (Exception $e) {
                    }
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');

        if (Schema::hasTable('settings')) {
            Schema::table('settings', function (Blueprint $table) {
                try {
                    $table->dropForeign(['company_id']);
                } catch (Exception $e) {
                }
                $table->dropColumn(['company_id', 'type', 'is_public', 'description']);
            });
        }
    }
};
