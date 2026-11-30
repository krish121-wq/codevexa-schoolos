<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property string $event_key
 * @property bool $is_enabled
 * @property int|null $template_id
 * @property array<string, mixed>|null $config_json
 */
class WhatsAppAutomationRule extends Model
{
    use BelongsToSchool;

    protected $table = 'whatsapp_automation_rules';

    protected $fillable = [
        'school_id',
        'event_key',
        'is_enabled',
        'template_id',
        'config_json',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'config_json' => 'array',
        ];
    }

    /** @return BelongsTo<WhatsAppTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(WhatsAppTemplate::class, 'template_id');
    }
}
