<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\CmsBanner;
use App\Models\CmsEvent;
use App\Models\CmsGalleryItem;
use App\Models\CmsPage;
use App\Models\CmsStaffHighlight;
use App\Models\CmsTestimonial;
use App\Models\CmsTopper;
use App\Models\Notice;
use App\Support\TenantContext;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(TenantContext $tenant): View
    {
        $school = $tenant->school();

        if ($school === null) {
            return view('public.home', [
                'school' => null,
                'banners' => collect(),
                'events' => collect(),
                'news' => collect(),
                'notices' => collect(),
                'staff' => collect(),
                'toppers' => collect(),
                'testimonials' => collect(),
                'galleryItems' => collect(),
                'admissionsPage' => null,
            ]);
        }

        return view('public.home', [
            'school' => $school,
            'banners' => CmsBanner::query()->where('is_active', true)->orderBy('sort_order')->take(4)->get(),
            'events' => CmsEvent::query()
                ->where('is_published', true)
                ->where('type', '!=', 'news')
                ->orderBy('event_date')
                ->take(4)
                ->get(),
            'news' => CmsEvent::query()
                ->where('is_published', true)
                ->where('type', 'news')
                ->orderByDesc('event_date')
                ->take(4)
                ->get(),
            'notices' => Notice::query()->whereNotNull('published_at')->latest('published_at')->take(4)->get(),
            'staff' => CmsStaffHighlight::query()->where('is_active', true)->orderBy('sort_order')->take(4)->get(),
            'toppers' => CmsTopper::query()->where('is_active', true)->orderByDesc('percentage')->take(6)->get(),
            'testimonials' => CmsTestimonial::query()->where('is_active', true)->latest('id')->take(5)->get(),
            'galleryItems' => CmsGalleryItem::query()->where('is_active', true)->orderBy('sort_order')->take(6)->get(),
            'admissionsPage' => CmsPage::query()->where('slug', 'admissions')->where('is_published', true)->first(),
        ]);
    }
}
