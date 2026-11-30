<?php

namespace App\Support;

use App\Models\SchoolSequence;
use Illuminate\Support\Facades\DB;

class SequenceGenerator
{
    public static function next(int $schoolId, string $sequenceKey): int
    {
        return (int) DB::transaction(function () use ($schoolId, $sequenceKey): int {
            $sequence = SchoolSequence::query()
                ->withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('sequence_key', $sequenceKey)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                SchoolSequence::query()
                    ->withoutGlobalScopes()
                    ->create([
                        'school_id' => $schoolId,
                        'sequence_key' => $sequenceKey,
                        'current_value' => 1,
                    ]);

                return 1;
            }

            $sequence->increment('current_value');

            return (int) $sequence->fresh()?->current_value;
        });
    }

    public static function format(string $prefix, int $number, int $pad = 4): string
    {
        return strtoupper($prefix).'-'.str_pad((string) $number, $pad, '0', STR_PAD_LEFT);
    }
}
