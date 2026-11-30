<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--text-primary)]">Public Website CMS</h1>
        <p class="text-sm text-[var(--text-muted)]">Edit white-label school website pages, hero banners, gallery, toppers, faculty profiles &amp; testimonials.</p>
    </div>

    <div class="flex flex-wrap gap-2 border-b border-[var(--surface-border)] pb-3">
        @foreach (['pages' => 'Pages & SEO', 'banners' => 'Hero Banners', 'gallery' => 'Photo Gallery', 'events' => 'Events & News', 'highlights' => 'Faculty, Toppers & Reviews', 'contacts' => 'Contact Inbox'] as $k => $l)
            <button type="button" wire:click="$set('tab', '{{ $k }}')" class="min-h-[40px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === $k ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-card)] text-[var(--text-primary)]' }}">{{ $l }}</button>
        @endforeach
    </div>

    @if ($tab === 'pages')
        <x-ui.card title="Edit Public Page Content & SEO">
            <div class="mb-4 flex flex-wrap gap-2">
                @foreach (['about' => 'About Us', 'academics' => 'Academics', 'facilities' => 'Facilities', 'admissions' => 'Admissions', 'privacy-policy' => 'Privacy Policy', 'terms' => 'Terms'] as $slug => $label)
                    <x-ui.button size="sm" :variant="$pageSlug === $slug ? 'primary' : 'secondary'" wire:click="loadPage('{{ $slug }}')">{{ $label }}</x-ui.button>
                @endforeach
            </div>
            <form wire:submit="savePage" class="space-y-4">
                <x-ui.input label="Page Title" name="pageTitle" wire:model="pageTitle" required />
                <div>
                    <label class="mb-1.5 block text-xs font-semibold">Page Body Content</label>
                    <textarea wire:model="pageBody" rows="6" required class="w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] p-3 text-sm"></textarea>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input label="SEO Meta Title" name="metaTitle" wire:model="metaTitle" />
                    <x-ui.input label="SEO Meta Description" name="metaDescription" wire:model="metaDescription" />
                </div>
                <x-ui.button type="submit">Publish Page</x-ui.button>
            </form>
        </x-ui.card>
    @elseif ($tab === 'banners')
        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Add Hero Banner" class="lg:col-span-5">
                <form wire:submit="addBanner" class="space-y-3">
                    <x-ui.input label="Headline" name="bannerTitle" wire:model="bannerTitle" required />
                    <x-ui.input label="Subtitle" name="bannerSubtitle" wire:model="bannerSubtitle" />
                    <x-ui.input label="CTA Button Label" name="bannerCtaText" wire:model="bannerCtaText" />
                    <x-ui.input label="CTA URL" name="bannerCtaUrl" wire:model="bannerCtaUrl" />
                    <input type="file" wire:model="bannerImage" accept="image/*" class="text-xs">
                    <x-ui.button type="submit">Save Banner</x-ui.button>
                </form>
            </x-ui.card>
            <x-ui.card title="Active Hero Banners" class="lg:col-span-7">
                <div class="space-y-3">
                    @foreach ($banners as $b)
                        <div class="flex items-center justify-between rounded-xl border border-[var(--surface-border)] p-4">
                            <div>
                                <p class="text-sm font-bold">{{ $b->title }}</p>
                                <p class="text-xs text-[var(--text-muted)]">{{ $b->subtitle }}</p>
                            </div>
                            <x-ui.button size="sm" variant="danger" wire:click="deleteItem('banner', {{ $b->id }})">Delete</x-ui.button>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    @elseif ($tab === 'gallery')
        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Upload Gallery Photo" class="lg:col-span-4">
                <form wire:submit="addGalleryItem" class="space-y-3">
                    <x-ui.input label="Album Name" name="galleryAlbum" wire:model="galleryAlbum" required />
                    <x-ui.input label="Caption" name="galleryCaption" wire:model="galleryCaption" />
                    <input type="file" wire:model="galleryImage" accept="image/*" required class="text-xs">
                    <x-ui.button type="submit">Upload Photo</x-ui.button>
                </form>
            </x-ui.card>
            <x-ui.card title="Gallery Items" class="lg:col-span-8">
                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach ($gallery as $g)
                        <div class="rounded-xl border border-[var(--surface-border)] p-2.5 text-xs">
                            <img src="{{ route('files.public-asset', ['file' => $g->image_path]) }}" class="h-28 w-full rounded-lg object-cover">
                            <p class="mt-2 font-semibold">{{ $g->album }}</p>
                            <x-ui.button size="sm" variant="ghost" wire:click="deleteItem('gallery', {{ $g->id }})">Remove</x-ui.button>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    @elseif ($tab === 'events')
        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Publish Event / Holiday" class="lg:col-span-4">
                <form wire:submit="addEvent" class="space-y-3">
                    <x-ui.input label="Title" name="eventTitle" wire:model="eventTitle" required />
                    <x-ui.input label="Date" name="eventDate" type="date" wire:model="eventDate" required />
                    <x-ui.input label="Venue" name="eventVenue" wire:model="eventVenue" />
                    <select wire:model="eventType" class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] px-3 text-sm">
                        <option value="event">Event</option>
                        <option value="news">News</option>
                        <option value="holiday">Holiday</option>
                    </select>
                    <textarea wire:model="eventDesc" rows="3" placeholder="Details..." class="w-full rounded-xl border border-[var(--surface-border)] p-2.5 text-xs"></textarea>
                    <x-ui.button type="submit">Publish</x-ui.button>
                </form>
            </x-ui.card>
            <x-ui.card title="Events &amp; Holidays" class="lg:col-span-8">
                <div class="space-y-2.5 text-xs">
                    @foreach ($events as $ev)
                        <div class="flex items-center justify-between rounded-xl border border-[var(--surface-border)] p-3.5">
                            <div>
                                <p class="font-bold">{{ $ev->title }} <x-ui.badge variant="primary">{{ ucfirst($ev->type) }}</x-ui.badge></p>
                                <p class="text-[var(--text-muted)]">{{ $ev->event_date->format('d M Y') }} &bull; {{ $ev->venue }}</p>
                            </div>
                            <x-ui.button size="sm" variant="danger" wire:click="deleteItem('event', {{ $ev->id }})">Delete</x-ui.button>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    @elseif ($tab === 'highlights')
        <div class="grid gap-6 lg:grid-cols-3">
            <x-ui.card title="Faculty Highlights">
                <form wire:submit="addStaffHighlight" class="mb-4 space-y-2.5">
                    <x-ui.input label="Name" name="staffName" wire:model="staffName" required />
                    <x-ui.input label="Designation" name="staffDesignation" wire:model="staffDesignation" required />
                    <x-ui.input label="Bio" name="staffBio" wire:model="staffBio" />
                    <x-ui.button type="submit" size="sm">Add Faculty</x-ui.button>
                </form>
                <div class="space-y-2 text-xs">
                    @foreach ($staffHighlights as $s)
                        <div class="flex items-center justify-between rounded-lg border border-[var(--surface-border)] p-2.5">
                            <span><strong>{{ $s->name }}</strong> ({{ $s->designation }})</span>
                            <button type="button" wire:click="deleteItem('staff', {{ $s->id }})" class="text-red-600">&times;</button>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card title="Board Toppers">
                <form wire:submit="addTopper" class="mb-4 space-y-2.5">
                    <x-ui.input label="Student Name" name="topperName" wire:model="topperName" required />
                    <x-ui.input label="Class" name="topperClass" wire:model="topperClass" required />
                    <x-ui.input label="Percentage" name="topperPercentage" wire:model="topperPercentage" required />
                    <x-ui.input label="Rank Label" name="topperRank" wire:model="topperRank" />
                    <x-ui.button type="submit" size="sm">Add Topper</x-ui.button>
                </form>
                <div class="space-y-2 text-xs">
                    @foreach ($toppers as $t)
                        <div class="flex items-center justify-between rounded-lg border border-[var(--surface-border)] p-2.5">
                            <span><strong>{{ $t->student_name }}</strong> ({{ $t->percentage }}%)</span>
                            <button type="button" wire:click="deleteItem('topper', {{ $t->id }})" class="text-red-600">&times;</button>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card title="Testimonials">
                <form wire:submit="addTestimonial" class="mb-4 space-y-2.5">
                    <x-ui.input label="Author Name" name="testAuthor" wire:model="testAuthor" required />
                    <x-ui.input label="Role (e.g. Parent of Class 6)" name="testRole" wire:model="testRole" required />
                    <textarea wire:model="testContent" rows="2" placeholder="Quote..." class="w-full rounded-xl border border-[var(--surface-border)] p-2 text-xs"></textarea>
                    <x-ui.button type="submit" size="sm">Add Review</x-ui.button>
                </form>
                <div class="space-y-2 text-xs">
                    @foreach ($testimonials as $tm)
                        <div class="flex items-center justify-between rounded-lg border border-[var(--surface-border)] p-2.5">
                            <span class="truncate"><strong>{{ $tm->author_name }}</strong>: {{ $tm->content }}</span>
                            <button type="button" wire:click="deleteItem('testimonial', {{ $tm->id }})" class="text-red-600">&times;</button>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    @else
        <x-ui.card title="Website Contact Form Submissions">
            <div class="space-y-3 text-xs">
                @forelse ($contacts as $c)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[var(--surface-border)] p-4">
                        <div>
                            <p class="font-bold text-sm text-[var(--text-primary)]">{{ $c->name }} &bull; {{ $c->subject }}</p>
                            <p class="text-[var(--text-muted)]">Phone: {{ $c->phone ?? '-' }} &bull; {{ $c->created_at?->diffForHumans() }}</p>
                            <p class="mt-1">{{ $c->message }}</p>
                        </div>
                        @if (! $c->is_read)
                            <x-ui.button size="sm" variant="secondary" wire:click="markContactRead({{ $c->id }})">Mark Read</x-ui.button>
                        @else
                            <x-ui.badge variant="success">Read</x-ui.badge>
                        @endif
                    </div>
                @empty
                    <x-ui.empty-state title="No contact form submissions yet" />
                @endforelse
            </div>
        </x-ui.card>
    @endif
</div>

