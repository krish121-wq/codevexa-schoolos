<?php

namespace App\Services;

class BlindIndexService
{
    public function normalizePhone(?string $phone, string $defaultCountryCode = '91'): ?string
    {
        if ($phone === null) {
            return null;
        }

        $trimmed = trim($phone);
        if ($trimmed === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $trimmed);
        if ($digits === null || $digits === '') {
            return null;
        }

        if (str_starts_with($trimmed, '+')) {
            return '+'.$digits;
        }

        if (strlen($digits) === 10) {
            return '+'.$defaultCountryCode.$digits;
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return '+'.$defaultCountryCode.substr($digits, 1);
        }

        return '+'.$digits;
    }

    public function hash(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $key = (string) (config('schoolos.security.blind_index_key') ?: config('app.key'));

        return hash_hmac('sha256', mb_strtolower(trim($value)), $key);
    }

    public function hashPhone(?string $phone): ?string
    {
        $normalized = $this->normalizePhone($phone);

        return $this->hash($normalized);
    }
}
