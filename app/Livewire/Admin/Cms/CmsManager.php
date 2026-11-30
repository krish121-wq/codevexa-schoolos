<?php

namespace App\Livewire\Admin\Cms;

use App\Models\CmsBanner;
use App\Models\CmsEvent;
use App\Models\CmsGalleryItem;
use App\Models\CmsPage;
use App\Models\CmsStaffHighlight;
use App\Models\CmsTestimonial;
use App\Models\CmsTopper;
use App\Models\ContactEnquiry;
use App\Services\FileStorageService;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
#[Title('Public Website & CMS')]
class CmsManager extends Component
{
    use WithFileUploads;

    public string $tab = 'pages';

    // Page editor
    public string $pageSlug = 'about';

    public string $pageTitle = 'About Our School';

    public string $pageBody = '';

    public string $metaTitle = '';

    public string $metaDescription = '';

    // Banner form
    public string $bannerTitle = '';

    public string $bannerSubtitle = '';

    public string $bannerCtaText = 'Apply Now';

    public string $bannerCtaUrl = '/apply';

    public ?TemporaryUploadedFile $bannerImage = null;

    // Gallery form
    public string $galleryAlbum = 'Campus';

    public string $galleryCaption = '';

    public ?TemporaryUploadedFile $galleryImage = null;

    // Event form
    public string $eventTitle = '';

    public string $eventDesc = '';

    public string $eventDate = '';

    public string $eventVenue = '';

    public string $eventType = 'event';

    // Staff highlight form
    public string $staffName = '';

    public string $staffDesignation = '';

    public string $staffBio = '';

    // Topper form
    public string $topperName = '';

    public string $topperClass = 'Class 10';

    public string $topperYear = '2025-26';

    public string $topperPercentage = '98.4';

    public string $topperRank = '1st Rank';

    // Testimonial form
    public string $testAuthor = '';

    public string $testRole = 'Parent';

