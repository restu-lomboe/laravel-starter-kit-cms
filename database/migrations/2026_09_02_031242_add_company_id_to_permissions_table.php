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
        Schema::table('permissions', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('guard_name')->constrained('companies')->nullOnDelete();
            $table->index('company_id');
        });

        Schema::table('permissions', function (Blueprint $table) {
            try {
                $table->dropUnique('permissions_name_guard_name_unique');
            } catch (Throwable $e) {
            }
            $table->unique(['company_id', 'name', 'guard_name'], 'permissions_company_name_guard_unique');
        });

        // Duplicate existing global permissions (company_id null) for each existing company
        $companies = DB::table('companies')->pluck('id');
        $globalPermissions = DB::table('permissions')->whereNull('company_id')->get();

        foreach ($companies as $companyId) {
            foreach ($globalPermissions as $perm) {
                $exists = DB::table('permissions')
                    ->where('company_id', $companyId)
                    ->where('name', $perm->name)
                    ->where('guard_name', $perm->guard_name)
                    ->exists();

                if (! $exists) {
                    DB::table('permissions')->insert([
                        'name' => $perm->name,
                        'guard_name' => $perm->guard_name,
                        'description' => $perm->description,
                        'page' => $perm->page,
                        'feature' => $perm->feature,
                        'level' => $perm->level,
                        'company_id' => $companyId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove duplicated per-company permissions, keep only global
        DB::table('permissions')->whereNotNull('company_id')->delete();

        Schema::table('permissions', function (Blueprint $table) {
            try {
                $table->dropUnique('permissions_company_name_guard_unique');
            } catch (Throwable $e) {
            }
            $table->unique(['name', 'guard_name'], 'permissions_name_guard_name_unique');
        });

        Schema::table('permissions', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropColumn('company_id');
        });
    }
};
