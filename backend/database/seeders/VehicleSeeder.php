<?php

namespace Database\Seeders;

use App\Models\Vehicle;
use Illuminate\Database\Seeder;

/** Sample reference data for development, not checked against manufacturer catalogues. */
class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $rows = array_map(
            fn (array $row) => [...$row, 'created_at' => $now, 'updated_at' => $now],
            CategorySeeder::rows(database_path('seeders/data/vehicles.csv')),
        );

        Vehicle::upsert($rows, ['make', 'model', 'model_year', 'engine', 'trim', 'fuel_type'], ['updated_at']);
    }
}
