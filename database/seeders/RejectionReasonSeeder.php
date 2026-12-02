<?php

namespace Database\Seeders;

use App\Models\RejectionReason;
use Illuminate\Database\Seeder;

class RejectionReasonSeeder extends Seeder
{
    public function run(): void
    {
        $reasons = [
            ['id' => 1, 'type' => RejectionReason::TYPE_REJECT, 'reason' => 'Dimension Out of Tolerance', 'code' => 'DIM-OOT'],
            ['id' => 2, 'type' => RejectionReason::TYPE_REJECT, 'reason' => 'Surface Defect / Scratch', 'code' => 'SURF-DEF'],
            ['id' => 3, 'type' => RejectionReason::TYPE_REJECT, 'reason' => 'Material Crack', 'code' => 'CRACK'],
            ['id' => 4, 'type' => RejectionReason::TYPE_REJECT, 'reason' => 'Hardness Out of Spec', 'code' => 'HARD-OOS'],
            ['id' => 5, 'type' => RejectionReason::TYPE_REJECT, 'reason' => 'Wrong Material Used', 'code' => 'WRONG-MAT'],
            ['id' => 6, 'type' => RejectionReason::TYPE_REWORK, 'reason' => 'Re-machining Required', 'code' => 'REMACH'],
            ['id' => 7, 'type' => RejectionReason::TYPE_REWORK, 'reason' => 'Excess Burr - Reworkable', 'code' => 'BURR-RW'],
            ['id' => 8, 'type' => RejectionReason::TYPE_REWORK, 'reason' => 'Under Tolerance - Correctable', 'code' => 'UNDER-TOL'],
            ['id' => 9, 'type' => RejectionReason::TYPE_REWORK, 'reason' => 'Surface Finish Rework', 'code' => 'FINISH-RW'],
            ['id' => 10, 'type' => RejectionReason::TYPE_REWORK, 'reason' => 'Realignment Required', 'code' => 'REALIGN'],
        ];

        foreach ($reasons as $reason) {
            RejectionReason::updateOrCreate(['id' => $reason['id']], $reason);
        }
    }
}
