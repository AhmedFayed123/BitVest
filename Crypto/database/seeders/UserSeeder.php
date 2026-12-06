<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = env('BITVEST_DEMO_EMAIL', 'demo@bitvest.local');
        $password = env('BITVEST_DEMO_PASSWORD', 'BitVestLocal2026!');

        User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'BitVest Demo',
                'password' => Hash::make($password),
                'email_verified_at' => Carbon::now(),
            ],
        );
    }
}
