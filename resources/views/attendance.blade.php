<x-layouts.kronos title="Assiduidade">
    <x-layouts.mobile content-class="px-6 pt-[max(24px,env(safe-area-inset-top))] pb-[200px]">
        <header class="flex items-center justify-between">
            <h1 class="text-2xl font-bold tracking-[-0.02em]">Assiduidade</h1>
            <x-k.avatar />
        </header>

        <section class="mt-16 flex flex-col items-center text-center">
            <div class="flex size-16 items-center justify-center rounded-2xl bg-k-sand text-k-bg">
                <x-k.icon name="calendar-check" :size="28" :stroke="1.8" />
            </div>
            <h2 class="mt-6 text-xl font-semibold">Em breve</h2>
            <p class="mt-2 max-w-[280px] text-[15px] text-k-text-3">
                Aqui vai poder registar as presenças da equipa na obra.
            </p>
        </section>

        <x-slot:overlay>
            <x-k.bottom-nav active="assiduidade" />
        </x-slot:overlay>
    </x-layouts.mobile>
</x-layouts.kronos>
