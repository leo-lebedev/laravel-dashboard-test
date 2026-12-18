<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $this->call(RolePermissionSeeder::class);

        // Demo data is only seeded into an empty database so repeated
        // `db:seed` runs (e.g. on container start) stay idempotent.
        if (Product::query()->doesntExist()) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
