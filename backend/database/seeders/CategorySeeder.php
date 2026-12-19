<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::rows(database_path('seeders/data/categories.csv')) as $row) {
            Category::firstOrCreate(['name' => $row['name_ar']]);
        }
    }

    /** @return list<array<string,string>> */
    public static function rows(string $file): array
    {
        $lines = array_map(
            fn (string $line) => str_getcsv($line, ',', '"', ''),
            file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
        );
        $header = array_shift($lines);

        return array_map(fn (array $line) => array_combine($header, $line), $lines);
    }
}
