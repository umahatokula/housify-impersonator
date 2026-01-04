<?php

namespace Database\Seeders;

use App\Models\SsoToken;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class HousifyDemoSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'demo@housify.test'],
            [
                'name' => 'Housify Demo User',
                'password' => bcrypt('password'),
                'phone' => '08000000000',
                'role' => 'admin',
            ]
        );

        $code = 'DEMO-CODE';
        $token = 'housify_demo_token';

        SsoToken::updateOrCreate(
            ['code' => $code],
            [
                'token' => $token,
                'user_id' => $user->id,
                'expires_at' => Carbon::now()->addDay(),
            ]
        );

        // Bulk seed additional clients
        User::factory(50)->create();
    }
}
