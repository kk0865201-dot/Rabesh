<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
            VehicleSeeder::class,
            DemoUserSeeder::class,
            PartSeeder::class,
        ]);
    }
}
