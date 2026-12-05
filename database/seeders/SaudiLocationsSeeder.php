<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaudiLocationsSeeder extends Seeder
{
    public function run(): void
    {
        $dataset = json_decode(file_get_contents(__DIR__.'/data/saudi-cities.json'), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($dataset) {
            DB::table('countries')->updateOrInsert(['code' => 'SA'], [
                'name_en' => 'Saudi Arabia',
                'name_ar' => 'المملكة العربية السعودية',
            ]);
            $countryId = DB::table('countries')->where('code', 'SA')->value('id');

            foreach (array_chunk($dataset['cities'], 100) as $chunk) {
                $rows = array_map(function (array $city) use ($countryId, $dataset) {
                    [$code, $region, $english, $arabic] = $city;
                    [$regionEn, $regionAr] = $dataset['regions'][$region];

                    return ['country_id' => $countryId, 'code' => (string) $code, 'name_en' => $english,
                        'name_ar' => $arabic, 'region_en' => $regionEn, 'region_ar' => $regionAr];
                }, $chunk);

                DB::table('cities')->upsert($rows, ['country_id', 'code'], ['name_en', 'name_ar', 'region_en', 'region_ar']);
            }

            $this->linkExistingVendors($countryId);
        });
    }

    private function linkExistingVendors(int $countryId): void
    {
        $cityIds = [];
        foreach (DB::table('cities')->where('country_id', $countryId)->get(['id', 'name_en', 'name_ar']) as $city) {
            foreach ([$city->name_en, $city->name_ar] as $name) {
                $cityIds[Str::lower(trim($name))][$city->id] = $city->id;
            }
        }

        DB::table('vendors')->where(function ($query) use ($countryId) {
            $query->whereNull('country_id')->orWhere('country_id', $countryId);
        })->whereNull('city_id')->whereNotNull('country')->chunkById(100, function ($vendors) use ($countryId, $cityIds) {
            foreach ($vendors as $vendor) {
                if (! in_array(Str::lower(trim($vendor->country)), ['saudi arabia', 'kingdom of saudi arabia', 'saudi', 'ksa', 'sa', 'السعودية', 'المملكة العربية السعودية'], true)) {
                    continue;
                }

                $matches = $cityIds[Str::lower(trim($vendor->city ?? ''))] ?? [];
                DB::table('vendors')->where('id', $vendor->id)->whereNull('city_id')
                    ->where('country_id', $vendor->country_id)->where('country', $vendor->country)->where('city', $vendor->city)
                    ->update(['country_id' => $countryId, 'city_id' => count($matches) === 1 ? reset($matches) : null]);
            }
        });
    }
}
