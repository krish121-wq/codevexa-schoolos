@props(['lines' => 3])

<div {{ $attributes->merge(['class' => 'space-y-3']) }}>
    @for ($i = 0; $i < $lines; $i++)
        <div class="skeleton-shimmer h-4 rounded-lg {{ $i === $lines - 1 ? 'w-2/3' : 'w-full' }}"></div>
    @endfor
</div>

