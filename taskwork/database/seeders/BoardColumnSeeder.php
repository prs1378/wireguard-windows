<?php

namespace Database\Seeders;

use App\Models\BoardColumn;
use Illuminate\Database\Seeder;

class BoardColumnSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        BoardColumn::factory()->count(5)->create();
    }
}
