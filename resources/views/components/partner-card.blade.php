@props(['partner'])

{{-- Handles both kinds of entry: an organization with a logo file, and one
     whose logo the client has not sent yet, where the name carries the card. --}}
<article class="academic-card flex h-full flex-col gap-5 p-6">
    @if (! empty($partner['logo']))
        <div class="flex h-28 items-center justify-center rounded-[1rem] border border-line/60 bg-white px-5 py-4">
            <x-i18n
                :text="$partner['name']"
                tag="img"
                target="alt"
                src="{{ asset($partner['logo']) }}"
                loading="lazy"
                decoding="async"
                class="max-h-full max-w-full w-auto object-contain"
            />
        </div>
    @endif

    <x-i18n :text="$partner['type']" tag="span" class="eyebrow" />

    <div>
        <x-i18n :text="$partner['name']" tag="h3" class="text-xl leading-snug" />
        <x-i18n :text="$partner['description']" tag="p" class="mt-3 text-sm leading-7 text-muted" />
    </div>
</article>
