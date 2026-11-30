<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'present';
    case Absent = 'absent';
    case Late = 'late';
    case Leave = 'leave';
    case HalfDay = 'half_day';
    case Holiday = 'holiday';

    public function label(): string
    {
        return match ($this) {
            self::Present => 'Present',
            self::Absent => 'Absent',
            self::Late => 'Late',
            self::Leave => 'Leave',
            self::HalfDay => 'Half Day',
            self::Holiday => 'Holiday',
        };
    }

    public function shortCode(): string
    {
        return match ($this) {
            self::Present => 'P',
            self::Absent => 'A',
            self::Late => 'L',
            self::Leave => 'LV',
            self::HalfDay => 'HD',
            self::Holiday => 'H',
        };
    }
}
