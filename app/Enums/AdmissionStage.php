<?php

namespace App\Enums;

enum AdmissionStage: string
{
    case New = 'new';
    case UnderReview = 'under_review';
    case Interview = 'interview';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Enrolled = 'enrolled';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::UnderReview => 'Under Review',
            self::Interview => 'Interview / Test',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Enrolled => 'Enrolled',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::New => 'primary',
            self::UnderReview => 'warning',
            self::Interview => 'neutral',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::Enrolled => 'success',
        };
    }
}
