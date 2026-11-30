<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSchoolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('schools', 'slug')],
            'custom_domain' => ['nullable', 'string', 'max:191', Rule::unique('schools', 'custom_domain')],
            'admission_prefix' => ['required', 'string', 'min:2', 'max:12', 'alpha_num'],
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:25'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'admin_name' => ['required', 'string', 'max:120'],
            'admin_email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')],
            'admin_password' => ['required', 'string', 'min:8', 'max:100'],
            'modules' => ['nullable', 'array'],
            'modules.*' => ['string'],
        ];
    }
}
