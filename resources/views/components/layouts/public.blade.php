@props(['title' => 'Kendex', 'description' => null])
<!DOCTYPE html>
<html lang="es">
<head>
    {{-- Portal interno: no debe aparecer en buscadores. --}}
    <x-seo :title="$title === 'Kendex' ? 'Kendex · Portal de gastos de SOLOCAR' : $title . ' · Kendex'"
           :description="$description ?? 'Portal interno de SOLOCAR para solicitar, aprobar y auditar gastos operativos.'"
           :noindex="true" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-paper text-ink antialiased">
    <a href="#main" class="skip">Saltar al contenido</a>

    <header class="border-b border-line bg-white">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-3">
            <a href="{{ route('home') }}" class="flex items-center gap-3" aria-label="Kendex, portal de SOLOCAR">
                <span class="grid size-8 place-items-center rounded-md bg-harbor font-serif text-lg font-semibold text-white" aria-hidden="true">K</span>
                <span class="font-serif text-xl font-semibold text-ink">Kendex</span>
                <span class="hidden border-l border-line pl-3 text-sm font-semibold tracking-wide text-muted sm:inline">SOLOCAR</span>
            </a>
            {{-- Inicio y acceso ya tienen su propia acción principal; aquí se repetiría. --}}
            @unless (request()->routeIs('home', 'login', 'password.*'))
                <nav aria-label="Principal" class="flex items-center gap-2">
                    @auth
                        <a href="{{ route('dashboard') }}" class="kx-btn">Ir al panel</a>
                    @else
                        <a href="{{ route('login') }}" class="kx-btn">Iniciar sesión</a>
                    @endauth
                </nav>
            @endunless
        </div>
    </header>

    <main id="main">{{ $slot }}</main>

    <footer class="mt-16 border-t border-line bg-white">
        <div class="mx-auto flex max-w-5xl flex-col gap-3 px-4 py-6 text-sm text-muted sm:flex-row sm:items-center sm:justify-between">
            <p>© {{ now()->year }} {{ config('kendex.company.name') }} · Sistema de uso interno</p>
            <nav aria-label="Legal" class="flex flex-wrap gap-4">
                <a class="kx-link" href="{{ route('privacy') }}">Política de privacidad</a>
                <a class="kx-link" href="{{ route('terms') }}">Términos y condiciones</a>
            </nav>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
