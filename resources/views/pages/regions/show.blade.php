@extends('layouts.app')

@section('content')
    <section class="section-shell pt-0">
        <div class="container-shell">
            <div class="relative overflow-hidden rounded-[1.75rem]">
                <img
                    src="{{ asset($region['hero_image']) }}"
                    width="512"
                    height="512"
                    alt="{{ $region['name']['en'] }} hero image"
                    class="h-[26rem] w-full object-cover sm:h-[32rem]"
                    fetchpriority="high"
                    decoding="async"
                >
                <div class="absolute inset-0 bg-gradient-to-t from-primary via-primary/50 to-transparent"></div>
                <div class="absolute inset-x-0 bottom-0 p-8 text-white sm:p-12">
                    <x-i18n :text="$region['status']" tag="span" class="eyebrow border-white/20 bg-white/10 text-white" />
                    <x-i18n :text="$region['name']" tag="h1" class="mt-5 text-4xl text-white sm:text-5xl" />
                    <x-i18n :text="$region['summary']" tag="p" class="mt-4 max-w-2xl text-lg leading-8 text-white/80" />
                </div>
            </div>
        </div>
    </section>

    <section class="section-shell">
        <div class="container-shell grid gap-6 lg:grid-cols-[1.1fr,0.9fr]">
            <div class="academic-card border-l-4 border-secondary p-8">
                <x-i18n :text="ui('pages.regions_show.about_chapter_heading')" tag="h2" class="text-3xl" />
                <x-i18n :text="$region['about']" tag="p" class="mt-4 text-base leading-8 text-muted" />
            </div>

            <div class="academic-card p-8">
                <x-i18n :text="ui('pages.regions_show.regional_contact_heading')" tag="h2" class="text-3xl" />
                <div class="mt-5 space-y-3 text-base leading-8 text-muted">
                    <p><x-i18n :text="ui('common.coverage')" tag="span" class="font-semibold text-primary" /> <x-i18n :text="$region['locations']" /></p>
                    <p><x-i18n :text="ui('common.email_label')" tag="span" class="font-semibold text-primary" /> {{ $region['contact']['email'] }}</p>
                    <p><x-i18n :text="ui('common.phone_label')" tag="span" class="font-semibold text-primary" /> {{ $region['contact']['phone'] }}</p>
                    <p><x-i18n :text="ui('common.city_base_label')" tag="span" class="font-semibold text-primary" /> <x-i18n :text="$region['contact']['city']" /></p>
                </div>
            </div>
        </div>
    </section>

    <section class="section-shell bg-white/45">
        <div class="container-shell grid gap-10 lg:grid-cols-[0.8fr,1.2fr]">
            <x-section-title
                :eyebrow="ui('pages.regions_show.universities_eyebrow')"
                :title="ui('pages.regions_show.universities_title')"
                :description="ui('pages.regions_show.universities_description')"
            />

            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($region['universities'] as $university)
                    <div class="academic-card flex items-center gap-4 p-5">
                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-primary/10 text-primary">U</div>
                        <div>
                            <x-i18n :text="$university" tag="h3" class="text-xl" />
                            <x-i18n :text="ui('common.university_representation')" tag="p" class="text-sm text-muted" />
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- What actually happened in this chapter. Each entry is the same card the
         news index uses, so it links to the same article page; the rail and the
         year headings are the only thing this section adds. --}}
    <section class="section-shell" id="tadbirlar">
        <div class="container-shell space-y-8">
            @php
                // An article and a calendar entry for the same meeting would read
                // as two events, so a calendar entry whose date an article already
                // covers is dropped and the richer, linkable article kept.
                $coveredDays = collect($regionNews)
                    ->map(fn ($a) => $a['year'] ? \Carbon\Carbon::parse($a['date']['en'] ?? null)->toDateString() : null)
                    ->filter()->all();

                $calendar = collect($regionEvents)->map(fn ($e) => $e + ['kind' => 'event'])
                    ->reject(fn ($e) => in_array(\Carbon\Carbon::parse($e['date'])->toDateString(), $coveredDays, true));

                [$upcoming, $pastEvents] = $calendar->partition(fn ($e) => \Carbon\Carbon::parse($e['date'])->isFuture());

                $timeline = collect($regionNews)->map(fn ($a) => $a + ['kind' => 'article'])
                    ->concat($pastEvents)
                    ->sortByDesc(fn ($i) => $i['kind'] === 'article'
                        ? (\Carbon\Carbon::parse($i['date']['en'] ?? '1970-01-01')->timestamp)
                        : \Carbon\Carbon::parse($i['date'])->timestamp)
                    ->values();

                $byYear = $timeline->groupBy(fn ($i) => $i['kind'] === 'article'
                    ? $i['year']
                    : (int) \Carbon\Carbon::parse($i['date'])->year);
            @endphp

            <div class="flex flex-wrap items-end justify-between gap-6">
                <div class="max-w-2xl">
                    <x-i18n :text="ui('pages.regions_show.events_eyebrow')" tag="span" class="eyebrow" />
                    <x-i18n :text="ui('pages.regions_show.events_title')" tag="h2" class="mt-4 text-3xl sm:text-4xl" />
                    <x-i18n :text="ui('pages.regions_show.events_description')" tag="p" class="mt-3 text-base leading-8 text-muted" />
                </div>

                @if ($timeline->isNotEmpty() || $upcoming->isNotEmpty())
                    <div class="flex items-end gap-8">
                        <div>
                            <p class="font-display text-4xl text-primary">{{ $timeline->count() + $upcoming->count() }}</p>
                            <x-i18n :text="ui('pages.regions_show.events_stat_total')" tag="p" class="mt-1 text-xs uppercase tracking-[0.2em] text-muted" />
                        </div>
                        @php $years = $byYear->keys()->filter(); @endphp
                        @if ($years->count() > 1)
                            <div>
                                <p class="font-display text-4xl text-primary">{{ $years->min() }}&ndash;{{ $years->max() }}</p>
                                <x-i18n :text="ui('pages.regions_show.events_stat_span')" tag="p" class="mt-1 text-xs uppercase tracking-[0.2em] text-muted" />
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            @if ($upcoming->isNotEmpty())
                <div class="space-y-3">
                    <x-i18n :text="ui('pages.regions_show.events_upcoming_heading')" tag="h3" class="text-xl" />
                    @foreach ($upcoming->sortBy('date') as $event)
                        <x-event-row :event="$event" />
                    @endforeach
                </div>
            @endif

            @forelse ($byYear as $year => $items)
                <div class="relative pl-8 sm:pl-12">
                    <span class="absolute left-[7px] top-3 bottom-0 w-px bg-gradient-to-b from-secondary via-line to-transparent sm:left-[11px]" aria-hidden="true"></span>

                    <div class="relative mb-5">
                        <span class="absolute -left-8 top-1 flex h-4 w-4 items-center justify-center rounded-full border-2 border-secondary bg-surface sm:-left-12" aria-hidden="true"></span>
                        <p class="font-display text-2xl text-primary">{{ $year }}</p>
                    </div>

                    <div class="space-y-5">
                        @foreach ($items as $item)
                            <div class="relative">
                                <span class="absolute -left-8 top-8 h-2.5 w-2.5 rounded-full bg-line sm:-left-12 sm:top-10" aria-hidden="true"></span>
                                @if ($item['kind'] === 'article')
                                    <x-news-card :news="$item" />
                                @else
                                    <x-event-row :event="$item" />
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                @if ($upcoming->isEmpty())
                    {{-- An honest empty state: no chapter gets invented activity. --}}
                    <div class="academic-card border-dashed p-10 text-center">
                        <x-i18n :text="ui('pages.regions_show.events_empty_title')" tag="h3" class="text-2xl" />
                        <x-i18n :text="ui('pages.regions_show.events_empty_body')" tag="p" class="mx-auto mt-3 max-w-xl text-sm leading-7 text-muted" />
                        <x-i18n :text="ui('pages.regions_show.events_empty_cta')" tag="a" href="{{ route('contact') }}" class="btn-primary mt-6" />
                    </div>
                @endif
            @endforelse
        </div>
    </section>

    <section class="section-shell bg-white/45">
        <div class="container-shell">
            <div class="grid gap-10 lg:grid-cols-[0.8fr,1.2fr]">
                <x-section-title
                    :eyebrow="ui('pages.regions_show.leadership_eyebrow')"
                    :title="ui('pages.regions_show.leadership_title')"
                    :description="ui('pages.regions_show.leadership_description')"
                />

                <div class="grid gap-5 sm:grid-cols-2">
                    @foreach ($region['secretaries'] as $leader)
                        <x-member-card :member="$leader" compact />
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="section-shell">
        <div class="container-shell">
            <div class="academic-card mx-auto max-w-3xl p-8">
                <x-i18n :text="ui('pages.regions_show.plans_heading')" tag="h2" class="text-3xl" />
                <ul class="mt-5 space-y-4 text-base leading-8 text-muted">
                    @foreach ($region['plans'] as $plan)
                        <li class="flex gap-3">
                            <span class="mt-2 h-2 w-2 rounded-full bg-accent"></span>
                            <x-i18n :text="$plan" />
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>
@endsection
