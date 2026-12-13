<?php

namespace Database\Seeders;

/**
 * Seeds only the seasons from data/seasons/2026/*.json (seasons added in 2026), nothing else:
 * php artisan db:seed --class=NewSeasons2026Seeder
 */
class NewSeasons2026Seeder extends SeasonSeeder
{
    public function run(): void
    {
        $seasonsData = [];

        foreach (glob(database_path('data/seasons/2026') . '/*.json') as $file) {
            foreach (json_decode(file_get_contents($file), true) ?: [] as $season) {
                $seasonsData[] = $season;
            }
        }

        $this->seedSeasons($seasonsData);
    }
}
