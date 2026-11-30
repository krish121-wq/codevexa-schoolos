<x-layouts.public title="Campus Gallery" metaDescription="Explore campus facilities, events, cultural fests, and sports activities at Green Valley Public School, Lucknow.">
    <section class="py-12 text-white" style="background: linear-gradient(135deg, var(--brand-ink) 0%, var(--brand-primary-dark) 100%);">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <span class="text-xs font-extrabold uppercase tracking-wider text-amber-300">{{ $school->name }}</span>
            <h1 class="mt-2 text-3xl font-extrabold sm:text-4xl">Campus Photo Gallery</h1>
            <p class="mt-2 text-sm text-slate-200">Life, labs, sports & celebrations at {{ $school->name }}, {{ $school->city }}</p>
        </div>
    </section>

    <div
        x-data="{
            activeAlbum: 'all',
            lightboxOpen: false,
            lightboxSrc: '',
            lightboxCaption: '',
            lightboxAlbum: '',
            openLightbox(src, caption, album) {
                this.lightboxSrc = src;
                this.lightboxCaption = caption;
                this.lightboxAlbum = album;
                this.lightboxOpen = true;
            }
        }"
        x-on:keydown.escape.window="lightboxOpen = false"
        class="mx-auto max-w-7xl px-4 py-10 sm:px-6"
    >
        {{-- Album Filter Tabs --}}
        <div class="mb-8 flex flex-wrap gap-2">
            <button
                type="button"
                x-on:click="activeAlbum = 'all'"
                :class="activeAlbum === 'all' ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-card)] text-[var(--text-primary)]'"
                class="rounded-xl px-4 py-2 text-xs font-bold transition"
            >
                All Albums ({{ $items->count() }})
            </button>
            @foreach ($albums as $album)
                <button
                    type="button"
                    x-on:click="activeAlbum = '{{ $album }}'"
                    :class="activeAlbum === '{{ $album }}' ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-card)] text-[var(--text-primary)]'"
                    class="rounded-xl px-4 py-2 text-xs font-bold transition"
                >
                    {{ $album }}
                </button>
            @endforeach
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($items as $idx => $item)
                @php
                    $imgUrl = \App\Support\CmsMedia::url($item->image_path, 'images/demo/gallery-' . (($idx % 12) + 1) . '.svg');
                @endphp
                <button
                    type="button"
                    x-show="activeAlbum === 'all' || activeAlbum === '{{ $item->album }}'"
                    x-on:click="openLightbox('{{ $imgUrl }}', '{{ e($item->caption ?? $item->album) }}', '{{ e($item->album) }}')"
                    class="school-card school-card-hover group overflow-hidden text-left"
                >
                    <div class="overflow-hidden">
                        <img src="{{ $imgUrl }}" alt="{{ $item->caption ?? $item->album }}" class="h-56 w-full object-cover transition duration-300 group-hover:scale-105" loading="lazy">
                    </div>
                    <div class="p-4">
                        <x-ui.badge variant="primary">{{ $item->album }}</x-ui.badge>
                        @if ($item->caption)
                            <p class="mt-2 text-sm font-bold text-[var(--text-primary)]">{{ $item->caption }}</p>
                        @endif
                    </div>
                </button>
            @endforeach
        </div>

        {{-- Lightbox Modal --}}
        <div
            x-show="lightboxOpen"
            x-cloak
            x-transition
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4 backdrop-blur-xs"
            x-on:click.self="lightboxOpen = false"
            role="dialog"
            aria-modal="true"
            aria-label="Gallery Image Preview"
        >
            <div class="relative max-w-3xl overflow-hidden rounded-2xl bg-[var(--surface-card)] shadow-2xl">
                <button
                    type="button"
                    x-on:click="lightboxOpen = false"
                    aria-label="Close lightbox"
                    class="absolute right-3 top-3 flex h-9 w-9 items-center justify-center rounded-full bg-black/60 text-white hover:bg-black"
                >
                    &times;
                </button>
                <img :src="lightboxSrc || '{{ asset('images/demo/gallery-1.svg') }}'" :alt="lightboxCaption || 'Gallery Preview'" class="max-h-[75vh] w-full object-contain bg-slate-950">
                <div class="flex items-center justify-between gap-4 p-4">
                    <div>
                        <p class="text-sm font-bold text-[var(--text-primary)]" x-text="lightboxCaption"></p>
                        <p class="text-xs text-[var(--text-muted)]" x-text="lightboxAlbum"></p>
                    </div>
                    <button type="button" x-on:click="lightboxOpen = false" class="btn-brand rounded-xl px-4 py-2 text-xs font-bold">Close</button>
                </div>
            </div>
        </div>
    </div>
</x-layouts.public>
