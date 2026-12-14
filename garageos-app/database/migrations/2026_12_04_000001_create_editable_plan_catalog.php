<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const START_FEATURES = [
        'clients', 'cars', 'appointments', 'orders', 'kanban', 'services', 'employees',
        'vehicle_history', 'photos', 'payments', 'debt_control', 'basic_analytics',
        'notifications', 'public_order',
    ];

    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->unsignedBigInteger('price');
            $table->string('currency', 3)->default('KZT');
            $table->unsignedInteger('max_users')->nullable();
            $table->unsignedInteger('max_branches')->nullable();
            $table->json('features');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['active', 'sort_order']);
        });

        $now = now();
        DB::table('plans')->insert([
            [
                'key' => 'start',
                'name' => 'Start',
                'price' => 14990,
                'currency' => 'KZT',
                'max_users' => null,
                'max_branches' => 0,
                'features' => json_encode(self::START_FEATURES, JSON_THROW_ON_ERROR),
                'sort_order' => 1,
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'business',
                'name' => 'Business',
                'price' => 19900,
                'currency' => 'KZT',
                'max_users' => null,
                'max_branches' => null,
                'features' => json_encode([
                    ...self::START_FEATURES,
                    'inventory', 'expenses', 'advanced_analytics', 'financial_reports',
                    'employee_workload', 'branches',
                ], JSON_THROW_ON_ERROR),
                'sort_order' => 2,
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->unsignedBigInteger('price_amount')->nullable()->after('max_users');
            $table->string('price_currency', 3)->nullable()->after('price_amount');
        });

        DB::table('subscriptions')->whereNull('price_amount')->where('plan', 'start')->update([
            'price_amount' => 39900,
            'price_currency' => 'KZT',
        ]);
        DB::table('subscriptions')->whereNull('price_amount')->where('plan', 'business')->update([
            'price_amount' => 69900,
            'price_currency' => 'KZT',
        ]);
        DB::table('subscriptions')->whereIn('plan', ['start', 'business'])->update(['max_users' => 0]);
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn(['price_amount', 'price_currency']);
        });

        Schema::dropIfExists('plans');
    }
};
