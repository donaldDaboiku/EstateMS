<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\OrganizationOnboardingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PlanSeeder::class);

        $user = User::factory()->create([
            'name' => 'Demo Admin',
            'email' => 'demo@estatems.com',
            'password' => Hash::make('password'),
        ]);

        app(OrganizationOnboardingService::class)->register($user, 'Demo Property Co');
    }
}
