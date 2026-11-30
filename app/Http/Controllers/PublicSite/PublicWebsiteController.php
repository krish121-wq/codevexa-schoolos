<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\CmsEvent;
use App\Models\CmsGalleryItem;
use App\Models\CmsPage;
use App\Models\CmsStaffHighlight;
use App\Models\CmsTestimonial;
use App\Models\CmsTopper;
use App\Models\ContactEnquiry;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Support\CaptchaService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PublicWebsiteController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenant,
        private readonly CaptchaService $captcha,
    ) {}

    public function page(string $slug): View
    {
        $school = $this->tenant->school();
        abort_if($school === null, 404);

        if ($slug === 'admissions') {
            return $this->admissions();
        }

        $page = CmsPage::query()->where('slug', $slug)->where('is_published', true)->first();
        $staff = $slug === 'about'
            ? CmsStaffHighlight::query()->where('is_active', true)->orderBy('sort_order')->get()
            : collect();
        $classes = $slug === 'academics'
            ? SchoolClass::query()->orderBy('sort_order')->orderBy('name')->get()
            : collect();

        return view('public.page', [
            'school' => $school,
            'slug' => $slug,
            'page' => $page,
            'staff' => $staff,
            'classes' => $classes,
        ]);
    }

    public function admissions(): View
    {
        $school = $this->tenant->school();
        abort_if($school === null, 404);

        $page = CmsPage::query()->where('slug', 'admissions')->where('is_published', true)->first();
        $classes = SchoolClass::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name')
            ->unique()
            ->values();

        if ($classes->isEmpty()) {
            $classes = collect(['Nursery', 'LKG', 'UKG', 'Class 1', 'Class 2', 'Class 3', 'Class 4', 'Class 5', 'Class 6', 'Class 7', 'Class 8', 'Class 9', 'Class 10', 'Class 11', 'Class 12']);
        }

        return view('public.admissions', [
            'school' => $school,
            'page' => $page,
            'classes' => $classes,
        ]);
    }

    public function staff(): View
    {
        $school = $this->tenant->school();
        abort_if($school === null, 404);

        return view('public.staff', [
            'school' => $school,
            'staff' => CmsStaffHighlight::query()->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function achievements(): View
    {
        $school = $this->tenant->school();
        abort_if($school === null, 404);

        return view('public.achievements', [
            'school' => $school,
            'toppers' => CmsTopper::query()->where('is_active', true)->orderByDesc('percentage')->get(),
        ]);
    }

    public function testimonials(): View
    {
        $school = $this->tenant->school();
        abort_if($school === null, 404);

        return view('public.testimonials', [
            'school' => $school,
            'testimonials' => CmsTestimonial::query()->where('is_active', true)->latest('id')->get(),
        ]);
    }

    public function gallery(): View
    {
        $school = $this->tenant->school();
        abort_if($school === null, 404);

        $items = CmsGalleryItem::query()->where('is_active', true)->orderBy('sort_order')->get();

        return view('public.gallery', [
            'school' => $school,
            'items' => $items,
            'albums' => $items->pluck('album')->unique()->filter()->values(),
        ]);
    }

    public function events(Request $request): View
    {
        $school = $this->tenant->school();
        abort_if($school === null, 404);

        $type = $request->string('type')->toString();

        $query = CmsEvent::query()
            ->where('is_published', true)
            ->where('type', '!=', 'news')
            ->orderBy('event_date');

        if ($type !== '' && $type !== 'all') {
            $query->where('type', $type);
        }

        return view('public.events', [
            'school' => $school,
            'activeType' => $type ?: 'all',
            'events' => $query->paginate(12)->withQueryString(),
        ]);
    }

    public function notices(Request $request): View
    {
        $school = $this->tenant->school();
        abort_if($school === null, 404);

        $search = trim($request->string('q')->toString());
        $filter = $request->string('filter')->toString() ?: 'all';

        $noticesQuery = Notice::query()
            ->whereNotNull('published_at')
            ->whereIn('audience', ['all', 'class'])
            ->latest('published_at');

        if ($search !== '') {
            $noticesQuery->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('body', 'like', "%{$search}%");
            });
        }

        if ($filter === 'urgent') {
            $noticesQuery->where('is_emergency', true);
        }

        $newsQuery = CmsEvent::query()
            ->where('is_published', true)
            ->where('type', 'news')
            ->orderByDesc('event_date');

        if ($search !== '') {
            $newsQuery->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        return view('public.notices', [
            'school' => $school,
            'search' => $search,
            'filter' => $filter,
            'notices' => $filter === 'news' ? collect() : $noticesQuery->paginate(12)->withQueryString(),
            'newsItems' => $filter === 'notices' || $filter === 'urgent' ? collect() : $newsQuery->get(),
        ]);
    }

    public function showNotice(Notice $notice): View
    {
        $school = $this->tenant->school();
        abort_if($school === null || $notice->published_at === null, 404);

        $recent = Notice::query()
            ->whereNotNull('published_at')
            ->where('id', '!=', $notice->id)
            ->latest('published_at')
            ->take(4)
            ->get();

        return view('public.notice-detail', [
            'school' => $school,
            'notice' => $notice,
            'recent' => $recent,
        ]);
    }

    public function news(Request $request): View
    {
        $school = $this->tenant->school();
        abort_if($school === null, 404);

        $search = trim($request->string('q')->toString());

        $query = CmsEvent::query()
            ->where('is_published', true)
            ->where('type', 'news')
            ->orderByDesc('event_date');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        return view('public.news', [
            'school' => $school,
            'search' => $search,
            'newsItems' => $query->paginate(9)->withQueryString(),
        ]);
    }

    public function showNews(CmsEvent $event): View
    {
        $school = $this->tenant->school();
        abort_if($school === null || ! $event->is_published, 404);

        $recent = CmsEvent::query()
            ->where('is_published', true)
            ->where('type', 'news')
            ->where('id', '!=', $event->id)
            ->orderByDesc('event_date')
            ->take(4)
            ->get();

        return view('public.news-detail', [
            'school' => $school,
            'item' => $event,
            'recent' => $recent,
        ]);
    }

    public function contact(): View
    {
        $school = $this->tenant->school();
        abort_if($school === null, 404);

        return view('public.contact', [
            'school' => $school,
            'captcha' => $this->captcha->generate('contact'),
        ]);
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $school = $this->tenant->school();
        abort_if($school === null, 404);

        // Honeypot check: silently succeed without storing if bots fill hidden field
        if ($request->filled('website_url')) {
            return back()->with('status', __('Thank you! Your enquiry has been received.'));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'min:8', 'max:20'],
            'email' => ['nullable', 'email', 'max:191'],
            'subject' => ['nullable', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:2000'],
            'captcha' => ['required', 'string'],
        ]);

        if (! $this->captcha->verify('contact', $validated['captcha'])) {
            return back()->withInput()->withErrors(['captcha' => __('Incorrect security answer. Please try again.')]);
        }

        $enquiry = new ContactEnquiry([
            'school_id' => $school->id,
            'name' => $validated['name'],
            'email_encrypted' => $validated['email'] ?? null,
            'subject' => $validated['subject'] ?? 'General Enquiry',
            'message' => $validated['message'],
            'ip_address' => $request->ip(),
            'is_read' => false,
        ]);
        $enquiry->setPhone($validated['phone']);
        $enquiry->save();

        return back()->with('status', __('Thank you! Your message has been sent to the school office.'));
    }

    public function sitemap(): Response
    {
        $urls = [
            route('public.home'),
            route('public.about'),
            route('public.academics'),
            route('public.facilities'),
            route('public.admissions'),
            route('public.apply'),
            route('public.pay'),
            route('public.results'),
            route('public.gallery'),
            route('public.events'),
            route('public.notices'),
            route('public.news'),
            route('public.staff'),
            route('public.achievements'),
            route('public.testimonials'),
            route('public.contact'),
            route('public.privacy'),
            route('public.terms'),
        ];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $url) {
            $xml .= '  <url><loc>'.htmlspecialchars($url, ENT_XML1).'</loc><changefreq>weekly</changefreq></url>'."\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }
}
