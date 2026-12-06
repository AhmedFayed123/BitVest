<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class WalletSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        $email = env('BITVEST_DEMO_EMAIL', 'demo@bitvest.local');
        $user = User::where('email', $email)->first();

        if ($user) {
            Wallet::firstOrCreate(
                ['user_id' => $user->id, 'currency' => 'USDT'],
                ['balance' => 1000000]
            );

            $this->command->info("Wallet with 1,000,000 USDT created for {$user->name}.");
        } else {
            $this->command->warn("Demo user '{$email}' was not found. Run UserSeeder first.");
        }
    }
}
