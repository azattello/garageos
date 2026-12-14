<?php

namespace App\Services\Demo;

use App\Models\Organization;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoWorkspaceProvisioner
{
    public function create(): User
    {
        $expiresAt = now()->addHour();

        return DB::transaction(function () use ($expiresAt): User {
            $organization = Organization::create([
                'name' => 'GarageOS Demo',
                'slug' => 'demo-'.Str::lower(Str::random(24)),
                'phone' => '+7 700 000 00 00',
                'email' => 'demo@demo.invalid',
                'timezone' => 'Asia/Almaty',
                'currency' => 'KZT',
                'status' => 'active',
                'demo_expires_at' => $expiresAt,
            ]);

            return app(DemoSeeder::class)->seedOrganization($organization, $expiresAt);
        });
    }
}
