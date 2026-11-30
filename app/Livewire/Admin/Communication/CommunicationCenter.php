<?php

namespace App\Livewire\Admin\Communication;

use App\Enums\WhatsAppMessageStatus;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\WhatsAppAutomationRule;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppUsageMonthly;
use App\Services\FileStorageService;
use App\Services\NoticeService;
use App\Services\WhatsAppService;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
#[Title('Notices & WhatsApp Center')]
class CommunicationCenter extends Component
{
    use WithFileUploads;

    public string $tab = 'notices';

    // Notice Composer
    public string $noticeTitle = '';

    public string $noticeBody = '';

    public string $noticeAudience = 'all';

    /** @var list<int> */
    public array $noticeTargetClassIds = [];

    /** @var list<string> */
    public array $noticeChannels = ['whatsapp', 'app'];

    public bool $noticeEmergency = false;

    public string $noticeScheduledAt = '';

    public ?TemporaryUploadedFile $noticeAttachment = null;

    // Template Editor
    public ?int $editingTemplateId = null;

    public string $tplBodyEn = '';

    public string $tplBodyHi = '';

    public string $tplMetaName = '';

    // Chat Simulator Test
    public string $simPhone = '+919811001105';

    public string $simMessage = 'Hello from Codevexa SchoolOS demo!';

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user !== null && ($user->can('notices.view') || $user->can('whatsapp.manage')), 403);
    }

    public function sendNotice(TenantContext $tenant, NoticeService $noticeService, FileStorageService $files): void
    {
        abort_unless(auth()->user()?->can('notices.send') === true, 403);
        $school = $tenant->school();
        abort_if($school === null, 404);

        $validated = $this->validate([
            'noticeTitle' => ['required', 'string', 'max:200'],
            'noticeBody' => ['required', 'string', 'max:2000'],
            'noticeAudience' => ['required', 'in:all,class,staff'],
            'noticeChannels' => ['required', 'array', 'min:1'],
            'noticeScheduledAt' => ['nullable', 'date'],
            'noticeAttachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ]);

        $attachmentId = null;
        if ($this->noticeAttachment !== null) {
            $stored = $files->store($this->noticeAttachment, 'notices', schoolId: $school->id);
            $attachmentId = $stored->id;
            $this->noticeAttachment = null;
        }

        $isScheduled = ! empty($validated['noticeScheduledAt']) && strtotime($validated['noticeScheduledAt']) > time();

        $notice = Notice::query()->create([
            'school_id' => $school->id,
            'created_by_id' => (int) auth()->id(),
            'title' => $validated['noticeTitle'],
            'body' => $validated['noticeBody'],
            'attachment_path' => $attachmentId,
            'audience' => $validated['noticeAudience'],
            'target_ids_json' => $validated['noticeAudience'] === 'class' ? array_map('intval', $this->noticeTargetClassIds) : null,
            'channels_json' => $validated['noticeChannels'],
            'is_emergency' => $this->noticeEmergency,
            'status' => $isScheduled ? 'scheduled' : 'sent',
            'scheduled_at' => $isScheduled ? $validated['noticeScheduledAt'] : null,
            'published_at' => $isScheduled ? null : now(),
        ]);

        $count = 0;
        if (! $isScheduled) {
            $count = $noticeService->dispatchNotice($notice);
        }

        $this->reset(['noticeTitle', 'noticeBody', 'noticeEmergency', 'noticeScheduledAt', 'noticeTargetClassIds']);
        $this->dispatch('notify', message: $isScheduled ? __('Notice scheduled.') : "Notice broadcast to {$count} recipients.", type: 'success');
    }

    public function retryFailedNotice(int $noticeId, NoticeService $noticeService): void
    {
        abort_unless(auth()->user()?->can('notices.send') === true, 403);
        $notice = Notice::query()->findOrFail($noticeId);
        $count = $noticeService->retryFailedForNotice($notice);
        $this->dispatch('notify', message: "Retried {$count} failed notice deliveries.", type: 'success');
    }

    public function toggleRule(int $ruleId): void
    {
        abort_unless(auth()->user()?->can('whatsapp.manage') === true, 403);
        $rule = WhatsAppAutomationRule::query()->findOrFail($ruleId);
        $rule->update(['is_enabled' => ! $rule->is_enabled]);
        $this->dispatch('notify', message: 'Automation rule '.($rule->is_enabled ? 'enabled' : 'paused').'.', type: 'success');
    }

    public function editTemplate(int $id): void
    {
        abort_unless(auth()->user()?->can('whatsapp.manage') === true, 403);
        $tpl = WhatsAppTemplate::query()->findOrFail($id);
        $this->editingTemplateId = $tpl->id;
        $this->tplBodyEn = $tpl->body_en;
        $this->tplBodyHi = (string) ($tpl->body_hi ?? '');
        $this->tplMetaName = (string) ($tpl->meta_template_name ?? '');
    }

    public function saveTemplate(): void
    {
        abort_unless(auth()->user()?->can('whatsapp.manage') === true, 403);
        if ($this->editingTemplateId === null) {
            return;
        }

        $validated = $this->validate([
            'tplBodyEn' => ['required', 'string', 'max:1000'],
            'tplBodyHi' => ['nullable', 'string', 'max:1000'],
            'tplMetaName' => ['nullable', 'string', 'max:100'],
        ]);

        $tpl = WhatsAppTemplate::query()->findOrFail($this->editingTemplateId);
        $tpl->update([
            'body_en' => $validated['tplBodyEn'],
            'body_hi' => $validated['tplBodyHi'] ?: null,
            'meta_template_name' => $validated['tplMetaName'] ?: null,
        ]);

        $this->reset(['editingTemplateId', 'tplBodyEn', 'tplBodyHi', 'tplMetaName']);
        $this->dispatch('notify', message: __('WhatsApp template updated.'), type: 'success');
    }

    public function sendSimulatorTest(TenantContext $tenant, WhatsAppService $whatsapp): void
    {
        abort_unless(auth()->user()?->can('whatsapp.manage') === true, 403);
        $school = $tenant->school();
        abort_if($school === null, 404);

        $this->validate([
            'simPhone' => ['required', 'string', 'min:8', 'max:20'],
            'simMessage' => ['required', 'string', 'max:500'],
        ]);

        $msg = $whatsapp->queueText(
            school: $school,
            toPhone: $this->simPhone,
            recipientName: 'Demo Parent',
            body: $this->simMessage,
            forceSync: true,
        );

        $statusText = $msg?->status === WhatsAppMessageStatus::OptedOut
            ? 'Blocked (recipient opted out)'
            : 'Delivered in Demo Simulator';

        $this->dispatch('notify', message: $statusText, type: $msg?->status === WhatsAppMessageStatus::OptedOut ? 'warning' : 'success');
    }

    public function simulateOptOut(string $keyword, TenantContext $tenant, WhatsAppService $whatsapp): void
    {
        abort_unless(auth()->user()?->can('whatsapp.manage') === true, 403);
        $school = $tenant->school();
        abort_if($school === null, 404);

        if (strtoupper($keyword) === 'STOP') {
            $whatsapp->optOut($school->id, $this->simPhone);
        } else {
            $whatsapp->optIn($school->id, $this->simPhone);
        }

        $inbound = new WhatsAppMessage([
            'school_id' => $school->id,
            'driver' => 'log',
            'direction' => 'inbound',
            'recipient_name' => 'Demo Parent',
            'rendered_body' => strtoupper($keyword),
            'status' => WhatsAppMessageStatus::Read,
            'read_at' => now(),
        ]);
        $inbound->setRecipientPhone($this->simPhone);
        $inbound->save();

        $this->dispatch('notify', message: 'Simulated inbound keyword: '.strtoupper($keyword), type: 'success');
    }

    public function render(TenantContext $tenant): View
    {
        $school = $tenant->school();
        abort_if($school === null, 404);

        if (! WhatsAppAutomationRule::query()->exists()) {
            WhatsAppService::seedDefaultsForSchool($school);
        }

        $ym = now()->format('Y-m');
        $usage = WhatsAppUsageMonthly::query()->where('year_month', $ym)->first();

        return view('livewire.admin.communication.communication-center', [
            'school' => $school,
            'classes' => SchoolClass::query()->orderBy('sort_order')->get(),
            'notices' => Notice::query()->with(['createdBy', 'deliveries'])->latest('id')->take(20)->get(),
            'messages' => WhatsAppMessage::query()->with('template')->latest('id')->take(35)->get(),
            'templates' => WhatsAppTemplate::query()->orderBy('name')->get(),
            'rules' => WhatsAppAutomationRule::query()->with('template')->orderBy('event_key')->get(),
            'monthlyUsed' => $usage !== null ? $usage->sent_count : 0,
            'monthlyLimit' => $school->plan !== null ? $school->plan->monthly_whatsapp_limit : 5000,
        ]);
    }
}
