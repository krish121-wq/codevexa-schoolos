<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $school_id
 * @property string $name
 * @property string|null $meta_template_name
 * @property string $language
 * @property string $category
 * @property string $body_en
 * @property string|null $body_hi
 * @property array<int|string, string>|null $placeholders_json
 * @property string|null $meta_template_id
 * @property string $status
 */
class WhatsAppTemplate extends Model
{
    use BelongsToSchool;

    protected $table = 'whatsapp_templates';

    protected $fillable = [
        'school_id',
        'name',
        'meta_template_name',
        'language',
        'category',
        'body_en',
        'body_hi',
        'placeholders_json',
        'meta_template_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'placeholders_json' => 'array',
        ];
    }

    /**
     * @param  array<int|string, string>  $variables
     */
    public function renderBody(array $variables = [], string $locale = 'en'): string
    {
        $body = ($locale === 'hi' && ! empty($this->body_hi)) ? $this->body_hi : $this->body_en;

        if ($variables !== [] && array_is_list($variables)) {
            foreach ($variables as $index => $value) {
                $body = str_replace('{{'.($index + 1).'}}', (string) $value, $body);
            }

            return $body;
        }

        foreach ($variables as $key => $value) {
            $token = str_starts_with((string) $key, '{{') ? (string) $key : '{{'.$key.'}}';
            $body = str_replace($token, (string) $value, $body);
        }

        return $body;
    }
}
