@extends('admin.layout')

@section('title', $news->exists ? 'Edit article' : 'New article')

@section('content')
    <x-admin.page-header :title="$news->exists ? 'Edit article' : 'New article'" />

    <form action="{{ $news->exists ? route('admin.news.update', $news) : route('admin.news.store') }}"
          method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @if ($news->exists) @method('PUT') @endif

        <fieldset class="admin-fieldset">
            <legend>Article</legend>
            <x-admin.locale-input name="title" label="Title" :model="$news" required />
            <x-admin.locale-input name="type" label="Category" :model="$news" hint="e.g. Event, Announcement, Research" />
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="admin-label" for="date">Date <span class="text-red-600">*</span></label>
                    <input id="date" name="date" type="date" required class="form-input"
                           value="{{ old('date', $news->date?->format('Y-m-d')) }}">
                </div>
                <div>
                    <label class="admin-label" for="slug">URL slug</label>
                    <input id="slug" name="slug" type="text" class="form-input" value="{{ old('slug', $news->slug) }}">
                    <p class="admin-hint">Page address: /news/<b>slug</b>. Leave empty to generate from the Uzbek title.</p>
                </div>
            </div>
            <x-admin.locale-input name="summary" label="Summary" :model="$news" textarea :rows="3" hint="Short text shown on the home page card." />
            <x-admin.locale-input name="body" label="Full text" :model="$news" textarea :rows="10" hint="Shown on the article page. Separate paragraphs with an empty line." />
            @php $pickedRegions = collect(old('regions', $news->exists ? $news->regions->pluck('id')->all() : []))->map(fn ($id) => (int) $id)->all(); @endphp
            <div>
                <p class="admin-label">Regions</p>
                <p class="admin-hint">Which chapter this belongs to. The article then appears on that region's page. Tick several for a joint meeting; leave all empty for club-wide news.</p>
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

            <x-admin.image-input name="thumbnail" label="Thumbnail (shown in lists and cards)" :current="$news->thumbnail" />
            <x-admin.gallery-input :images="$news->exists ? $news->images : []" />
        </fieldset>

        <x-admin.form-actions :cancel="route('admin.news.index')" />
    </form>
@endsection
