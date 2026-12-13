<?php

namespace Database\Seeders;

/**
 * Seeds only the clubs from data/clubs/2026/*.json (clubs added in 2026), nothing else:
 * php artisan db:seed --class=NewClubs2026Seeder
 */
class NewClubs2026Seeder extends ClubSeeder
{
    public function run(): void
    {
        $countries = $this->countries();

        foreach (glob(database_path('data/clubs/2026') . '/*.json') as $file) {
            $this->seedFile($file, $countries);
        }
    }
}
