<?php

namespace App\Enums;

enum SystemRole: string
{
    case SchoolAdmin = 'School Admin';
    case Accountant = 'Accountant';
    case Teacher = 'Teacher';
    case Receptionist = 'Receptionist';
    case Parent = 'Parent';
    case Student = 'Student';

    public function description(): string
    {
        return match ($this) {
            self::SchoolAdmin => 'Principal / full school administration, settings, roles, and reports',
            self::Accountant => 'Fee structures, billing, payment collection, refunds, and financial reports',
            self::Teacher => 'Daily attendance, marks entry, homework, timetable, and class notices',
            self::Receptionist => 'Admissions pipeline, enquiries, visitor follow-ups, and basic student lookup',
            self::Parent => 'Parent portal access via mobile WhatsApp OTP for child attendance, fees, and results',
            self::Student => 'Student portal access for timetable, homework, results, and digital ID',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }
}
