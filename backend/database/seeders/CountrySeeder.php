<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Users\Models\City;
use App\Domains\Users\Models\Country;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CountrySeeder extends Seeder
{
    public function run(): void
    {
        $countries = [
            ['iso2' => 'MA', 'iso3' => 'MAR', 'name' => 'Maroc', 'native_name' => 'المغرب', 'phone_code' => '+212', 'currency_code' => 'MAD'],
            ['iso2' => 'FR', 'iso3' => 'FRA', 'name' => 'France', 'native_name' => 'France', 'phone_code' => '+33', 'currency_code' => 'EUR'],
            ['iso2' => 'BE', 'iso3' => 'BEL', 'name' => 'Belgique', 'native_name' => 'Belgique', 'phone_code' => '+32', 'currency_code' => 'EUR'],
            ['iso2' => 'ES', 'iso3' => 'ESP', 'name' => 'Espagne', 'native_name' => 'España', 'phone_code' => '+34', 'currency_code' => 'EUR'],
            ['iso2' => 'CH', 'iso3' => 'CHE', 'name' => 'Suisse', 'native_name' => 'Schweiz', 'phone_code' => '+41', 'currency_code' => 'CHF'],
            ['iso2' => 'CA', 'iso3' => 'CAN', 'name' => 'Canada', 'native_name' => 'Canada', 'phone_code' => '+1', 'currency_code' => 'CAD'],
            ['iso2' => 'US', 'iso3' => 'USA', 'name' => 'États-Unis', 'native_name' => 'United States', 'phone_code' => '+1', 'currency_code' => 'USD'],
            ['iso2' => 'AE', 'iso3' => 'ARE', 'name' => 'Émirats arabes unis', 'native_name' => 'الإمارات', 'phone_code' => '+971', 'currency_code' => 'AED'],
        ];

        foreach ($countries as $country) {
            Country::updateOrCreate(['iso2' => $country['iso2']], $country);
        }

        $morocco = Country::where('iso2', 'MA')->firstOrFail();

        $cities = [
            ['name' => 'Casablanca', 'region' => 'Casablanca-Settat', 'postal_code' => '20000'],
            ['name' => 'Rabat', 'region' => 'Rabat-Salé-Kénitra', 'postal_code' => '10000'],
            ['name' => 'Marrakech', 'region' => 'Marrakech-Safi', 'postal_code' => '40000'],
            ['name' => 'Agadir', 'region' => 'Souss-Massa', 'postal_code' => '80000'],
            ['name' => 'Essaouira', 'region' => 'Marrakech-Safi', 'postal_code' => '44000'],
            ['name' => 'Fès', 'region' => 'Fès-Meknès', 'postal_code' => '30000'],
            ['name' => 'Tanger', 'region' => 'Tanger-Tétouan-Al Hoceïma', 'postal_code' => '90000'],
            ['name' => 'Taroudant', 'region' => 'Souss-Massa', 'postal_code' => '83000'],
        ];

        foreach ($cities as $city) {
            City::updateOrCreate(
                ['country_id' => $morocco->getKey(), 'slug' => Str::slug($city['name'])],
                $city + ['country_id' => $morocco->getKey()],
            );
        }
    }
}
