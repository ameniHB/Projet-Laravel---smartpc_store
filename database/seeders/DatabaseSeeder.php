<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Remplit la base : rôles, comptes de démonstration puis catalogue.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            DemoUserSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,
            SmartPcStoreSeeder::class,
        ]);
    }
}
