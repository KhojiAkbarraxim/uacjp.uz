<footer class="border-t border-white/10 bg-[#001E40] text-white">
    <div class="mx-auto max-w-7xl px-6 py-12 lg:px-8">
        <div class="grid grid-cols-1 gap-10 md:grid-cols-2 lg:grid-cols-4">
            <div class="space-y-4">
                <div class="flex items-start gap-4">
                    <img
                        src="{{ asset('images/uac-japan-logo-footer.webp') }}"
                        width="320"
                        height="320"
                        alt="UAC Japan footer logo"
                        class="h-16 w-auto shrink-0 sm:h-20"
                        loading="lazy"
                        decoding="async"
                    >
                    <div class="space-y-2 pt-1">
                        <p class="text-lg font-semibold text-white">UAC Japan</p>
                        <x-i18n :text="ui('footer.academic_network')" tag="p" class="text-xs font-semibold uppercase tracking-[0.22em] text-white/80" />
                    </div>
                </div>
                <x-i18n :text="ui('footer.tagline')" tag="p" class="max-w-sm text-sm leading-6 text-white/70" />
                <p class="text-sm text-white/70">{{ $site['domain'] }}</p>
            </div>

            <div>
                <x-i18n :text="ui('footer.navigation_heading')" tag="h2" class="mb-4 text-xs font-semibold uppercase tracking-[0.24em] text-white/80" />
                <div class="space-y-2.5">
                    @foreach ($navigation as $item)
                        <x-i18n :text="$item['label']" tag="a" href="{{ route($item['route']) }}" class="block text-sm leading-6 text-white/70 transition-colors duration-200 hover:text-white" />
                    @endforeach
                </div>
            </div>

            <div>
                <x-i18n :text="ui('footer.contact_heading')" tag="h2" class="mb-4 text-xs font-semibold uppercase tracking-[0.24em] text-white/80" />
                <div class="space-y-2.5 text-sm leading-6 text-white/70">
                    @php $contactEmail = \App\Support\Content::contactEmail(); @endphp
                    <a href="mailto:{{ $contactEmail }}" class="block transition-colors duration-200 hover:text-white">
                        {{ $contactEmail }}
                    </a>
                    <x-i18n :text="ui('footer.regional_contacts')" tag="a" href="{{ route('contact') }}" class="block transition-colors duration-200 hover:text-[#a3f69c]" />
                    <x-i18n :text="ui('footer.response_note')" tag="p" />
                </div>
            </div>

            @php($socials = \App\Support\Content::socials())
            @if ($socials)
            <div>
                <x-i18n :text="ui('footer.community_heading')" tag="h2" class="mb-4 text-xs font-semibold uppercase tracking-[0.24em] text-white/80" />
                <div class="space-y-3">
                    @foreach ($socials as $social)
                        <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-3 text-sm leading-6 text-white/70 transition-colors duration-200 hover:text-[#a3f69c]">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-white/15 bg-white/5 text-white/80 transition-colors duration-200 hover:bg-white/10">
                                <x-social-icon :platform="$social['platform'] ?? ''" :label="$social['label']" class="h-4 w-4" />
                            </span>
                            <span>{{ $social['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>

    <div class="border-t border-white/10">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-6 py-5 text-sm text-white/70 sm:flex-row sm:items-center sm:justify-between lg:px-8">
            <x-i18n :text="ui('footer.copyright')" tag="p" />
        </div>
    </div>
</footer>
