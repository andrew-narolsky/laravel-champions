<?php

namespace Database\Seeders;

use App\Models\Club;
use App\Models\Season;
use Illuminate\Database\Seeder;

class SeasonSeeder extends Seeder
{
    public function run(): void
    {
        $disallowedCountries = config('countries', []);

        $path = database_path('data/seasons');
        $files = glob($path . '/*.json');

        $seasonsData = [];

        foreach ($files as $file) {

            $countrySlug = basename($file, '.json');

            if (in_array($countrySlug, $disallowedCountries)) {
                continue;
            }

            foreach (json_decode(file_get_contents($file), true) ?: [] as $season) {
                $seasonsData[] = $season;
            }
        }

        // New seasons added later live in year folders (data/seasons/2026/*.json), same structure as the country files
        foreach (glob($path . '/[0-9][0-9][0-9][0-9]/*.json') as $file) {
            foreach (json_decode(file_get_contents($file), true) ?: [] as $season) {
                $seasonsData[] = $season;
            }
        }

        $this->seedSeasons($seasonsData);
    }

    /**
     * Creates/updates the given seasons (name + competition_id) with their results.
     */
    protected function seedSeasons(array $seasonsData): void
    {
        $allClubNames = [];

        foreach ($seasonsData as $season) {
            foreach ($season['result']['places'] ?? [] as $clubNames) {
                foreach ($clubNames as $clubName) {
                    $allClubNames[] = $clubName;
                }
            }
        }

        $clubs = Club::whereIn('name', array_unique($allClubNames))
            ->get()
            ->keyBy('name');

        foreach ($seasonsData as $data) {
            $season = Season::updateOrCreate(
                [
                    'name' => $data['name'],
                    'competition_id' => $data['competition_id'],
                ],
                []
            );

            if (empty($data['result'])) {
                continue;
            }

            $result = $season->result()->updateOrCreate(
                [],
                [
                    'score' => $data['result']['score'] ?? null,
                ]
            );

            $result->clubs()->detach();

            foreach ($data['result']['places'] ?? [] as $place => $clubNames) {
                foreach ($clubNames as $order => $clubName) {

                    $club = $clubs->get($clubName);

                    if ($club) {
                        $result->clubs()->attach($club->id, [
                            'place' => $place,
                            'order' => $order,
                        ]);
                    }
                }
            }
        }
    }
}
