{{-- HTML shell for every Kronos Obra screen. Screens render x-layouts.mobile inside it. --}}
<!DOCTYPE html>
<html lang="pt-PT" class="dark">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
        <meta name="theme-color" content="#15181E" />
        <title>{{ isset($title) ? $title.' · Kronos' : 'Kronos' }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="h-dvh overflow-hidden bg-k-backdrop font-sans text-k-text antialiased">
        <div class="k-app relative mx-auto h-dvh w-full max-w-[480px] overflow-hidden bg-k-bg">
            {{ $slot }}

            <x-toast />
            <x-k.intro />
            <!--static-greeting-slot-->
        </div>

        @fluxScripts
    </body>
</html>
