<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $client = User::create([
            'id' => 1,
            'name' => "Super Admin",
            'email' => "superadmin@dms.com",
            'password' => Hash::make('%M((B7ehM'),
            'role' => 'superadmin',
        ]);
    }
}
