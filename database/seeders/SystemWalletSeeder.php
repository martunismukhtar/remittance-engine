<?php

namespace Database\Seeders;

use App\Models\SystemWallet;
use Illuminate\Database\Seeder;

class SystemWalletSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Define initial system wallets with liquidity
        $systemWallets = [
            [
                'currency' => 'IDR',
                'balance' => 5000000000, // 5 billion IDR
            ],
            [
                'currency' => 'MYR',
                'balance' => 1000000, // 1 million MYR
            ],
            [
                'currency' => 'SGD',
                'balance' => 500000, // 500k SGD
            ],
            [
                'currency' => 'USD',
                'balance' => 100000, // 100k USD
            ],
            [
                'currency' => 'EUR',
                'balance' => 100000, // 100k EUR
            ],
            [
                'currency' => 'GBP',
                'balance' => 80000, // 80k GBP
            ],
            [
                'currency' => 'JPY',
                'balance' => 15000000, // 15 million JPY
            ],
            [
                'currency' => 'CNY',
                'balance' => 750000, // 750k CNY
            ],
            [
                'currency' => 'THB',
                'balance' => 3500000, // 3.5 million THB
            ],
            [
                'currency' => 'PHP',
                'balance' => 5500000, // 5.5 million PHP
            ],
        ];

        foreach ($systemWallets as $wallet) {
            SystemWallet::firstOrCreate(
                ['currency' => $wallet['currency']],
                ['balance' => $wallet['balance']]
            );
        }

        $this->command->info('System wallets seeded successfully!');
    }
}
