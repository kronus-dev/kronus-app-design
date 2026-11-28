{{--
    Right after sign-in: covers the first screen with the same "Olá, Aníbal" the
    splash ended on; the greeting drifts up and fades while the cover dissolves
    and the screen settles in underneath (see .k-intro in app.css).
--}}
@if (app(\App\Support\SignInSession::class)->takeIntro())
    <div
        x-data
        x-init="setTimeout(() => $el.remove(), 1800)"
        aria-hidden="true"
        class="k-intro pointer-events-none absolute inset-0 z-[80] flex items-center justify-center bg-k-bg px-6"
    >
        <x-k.hello />
    </div>
@endif
