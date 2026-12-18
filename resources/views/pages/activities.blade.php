@extends('layouts.app')

@section('content')
    <section class="section-shell">
        <div class="container-shell">
            <x-section-title
                :eyebrow="ui('pages.activities.hero_eyebrow')"
                :title="ui('pages.activities.hero_title')"
                :description="ui('pages.activities.hero_description')"
                align="center"
            />
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════
         YILLIK TADBIRLAR KALENDARI
    ═══════════════════════════════════════════════════ --}}
    <section class="section-shell pt-0">
        <div class="container-shell space-y-8">
            <x-section-title
                :eyebrow="ui('pages.activities.calendar_eyebrow')"
                :title="ui('pages.activities.calendar_title')"
            />

            @php
                // Upcoming first (soonest to furthest), then past meetings newest to oldest.
                [$past, $upcoming] = collect(\App\Support\Content::events())
                    ->partition(fn (array $event) => \Carbon\Carbon::parse($event['date'])->isPast());
                $events = $upcoming->sortBy('date')
                    ->concat($past->sortByDesc('date'))
                    ->values();
            @endphp

            <div class="space-y-3">
                @foreach ($events as $event)
                    <x-event-row :event="$event" />
                @endforeach
            </div>
        </div>
    </section>

    <x-cta
        :title="ui('pages.activities.cta_title')"
        :description="ui('pages.activities.cta_description')"
        :primary-label="ui('pages.activities.cta_primary')"
        primary-href="{{ route('contact') }}"
        :secondary-label="ui('pages.activities.cta_secondary')"
        secondary-href="{{ route('join') }}"
    />
@endsection

