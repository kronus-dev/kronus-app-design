{{-- Short confirmation message flashed with session('toast'). Flux's toast is Pro-only. --}}
@if (session('toast'))
    <div
        x-data="{ show: true }"
        x-init="setTimeout(() => show = false, 3500)"
        x-show="show"
        x-transition.opacity.duration.300ms
        role="status"
        class="pointer-events-none absolute inset-x-6 top-[max(20px,env(safe-area-inset-top))] z-50 flex justify-center"
    >
        <div class="flex items-center gap-3 rounded-2xl bg-k-mint px-5 py-4 text-[15px] font-semibold text-k-bg shadow-[0_12px_32px_rgba(0,0,0,.55)]">
            <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"/></svg>
            {{ session('toast') }}
        </div>
    </div>
@endif
