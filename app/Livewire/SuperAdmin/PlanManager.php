<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Plan;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.super-admin')]
#[Title('SaaS Plans & Limits')]
class PlanManager extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public int $price_monthly = 2999;

    public int $max_students = 500;

    public int $max_staff = 50;

    public int $monthly_whatsapp_limit = 5000;

    /** @var list<string> */
    public array $features = [];

    public bool $is_active = true;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $this->features = array_keys((array) config('schoolos.modules', []));
    }

    public function edit(int $planId): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $plan = Plan::query()->findOrFail($planId);

        $this->editingId = $plan->id;
        $this->name = $plan->name;
        $this->slug = $plan->slug;
        $this->description = (string) ($plan->description ?? '');
        $this->price_monthly = $plan->price_monthly;
        $this->max_students = $plan->max_students;
        $this->max_staff = $plan->max_staff;
        $this->monthly_whatsapp_limit = $plan->monthly_whatsapp_limit;
        $this->features = $plan->features_json ?? [];
        $this->is_active = $plan->is_active;
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('plans', 'slug')->ignore($this->editingId)],
            'description' => ['nullable', 'string', 'max:500'],
            'price_monthly' => ['required', 'integer', 'min:0'],
            'max_students' => ['required', 'integer', 'min:10'],
            'max_staff' => ['required', 'integer', 'min:1'],
            'monthly_whatsapp_limit' => ['required', 'integer', 'min:0'],
            'features' => ['required', 'array', 'min:1'],
            'is_active' => ['boolean'],
        ]);

        Plan::query()->updateOrCreate(
            ['id' => $this->editingId],
            [
                'name' => $validated['name'],
                'slug' => $validated['slug'],
                'description' => $validated['description'],
                'price_monthly' => $validated['price_monthly'],
                'max_students' => $validated['max_students'],
                'max_staff' => $validated['max_staff'],
                'monthly_whatsapp_limit' => $validated['monthly_whatsapp_limit'],
                'features_json' => array_values($validated['features']),
                'is_active' => $validated['is_active'],
            ]
        );

        $this->reset(['editingId', 'name', 'slug', 'description']);
        $this->price_monthly = 2999;
        $this->max_students = 500;
        $this->max_staff = 50;
        $this->monthly_whatsapp_limit = 5000;
        $this->features = array_keys((array) config('schoolos.modules', []));
        $this->is_active = true;

        $this->dispatch('notify', message: __('Plan saved successfully.'), type: 'success');
    }

    public function render(): View
    {
        return view('livewire.super-admin.plan-manager', [
            'plans' => Plan::query()->withCount('schools')->orderBy('price_monthly')->get(),
            'allModules' => (array) config('schoolos.modules', []),
        ]);
    }
}
