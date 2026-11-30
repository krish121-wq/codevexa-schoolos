<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price_monthly',
        'max_students',
        'max_staff',
        'monthly_whatsapp_limit',
        'features_json',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_monthly' => 'integer',
            'max_students' => 'integer',
            'max_staff' => 'integer',
            'monthly_whatsapp_limit' => 'integer',
            'features_json' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<School, $this>
     */
    public function schools(): HasMany
    {
        return $this->hasMany(School::class);
    }

    public function hasFeature(string $moduleKey): bool
    {
        $features = $this->features_json ?? [];

        return in_array($moduleKey, $features, true);
    }
}
