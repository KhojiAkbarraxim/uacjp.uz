@extends('admin.layout')

@section('title', $event->exists ? 'Edit event' : 'New event')

@section('content')
    <x-admin.page-header :title="$event->exists ? 'Edit event' : 'New event'" />

    <form action="{{ $event->exists ? route('admin.events.update', $event) : route('admin.events.store') }}"
          method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @if ($event->exists) @method('PUT') @endif

        <fieldset class="admin-fieldset">
            <legend>Details</legend>
            <x-admin.locale-input name="title" label="Title" :model="$event" required />
            <x-admin.locale-input name="type" label="Type" :model="$event" required hint="e.g. Symposium, Meetup, Workshop" />
            <x-admin.locale-input name="location" label="Location" :model="$event" required />
            <div class="max-w-xs">
                <label class="admin-label" for="date">Date <span class="text-red-600">*</span></label>
                <input id="date" name="date" type="date" required class="form-input"
                       value="{{ old('date', $event->date?->format('Y-m-d')) }}">
                <p class="admin-hint">Events before today are shown as past automatically.</p>
            </div>
            @php $pickedRegions = collect(old('regions', $event->exists ? $event->regions->pluck('id')->all() : []))->map(fn ($id) => (int) $id)->all(); @endphp
            <div>
                <p class="admin-label">Regions</p>
                <p class="admin-hint">Which chapter is holding this. The event then appears on that region's page. Tick several for a joint event; leave all empty for a club-wide one.</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($regions as $region)
                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-full border px-4 py-2 text-sm transition
                                      {{ in_array($region->id, $pickedRegions, true) ? 'border-secondary bg-secondary-soft text-secondary' : 'border-line bg-white text-muted hover:border-primary/20' }}">
                            <input type="checkbox" name="regions[]" value="{{ $region->id }}" class="h-4 w-4 rounded border-line text-secondary focus:ring-secondary/30"
                                   @checked(in_array($region->id, $pickedRegions, true))>
                            {{ $region->short_name_uz ?: $region->name_uz ?: $region->name_en }}
                        </label>
                    @endforeach
                </div>
            </div>

            <x-admin.image-input name="thumbnail" label="Thumbnail (shown in lists and cards)" :current="$event->thumbnail" />
            <x-admin.gallery-input :images="$event->exists ? $event->images : []" />
        </fieldset>

        <x-admin.form-actions :cancel="route('admin.events.index')" />
    </form>
@endsection
