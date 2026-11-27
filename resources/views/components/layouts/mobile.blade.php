{{--
    Mobile screen frame: optional pinned top bar, scrolling content, optional pinned bottom
    action area. Content scrolls underneath the pinned bars. Use as the root of a screen.

    Slots: header (pinned top), footer (pinned bottom actions), overlay (absolutely
    positioned extras such as the bottom bar or FAB).
--}}
@props([
    'contentClass' => '',
])

<div {{ $attributes->class('relative flex h-full min-h-0 flex-col') }}>
    @isset($header)
        <div {{ $header->attributes->class('k-bar-top relative z-20 flex-none pt-[env(safe-area-inset-top)]') }}>
            {{ $header }}
        </div>
    @endisset

    <main data-k-scroll class="no-scrollbar relative min-h-0 flex-1 overflow-x-hidden overflow-y-auto {{ $contentClass }}">
        {{ $slot }}
    </main>

    @isset($footer)
        <div {{ $footer->attributes->class('k-bar-bottom relative z-20 flex-none px-6 pt-4 pb-[max(28px,env(safe-area-inset-bottom))]') }}>
            {{ $footer }}
        </div>
    @endisset

    {{ $overlay ?? '' }}
</div>
