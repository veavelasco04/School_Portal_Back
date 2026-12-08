<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            AcademicSeeder::class,
            UserSeeder::class,
            SectionSeeder::class,
            LibrarySeeder::class,
        ]);
    }
}