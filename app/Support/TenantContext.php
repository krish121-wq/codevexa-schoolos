<?php

namespace App\Support;

use App\Models\School;
use Spatie\Permission\PermissionRegistrar;

class TenantContext
{
    private ?School $school = null;

    private bool $bypassed = false;

    public function setSchool(?School $school): void
    {
        $this->school = $school;
        $this->syncPermissionsTeam($school?->id);
    }

    public function school(): ?School
    {
        return $this->school;
    }

    public function id(): ?int
    {
        return $this->school?->id;
    }

    public function hasSchool(): bool
    {
        return $this->school !== null;
    }

    public function clear(): void
    {
        $this->school = null;
        $this->syncPermissionsTeam(null);
    }

    public function isBypassed(): bool
    {
        return $this->bypassed;
    }

    /**
     * Execute a callback within a specific school tenant context.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function runAs(?School $school, callable $callback): mixed
    {
        $previousSchool = $this->school;
        $previousBypassed = $this->bypassed;

        $this->bypassed = false;
        $this->setSchool($school);

        try {
            return $callback();
        } finally {
            $this->bypassed = $previousBypassed;
            $this->setSchool($previousSchool);
        }
    }

    /**
     * Execute a callback outside tenant scope (Super Admin / system jobs only).
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function withoutTenantScope(callable $callback): mixed
    {
        $previousBypassed = $this->bypassed;
        $this->bypassed = true;

        try {
            return $callback();
        } finally {
            $this->bypassed = $previousBypassed;
        }
    }

    /**
     * @return array<string, string>
     */
    public function cssVariables(): array
    {
        $primary = $this->school?->primary_color ?: (string) config('schoolos.defaults.primary_color', '#0B7C8F');
        $accent = $this->school?->accent_color ?: (string) config('schoolos.defaults.accent_color', '#F5A524');

        return [
            '--brand-primary' => $primary,
            '--brand-primary-dark' => $this->adjustHexLuminance($primary, -0.18),
            '--brand-primary-soft' => $primary.'1A',
            '--brand-ink' => (string) config('schoolos.defaults.ink_color', '#0A1237'),
            '--brand-accent' => $accent,
            '--brand-success' => (string) config('schoolos.defaults.success_color', '#16A34A'),
            '--brand-danger' => (string) config('schoolos.defaults.danger_color', '#DC2626'),
        ];
    }

    public function isModuleEnabled(string $moduleKey): bool
    {
        if ($this->school === null) {
            return false;
        }

        return $this->school->hasModule($moduleKey);
    }

    private function syncPermissionsTeam(?int $schoolId): void
    {
        if (app()->bound(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->setPermissionsTeamId($schoolId);
        }
    }

    private function adjustHexLuminance(string $hex, float $percent): string
    {
        $clean = ltrim($hex, '#');
        if (strlen($clean) !== 6 || ! ctype_xdigit($clean)) {
            return '#085E6D';
        }

        $channels = [];
        foreach (str_split($clean, 2) as $part) {
            $value = hexdec($part);
            $adjusted = (int) round(max(0, min(255, $value + ($value * $percent))));
            $channels[] = str_pad(dechex($adjusted), 2, '0', STR_PAD_LEFT);
        }

        return '#'.implode('', $channels);
    }
}
