<?php

namespace Database\Seeders;

use App\Models\MaterialGrade;
use Illuminate\Database\Seeder;

class MaterialGradeSeeder extends Seeder
{
    public function run(): void
    {
        $grades = [
            ['id' => 1, 'material_grade' => 'SS304', 'material_type' => 'Stainless Steel', 'standard' => 'ASTM A240', 'specification' => 'Cold rolled, 2B finish'],
            ['id' => 2, 'material_grade' => 'SS316', 'material_type' => 'Stainless Steel', 'standard' => 'ASTM A240', 'specification' => 'Corrosion resistant, marine grade'],
            ['id' => 3, 'material_grade' => 'MS IS2062', 'material_type' => 'Mild Steel', 'standard' => 'IS 2062', 'specification' => 'Hot rolled structural steel'],
            ['id' => 4, 'material_grade' => 'EN8', 'material_type' => 'Carbon Steel', 'standard' => 'BS 970', 'specification' => 'Medium carbon steel, unhardened'],
            ['id' => 5, 'material_grade' => 'EN9', 'material_type' => 'Carbon Steel', 'standard' => 'BS 970', 'specification' => 'Medium carbon steel, hardened and tempered'],
            ['id' => 6, 'material_grade' => 'Al6061', 'material_type' => 'Aluminium Alloy', 'standard' => 'ASTM B221', 'specification' => 'T6 temper, extruded'],
            ['id' => 7, 'material_grade' => 'Brass C360', 'material_type' => 'Brass', 'standard' => 'ASTM B16', 'specification' => 'Free-cutting brass rod'],
        ];

        foreach ($grades as $grade) {
            MaterialGrade::updateOrCreate(['id' => $grade['id']], $grade);
        }
    }
}
