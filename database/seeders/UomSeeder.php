<?php

namespace Database\Seeders;

use App\Models\Uom;
use Illuminate\Database\Seeder;

class UomSeeder extends Seeder
{
    public function run(): void
    {
        $uoms = [
            ['id' => 1, 'name' => 'Numbers', 'code' => 'NOS'],
            ['id' => 2, 'name' => 'Kilogram', 'code' => 'KG'],
            ['id' => 3, 'name' => 'Gram', 'code' => 'GM'],
            ['id' => 4, 'name' => 'Meter', 'code' => 'MTR'],
            ['id' => 5, 'name' => 'Litre', 'code' => 'LTR'],
            ['id' => 6, 'name' => 'Box', 'code' => 'BOX'],
            ['id' => 7, 'name' => 'Dozen', 'code' => 'DZN'],
            ['id' => 8, 'name' => 'Set', 'code' => 'SET'],
            ['id' => 9, 'name' => 'Piece', 'code' => 'PCS'],
            ['id' => 10, 'name' => 'Roll', 'code' => 'ROLL'],
            ['id' => 11, 'name' => 'Milligram', 'code' => 'MG'],
            ['id' => 12, 'name' => 'Tonne', 'code' => 'TON'],
            ['id' => 13, 'name' => 'Quintal', 'code' => 'QTL'],
            ['id' => 14, 'name' => 'Centimeter', 'code' => 'CM'],
            ['id' => 15, 'name' => 'Millimeter', 'code' => 'MM'],
            ['id' => 16, 'name' => 'Kilometer', 'code' => 'KM'],
            ['id' => 17, 'name' => 'Inch', 'code' => 'IN'],
            ['id' => 18, 'name' => 'Foot', 'code' => 'FT'],
            ['id' => 19, 'name' => 'Yard', 'code' => 'YD'],
            ['id' => 20, 'name' => 'Millilitre', 'code' => 'ML'],
            ['id' => 21, 'name' => 'Kilolitre', 'code' => 'KL'],
            ['id' => 22, 'name' => 'Gallon', 'code' => 'GAL'],
            ['id' => 23, 'name' => 'Square Meter', 'code' => 'SQM'],
            ['id' => 24, 'name' => 'Square Feet', 'code' => 'SQFT'],
            ['id' => 25, 'name' => 'Cubic Meter', 'code' => 'CBM'],
            ['id' => 26, 'name' => 'Cubic Feet', 'code' => 'CFT'],
            ['id' => 27, 'name' => 'Pair', 'code' => 'PAIR'],
            ['id' => 28, 'name' => 'Pack', 'code' => 'PACK'],
            ['id' => 29, 'name' => 'Bundle', 'code' => 'BDL'],
            ['id' => 30, 'name' => 'Coil', 'code' => 'COIL'],
            ['id' => 31, 'name' => 'Sheet', 'code' => 'SHT'],
            ['id' => 32, 'name' => 'Bag', 'code' => 'BAG'],
            ['id' => 33, 'name' => 'Drum', 'code' => 'DRUM'],
            ['id' => 34, 'name' => 'Can', 'code' => 'CAN'],
            ['id' => 35, 'name' => 'Bottle', 'code' => 'BTL'],
            ['id' => 36, 'name' => 'Carton', 'code' => 'CTN'],
            ['id' => 37, 'name' => 'Pallet', 'code' => 'PLT'],
            ['id' => 38, 'name' => 'Reel', 'code' => 'REEL'],
            ['id' => 39, 'name' => 'Hour', 'code' => 'HR'],
            ['id' => 40, 'name' => 'Day', 'code' => 'DAY'],
            ['id' => 41, 'name' => 'Percent', 'code' => 'PCT'],
            ['id' => 42, 'name' => 'Unit', 'code' => 'UNIT'],
        ];

        foreach ($uoms as $uom) {
            Uom::updateOrCreate(['id' => $uom['id']], $uom);
        }
    }
}
