<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class OccasionSeeder extends Seeder
{
    /**
     * Load the occasions from database/data/occasions. Nothing is published by the import.
     */
    public function run(): void
    {
        Artisan::call('occasions:import');
    }
}
