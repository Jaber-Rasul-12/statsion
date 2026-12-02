<?php

namespace Jaber\CentersManagement\Updates\Seeders;

use Seeder;
use Jaber\CentersManagement\Models\Center;
use Winter\Location\Models\Country;

class SeedLocationTable extends Seeder
{

    public function run()
    {

        print("\t\t\tCountry Northeastern Syria\n");

        

         Country::insert([
            ['is_enabled' => 1, 'code' => 'NES', 'name' => 'Northeastern Syria']
        ]);
        $NES = Country::whereCode('NES')->first();
        print("\t\t\tCity Syria\n");
        $NES->states()->createMany([
            ['name' => 'Qamishli', 'code' => 'QSH'],
            [ 'name' => 'Alabama' , 'code' => 'AL'],
            ['name' => 'Şehba', 'code' => 'ŞEH'],
            ['name' => 'Aleppo', 'code' => 'ALE'],
            ['name' => 'Deir ez-Zor', 'code' => 'DEZ'],
            ['name' => 'Al-Hasakah', 'code' => 'AHE'],
            ['name' => 'Raqqa', 'code' => 'RQ'],
            ['name' => 'Afrin', 'code' => 'AF'],
            ['name' => 'Ayn al-Arab', 'code' => 'AYAL'],
            ['name' => 'Azaz', 'code' => 'AZ'],
            ['name' => 'Al-Bab', 'code' => 'AB'],
            ['name' => 'Al-Malikiyah', 'code' => 'AM'],
            ['name' => 'Manbij', 'code' => 'MJ'],
            ['name' => 'Kobanî', 'code' => 'KOB'],
            ['name' => 'Tell Brack', 'code' => 'TB'],
            ['name' => 'Amouda', 'code' => 'AMD'],
        ]);
    }
}
