<?php

namespace Database\Seeders;

use App\Models\ItemCategory;
use Illuminate\Database\Seeder;

class ItemCategorySeeder extends Seeder
{
    public function run(): void
    {
        $finishedGood = ItemCategory::updateOrCreate(
            ['id' => 1],
            ['name' => 'Finished Good', 'parent_id' => null, 'is_final' => false]
        );

        $ball = ItemCategory::updateOrCreate(
            ['id' => 2],
            ['name' => 'Ball', 'parent_id' => $finishedGood->id, 'is_final' => false]
        );

        ItemCategory::updateOrCreate(
            ['id' => 3],
            ['name' => 'Ball.1', 'parent_id' => $ball->id, 'is_final' => true]
        );
    }
}
