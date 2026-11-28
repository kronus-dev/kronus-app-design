<x-layouts.kronos title="Perfil">
    <x-layouts.mobile content-class="px-6 pt-8 pb-10">
        <x-slot:header class="pb-4">
            <header class="flex items-center gap-3 px-4 pt-5">
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}" wire:navigate aria-label="Voltar" class="flex size-[52px] flex-none items-center justify-center text-k-text">
                    <x-k.icon name="chevron-left" :stroke="2" />
                </a>
                <h1 class="text-xl font-semibold">Perfil</h1>
            </header>
        </x-slot:header>

        <div class="flex flex-col items-center text-center">
            <x-k.avatar :link="false" :size="88" />
            <p class="mt-5 text-2xl font-bold">{{ $currentUser->name }}</p>
            <p class="mt-1 text-[15px] text-k-text-3">{{ $currentUser->role }}</p>
            @if ($phone = \App\Support\SignInSession::formatPhone(app(\App\Support\SignInSession::class)->phone()))
                <p class="mt-1 text-[15px] text-k-text-3">{{ $phone }}</p>
            @endif
        </div>

        <div class="mt-10 rounded-[18px] border border-k-border bg-k-surface p-5 text-[15px] text-k-text-3">
            O perfil completo chega numa próxima versão.
        </div>

        <form method="POST" action="{{ route('signout') }}" class="mt-6">
            @csrf
            <flux:button type="submit" class="k-btn k-btn-outline">Terminar sessão</flux:button>
        </form>
    </x-layouts.mobile>
</x-layouts.kronos>