    public string $testContent = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('cms.manage') === true, 403);
        $this->loadPage('about');
        $this->eventDate = now()->addDays(7)->toDateString();
    }

    public function loadPage(string $slug): void
    {
        $this->pageSlug = $slug;
        $page = CmsPage::query()->where('slug', $slug)->first();

        if ($page !== null) {
            $this->pageTitle = $page->title;
            $this->pageBody = (string) ($page->content_json['body'] ?? '');
            $this->metaTitle = (string) ($page->meta_title ?? '');
            $this->metaDescription = (string) ($page->meta_description ?? '');
        } else {
            $this->pageTitle = ucfirst($slug);
            $this->pageBody = '';
            $this->metaTitle = '';
            $this->metaDescription = '';
        }
    }

    public function savePage(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('cms.manage') === true, 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'pageSlug' => ['required', 'in:about,academics,facilities,admissions,privacy-policy,terms'],
            'pageTitle' => ['required', 'string', 'max:200'],
            'pageBody' => ['required', 'string', 'max:10000'],
            'metaTitle' => ['nullable', 'string', 'max:200'],
            'metaDescription' => ['nullable', 'string', 'max:500'],
        ]);

        CmsPage::query()->updateOrCreate(
            ['school_id' => $schoolId, 'slug' => $validated['pageSlug']],
            [
                'title' => $validated['pageTitle'],
                'content_json' => ['body' => $validated['pageBody']],
                'meta_title' => $validated['metaTitle'] ?: null,
                'meta_description' => $validated['metaDescription'] ?: null,
                'is_published' => true,
            ]
        );

        $this->dispatch('notify', message: __('Website page & SEO metadata saved.'), type: 'success');
    }

    public function addBanner(TenantContext $tenant, FileStorageService $files): void
    {
        abort_unless(auth()->user()?->can('cms.manage') === true, 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'bannerTitle' => ['required', 'string', 'max:200'],
            'bannerSubtitle' => ['nullable', 'string', 'max:500'],
            'bannerCtaText' => ['nullable', 'string', 'max:100'],
            'bannerCtaUrl' => ['nullable', 'string', 'max:500'],
            'bannerImage' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $imageId = null;
        if ($this->bannerImage !== null) {
            $stored = $files->store($this->bannerImage, 'public-media/banners', schoolId: $schoolId, allowedMimes: ['image/jpeg', 'image/png', 'image/webp']);
            $imageId = $stored->id;
            $this->bannerImage = null;
        }

        CmsBanner::query()->create([
            'school_id' => $schoolId,
            'title' => $validated['bannerTitle'],
            'subtitle' => $validated['bannerSubtitle'],
            'image_path' => $imageId,
            'cta_text' => $validated['bannerCtaText'],
            'cta_url' => $validated['bannerCtaUrl'],
            'sort_order' => CmsBanner::query()->count() + 1,
            'is_active' => true,
        ]);

        $this->reset(['bannerTitle', 'bannerSubtitle']);
        $this->dispatch('notify', message: __('Banner added.'), type: 'success');
    }

    public function addGalleryItem(TenantContext $tenant, FileStorageService $files): void
    {
        abort_unless(auth()->user()?->can('cms.manage') === true, 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'galleryAlbum' => ['required', 'string', 'max:100'],
            'galleryCaption' => ['nullable', 'string', 'max:300'],
            'galleryImage' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $stored = $files->store($this->galleryImage, 'public-media/gallery', schoolId: $schoolId, allowedMimes: ['image/jpeg', 'image/png', 'image/webp']);
        $this->galleryImage = null;

        CmsGalleryItem::query()->create([
            'school_id' => $schoolId,
            'album' => $validated['galleryAlbum'],
            'caption' => $validated['galleryCaption'],
            'image_path' => $stored->id,
            'is_active' => true,
        ]);

        $this->reset('galleryCaption');
        $this->dispatch('notify', message: __('Gallery photo uploaded.'), type: 'success');
    }

    public function addEvent(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('cms.manage') === true, 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'eventTitle' => ['required', 'string', 'max:200'],
            'eventDesc' => ['nullable', 'string', 'max:2000'],
            'eventDate' => ['required', 'date'],
            'eventVenue' => ['nullable', 'string', 'max:200'],
            'eventType' => ['required', 'in:event,news,holiday,cultural,academic,sports,meeting'],
        ]);

        CmsEvent::query()->create([
            'school_id' => $schoolId,
            'title' => $validated['eventTitle'],
            'description' => $validated['eventDesc'],
            'event_date' => $validated['eventDate'],
            'venue' => $validated['eventVenue'],
            'type' => $validated['eventType'],
            'is_published' => true,
        ]);

        $this->reset(['eventTitle', 'eventDesc', 'eventVenue']);
        $this->dispatch('notify', message: __('Event / Holiday published.'), type: 'success');
    }

    public function addStaffHighlight(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('cms.manage') === true, 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'staffName' => ['required', 'string', 'max:150'],
            'staffDesignation' => ['required', 'string', 'max:150'],
            'staffBio' => ['nullable', 'string', 'max:1000'],
        ]);

        CmsStaffHighlight::query()->create([
            'school_id' => $schoolId,
            'name' => $validated['staffName'],
            'designation' => $validated['staffDesignation'],
            'bio' => $validated['staffBio'],
            'sort_order' => CmsStaffHighlight::query()->count() + 1,
        ]);

        $this->reset(['staffName', 'staffDesignation', 'staffBio']);
        $this->dispatch('notify', message: __('Faculty profile added.'), type: 'success');
    }

    public function addTopper(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('cms.manage') === true, 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'topperName' => ['required', 'string', 'max:150'],
            'topperClass' => ['required', 'string', 'max:50'],
            'topperYear' => ['required', 'string', 'max:32'],
            'topperPercentage' => ['required', 'numeric', 'between:0,100'],
            'topperRank' => ['nullable', 'string', 'max:50'],
        ]);

        CmsTopper::query()->create([
            'school_id' => $schoolId,
            'student_name' => $validated['topperName'],
            'class_name' => $validated['topperClass'],
            'academic_year' => $validated['topperYear'],
            'percentage' => (float) $validated['topperPercentage'],
            'rank_label' => $validated['topperRank'],
        ]);

        $this->reset(['topperName']);
        $this->dispatch('notify', message: __('School topper added.'), type: 'success');
    }

    public function addTestimonial(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('cms.manage') === true, 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'testAuthor' => ['required', 'string', 'max:150'],
            'testRole' => ['required', 'string', 'max:100'],
            'testContent' => ['required', 'string', 'max:1000'],
        ]);

        CmsTestimonial::query()->create([
            'school_id' => $schoolId,
            'author_name' => $validated['testAuthor'],
            'author_role' => $validated['testRole'],
            'content' => $validated['testContent'],
        ]);

        $this->reset(['testAuthor', 'testContent']);
        $this->dispatch('notify', message: __('Parent testimonial published.'), type: 'success');
    }

    public function markContactRead(int $id): void
    {
        abort_unless(auth()->user()?->can('cms.manage') === true, 403);
        ContactEnquiry::query()->where('id', $id)->update(['is_read' => true]);
    }

    public function deleteItem(string $model, int $id): void
    {
        abort_unless(auth()->user()?->can('cms.manage') === true, 403);
        match ($model) {
            'banner' => CmsBanner::query()->where('id', $id)->delete(),
            'gallery' => CmsGalleryItem::query()->where('id', $id)->delete(),
            'event' => CmsEvent::query()->where('id', $id)->delete(),
            'staff' => CmsStaffHighlight::query()->where('id', $id)->delete(),
            'topper' => CmsTopper::query()->where('id', $id)->delete(),
            'testimonial' => CmsTestimonial::query()->where('id', $id)->delete(),
            default => null,
        };
        $this->dispatch('notify', message: __('Item removed.'), type: 'warning');
    }

    public function render(): View
    {
        return view('livewire.admin.cms.cms-manager', [
            'banners' => CmsBanner::query()->orderBy('sort_order')->get(),
            'gallery' => CmsGalleryItem::query()->latest('id')->get(),
            'events' => CmsEvent::query()->orderByDesc('event_date')->get(),
            'staffHighlights' => CmsStaffHighlight::query()->orderBy('sort_order')->get(),
            'toppers' => CmsTopper::query()->orderByDesc('percentage')->get(),
            'testimonials' => CmsTestimonial::query()->latest('id')->get(),
            'contacts' => ContactEnquiry::query()->latest('id')->take(30)->get(),
        ]);
    }
}
