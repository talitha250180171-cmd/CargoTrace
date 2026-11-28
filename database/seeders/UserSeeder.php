<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'CargoTraceDemo123!';

    public function run(): void
    {
        // Demo accounts must never be created in production.
        if (app()->isProduction()) {
            return;
        }

        $accounts = [
            [
                'name' => 'CargoTrace Demo Admin',
                'email' => 'admin@cargotrace.test',
                'role' => UserRole::ADMIN,
            ],
            [
                'name' => 'CargoTrace Demo Operator',
                'email' => 'operator@cargotrace.test',
                'role' => UserRole::OPERATOR,
            ],
            [
                'name' => 'CargoTrace Demo Customer',
                'email' => 'customer@cargotrace.test',
                'role' => UserRole::CUSTOMER,
            ],
        ];

        foreach ($accounts as $account) {
            User::firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'role' => $account['role'],
                    'password' => Hash::make(self::DEMO_PASSWORD),
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
