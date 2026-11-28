{{--
    Splash / sign-in. Phases (Alpine): form → loading (spinner, at least 1.4 s)
    → hello ("Olá, Aníbal") → navigate; the next screen then fades the same
    greeting out (x-k.intro in the layout).
--}}
<div
    x-data="{
        phase: 'form',
        error: null,
        wait(ms) { return new Promise(resolve => setTimeout(resolve, ms)) },
        async submit() {
            if (this.phase !== 'form') return;
            this.error = null;
            this.phase = 'loading';

            let result = null;
            try {
                [result] = await Promise.all([this.$wire.signIn(), this.wait(1400)]);
            } catch (e) {
                result = { error: 'Sem ligação. Tente outra vez.' };
            }

            if (! result?.url) {
                this.error = result?.error ?? 'Sem ligação. Tente outra vez.';
                this.phase = 'form';
                setTimeout(() => document.getElementById('phone')?.focus(), 320);
                return;
            }

            this.phase = 'hello';
            await this.wait(1800);
            Livewire.navigate(result.url);
        },
    }"
    class="relative flex h-full flex-col overflow-hidden"
>
    <div aria-hidden="true" class="k-splash-glow pointer-events-none absolute inset-0 transition-opacity duration-500" :class="phase === 'hello' && 'opacity-0'"></div>

    <form
        id="signin-form"
        x-on:submit.prevent="submit"
        x-show="phase === 'form'"
        x-transition:leave="transition duration-300 ease-in"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0 -translate-y-2"
        class="relative flex h-full flex-col"
        novalidate
    >
        <div class="no-scrollbar flex min-h-0 flex-1 flex-col overflow-y-auto px-6 pt-[max(72px,env(safe-area-inset-top))] pb-6">
            <div class="k-rise flex items-center gap-3.5">
                <div class="flex size-14 items-center justify-center rounded-2xl bg-k-mint text-[26px] font-bold text-k-bg" aria-hidden="true">K</div>
                <span class="text-[28px] font-bold tracking-[-0.02em]">Kronos</span>
            </div>

            <h1 class="k-rise mt-16 text-[26px] leading-[1.2] font-bold tracking-[-0.02em]" style="animation-delay: 80ms">Por favor, insira o seu número de telemóvel</h1>

            <flux:field class="k-rise mt-8" style="animation-delay: 160ms">
                <flux:label for="phone">Número de telemóvel</flux:label>
                <flux:input
                    id="phone"
                    type="tel"
                    wire:model="phone"
                    inputmode="tel"
                    autocomplete="tel"
                    enterkeyhint="go"
                    placeholder="912 345 678"
                    autofocus
                    class:input="!h-16 !text-xl !font-semibold !tracking-[0.04em]"
                    aria-describedby="phone-error"
                    x-bind:aria-invalid="error ? 'true' : 'false'"
                />
                <p id="phone-error" role="alert" x-show="error" x-text="error" x-cloak class="mt-2 text-sm font-medium text-k-danger-soft"></p>
            </flux:field>

            @if ($devTools)
                <p class="k-rise mt-4 text-sm text-k-text-3" style="animation-delay: 240ms">Versão de teste: qualquer número serve.</p>
            @endif
        </div>

        <div class="k-rise flex-none px-6 pt-4 pb-[max(28px,env(safe-area-inset-bottom))]" style="animation-delay: 240ms">
            <flux:button type="submit" class="k-btn k-btn-primary">
                <span class="inline-flex items-center gap-3">Entrar <x-k.icon name="arrow-right" :stroke="2.2" /></span>
            </flux:button>
        </div>
    </form>

    <div
        x-show="phase === 'loading'"
        x-cloak
        x-transition:leave="transition duration-300 ease-out"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0 scale-95"
        role="status"
        class="absolute inset-0 flex flex-col items-center justify-center gap-6"
    >
        <span aria-hidden="true" class="k-fade-in size-14 animate-spin rounded-full border-4 border-k-track border-t-k-mint"></span>
        <span class="k-fade-in text-[15px] text-k-text-3">A entrar…</span>
    </div>

    <div x-show="phase === 'hello'" x-cloak role="status" class="absolute inset-0 flex items-center justify-center px-6">
        <x-k.hello class="k-hello-in" style="animation-delay: 200ms" />
    </div>
</div>
