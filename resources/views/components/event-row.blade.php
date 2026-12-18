@props(['event'])

{{-- One calendar entry. Shared by the Activities page and the region pages so
     an event looks the same wherever it is listed. --}}
@php
    $locale = app()->getLocale();
    $date = \Carbon\Carbon::parse($event['date']);
    $isPast = $date->isPast();
    $pick = fn ($value) => is_array($value) ? ($value[$locale] ?? $value['en'] ?? reset($value)) : $value;
    $title = $pick($event['title']);
    $location = $pick($event['location']);
    $type = $pick($event['type']);
@endphp

<div class="flex items-center gap-5 rounded-2xl border p-5 transition duration-300
    {{ $isPast
        ? 'border-line/60 bg-white/40 opacity-60'
        : 'border-secondary/20 bg-secondary-soft hover:-translate-y-0.5 hover:shadow-paper' }}">
    <div class="flex w-16 shrink-0 flex-col items-center justify-center rounded-xl
        {{ $isPast ? 'bg-slate-100 text-slate-400' : 'bg-primary text-white' }}
        py-3 text-center">
        <span class="text-xs font-semibold uppercase tracking-widest">{{ $date->format('M') }}</span>
        <span class="text-2xl font-bold leading-none">{{ $date->format('d') }}</span>
        <span class="text-xs opacity-70">{{ $date->format('Y') }}</span>
    </div>

    @if (! empty($event['thumbnail']))
        <img src="{{ asset($event['thumbnail']) }}" alt="{{ $title }}" loading="lazy"
             class="hidden h-16 w-20 shrink-0 rounded-xl object-cover sm:block">
    @endif

    <div class="min-w-0 flex-1">
        <div class="mb-1 flex flex-wrap items-center gap-2">
            <span class="{{ $isPast ? 'chip' : 'eyebrow' }}">{{ $type }}</span>
            @unless ($isPast)
                <span class="inline-flex items-center gap-1 rounded-full bg-secondary/10 px-2 py-0.5 text-xs font-semibold text-secondary">
                    <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-secondary"></span>
                    <x-i18n :text="ui('pages.activities.upcoming_label')" />
                </span>
            @endunless
        </div>
        <p class="truncate font-semibold text-primary">{{ $title }}</p>
        <p class="mt-0.5 flex items-center gap-1.5 text-sm text-muted">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"><path fill-rule="evenodd" d="m7.539 14.841.003.003.002.002a.755.755 0 0 0 .912 0l.002-.002.003-.003.012-.009a5.57 5.57 0 0 0 .19-.153 15.588 15.588 0 0 0 2.046-2.082c1.101-1.362 2.291-3.342 2.291-5.597A5 5 0 0 0 3 7c0 2.255 1.19 4.235 2.292 5.597a15.591 15.591 0 0 0 2.046 2.082 8.916 8.916 0 0 0 .189.153l.012.01ZM8 8.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z" clip-rule="evenodd" /></svg>
            {{ $location }}
        </p>
    </div>

    <div class="hidden shrink-0 text-right sm:block">
        @if ($isPast)
            <span class="chip"><x-i18n :text="ui('pages.activities.past_label')" /></span>
        @else
            <p class="text-xs text-muted"><x-i18n :text="ui('pages.activities.days_away_prefix')" /></p>
            <p class="text-xl font-bold text-secondary">{{ (int) ceil(\Carbon\Carbon::now()->diffInDays($date)) }}</p>
            <p class="text-xs text-muted"><x-i18n :text="ui('pages.activities.days_label')" /></p>
        @endif
    </div>
</div>

@if (! empty($event['images']))
    <div class="-mt-1 flex flex-wrap gap-2 pl-[4.75rem]">
        @foreach ($event['images'] as $image)
            <a href="{{ asset($image) }}" target="_blank" rel="noopener noreferrer" class="block h-14 w-14 shrink-0 overflow-hidden rounded-lg border border-line">
                <img src="{{ asset($image) }}" alt="" loading="lazy" class="h-full w-full object-cover">
            </a>
        @endforeach
    </div>
@endif
