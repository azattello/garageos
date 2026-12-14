<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saas_payments', function (Blueprint $table): void {
            $table->timestamp('applied_at')->nullable()->after('paid_at');
        });
    }

    public function down(): void
    {
        Schema::table('saas_payments', function (Blueprint $table): void {
            $table->dropColumn('applied_at');
        });
    }
};
