{{--
    Right after sign-in: covers the first screen with the same "Olá, Aníbal" the
    splash ended on, then fades out to reveal it. Removed once done.
--}}
@if (session(\App\Support\SignInSession::INTRO))
    <div
        x-data
        x-init="setTimeout(() => $el.remove(), 1400)"
        aria-hidden="true"
        class="k-intro pointer-events-none absolute inset-0 z-[80] flex items-center justify-center bg-k-bg px-6"
    >
        <x-k.hello />
    </div>
@endif
