<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->string('_id', 36)->primary();
            $table->char('name', 255);
            $table->char('status', 50)->default('active');
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('status', 'tenants_status_index');
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->string('_id', 36)->primary();
            $table->string('tenant_id', 36)->nullable();
            $table->char('name', 255);
            $table->char('registration_number', 100)->nullable();
            $table->char('ntn', 50)->nullable();
            $table->char('strn', 50)->nullable();
            $table->text('address')->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('tenant_id')->references('_id')->on('tenants')->onDelete('set null');
            $table->index('tenant_id', 'companies_tenant_id_index');
        });

        Schema::create('locations', function (Blueprint $table) {
            $table->string('_id', 36)->primary();
            $table->string('company_id', 36);
            $table->char('code', 50);
            $table->char('name', 255);
            $table->char('type', 50)->default('warehouse');
            $table->string('parent_id', 36)->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
            $table->foreign('parent_id')->references('_id')->on('locations')->onDelete('set null');
            $table->unique(['company_id', 'code'], 'locations_company_code_unique');
            $table->index('type', 'locations_type_index');
            $table->index('is_active', 'locations_is_active_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
        Schema::dropIfExists('companies');
        Schema::dropIfExists('tenants');
    }
};
