<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('address', 255)->nullable();
            $table->string('phone', 50)->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['organization_id', 'name']);
            $table->index(['organization_id', 'active']);
        });

        foreach (['appointments', 'orders', 'expenses', 'parts', 'inventory_transactions'] as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $blueprint->index(['organization_id', 'branch_id']);
            });
        }

        foreach (DB::table('organizations')->get(['id', 'name', 'phone']) as $organization) {
            $now = now();
            $branchId = DB::table('branches')->insertGetId([
                'organization_id' => $organization->id,
                'name' => 'Основной филиал',
                'phone' => $organization->phone,
                'is_default' => true,
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach (['appointments', 'orders', 'expenses', 'parts', 'inventory_transactions'] as $table) {
                DB::table($table)
                    ->where('organization_id', $organization->id)
                    ->update(['branch_id' => $branchId]);
            }
        }
    }

    public function down(): void
    {
        foreach (['appointments', 'orders', 'expenses', 'parts', 'inventory_transactions'] as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropIndex(['organization_id', 'branch_id']);
                $blueprint->dropConstrainedForeignId('branch_id');
            });
        }

        Schema::dropIfExists('branches');
    }
};
