<?php

namespace Database\Seeders;

use App\Models\ItemType;
use Illuminate\Database\Seeder;

class ItemTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['id' => 1, 'name' => 'Finished Goods', 'code' => 'FG'],
            ['id' => 2, 'name' => 'Raw Material', 'code' => 'RM'],
            ['id' => 3, 'name' => 'Consumables', 'code' => 'CN'],
            ['id' => 4, 'name' => 'Machine', 'code' => 'MC'],
            ['id' => 5, 'name' => 'Gauge & Instrument', 'code' => 'GI'],
            ['id' => 6, 'name' => 'Packing Material', 'code' => 'PM'],
        ];

        foreach ($types as $type) {
            ItemType::updateOrCreate(['id' => $type['id']], $type);
        }
    }
}
