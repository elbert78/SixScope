<?php

namespace Database\Seeders;

use App\Models\Stock;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Always demo data, regardless of STOCK_DATA_PROVIDER.
        $this->command->call('stocks:sync', ['--provider' => 'demo']);

        $user = User::updateOrCreate(
            ['email' => 'demo@stockscope.test'],
            ['name' => 'Demo Investor', 'password' => 'password'],
        );

        $user->watchlistStocks()->syncWithoutDetaching(
            Stock::whereIn('ticker', ['BBCA', 'TLKM', 'ASII'])->pluck('id'),
        );

        $user->savedScreens()->updateOrCreate(['name' => 'Cheap dividend payers'], [
            'filters' => ['pe_max' => 15, 'dividend_yield_min' => 3],
            'sort_by' => 'dividend_yield',
            'sort_direction' => 'desc',
        ]);
    }
}
