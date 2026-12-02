<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;

class DocumentSequenceService
{
    /**
     * Atomically reserve the next number for a document key and return the
     * formatted string (e.g. "PO-0042"). Replaces the old
     * withTrashed()->count()+1 pattern, which full-table-scans and races
     * under concurrent requests.
     */
    public function next(string $key, string $prefix, int $padLength = 4): string
    {
        return DB::transaction(function () use ($key, $prefix, $padLength) {
            $sequence = DocumentSequence::where('key', $key)->lockForUpdate()->first();

            if (! $sequence) {
                DocumentSequence::firstOrCreate(['key' => $key], ['last_number' => 0]);
                $sequence = DocumentSequence::where('key', $key)->lockForUpdate()->first();
            }

            $next = $sequence->last_number + 1;
            $sequence->update(['last_number' => $next]);

            return $prefix . str_pad((string) $next, $padLength, '0', STR_PAD_LEFT);
        });
    }
}
