{{--
    Short confirmation messages ("Material adicionado", "Pedido enviado"…).
    Flux's toast is Pro-only, so this is a small Alpine component.

    - After a redirect: session()->flash('toast', '…')
    - Without leaving the page (Livewire): $this->dispatch('toast', message: '…')
--}}
<div
    x-data="{
        toasts: [],
        nextId: 0,
        add(message) {
            if (! message) return;
            const id = this.nextId++;
            this.toasts.push({ id, message, show: true });
            setTimeout(() => this.dismiss(id), 3200);
        },
        dismiss(id) {
            const toast = this.toasts.find(t => t.id === id);
            if (! toast) return;
            toast.show = false;
            setTimeout(() => this.toasts = this.toasts.filter(t => t.id !== id), 300);
        },
    }"
    x-init="add(@js(session('toast')))"
    x-on:toast.window="add($event.detail.message ?? $event.detail[0]?.message)"
    role="status"
    aria-live="polite"
    class="pointer-events-none absolute inset-x-6 top-[max(20px,env(safe-area-inset-top))] z-[60] flex flex-col items-center gap-2"
>
    <template x-for="toast in toasts" :key="toast.id">
        <button
            type="button"
            x-show="toast.show"
            x-transition:enter="transition duration-200 ease-out"
            x-transition:enter-start="-translate-y-2 opacity-0"
            x-transition:leave="transition duration-300 ease-in"
            x-transition:leave-end="opacity-0"
            x-on:click="dismiss(toast.id)"
            class="pointer-events-auto flex max-w-full items-center gap-3 rounded-2xl bg-k-mint px-5 py-4 text-left text-[15px] font-semibold text-k-bg shadow-[0_12px_32px_rgba(0,0,0,.55)]"
        >
            <svg aria-hidden="true" class="size-5 flex-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"/></svg>
            <span x-text="toast.message"></span>
        </button>
    </template>
</div>
