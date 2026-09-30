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
        Schema::table('roles', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('guard_name')->constrained('companies')->nullOnDelete();
            $table->index('company_id');
        });

        // Replace original unique(name, guard_name) with composite unique(company_id, name, guard_name)
        // so same role name can exist per company. Global roles use company_id = null.
        Schema::table('roles', function (Blueprint $table) {
            try {
                $table->dropUnique('roles_name_guard_name_unique');
            } catch (Throwable $e) {
                // Index may not exist if teams enabled or testing; ignore
            }
            $table->unique(['company_id', 'name', 'guard_name'], 'roles_company_name_guard_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            try {
                $table->dropUnique('roles_company_name_guard_unique');
            } catch (Throwable $e) {
            }
            $table->unique(['name', 'guard_name'], 'roles_name_guard_name_unique');
        });
        Schema::table('roles', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropColumn('company_id');
        });
    }
};
