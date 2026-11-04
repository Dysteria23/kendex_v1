<x-layouts.public title="Kendex"
    description="Portal interno de SOLOCAR para solicitar, aprobar y auditar gastos operativos con control presupuestario.">

    <section class="border-b border-line bg-white">
        <div class="mx-auto grid max-w-5xl gap-12 px-4 py-16 lg:grid-cols-2 lg:items-center">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-harbor">Acceso corporativo</p>
                <h1 class="mt-3 font-serif text-4xl font-semibold leading-tight tracking-tight text-ink sm:text-5xl">
                    Portal de Gestión de Gastos y Control Presupuestario
                </h1>
                <p class="mt-5 max-w-prose text-lg text-muted">
                    Sistema interno para la solicitud, aprobación y auditoría de gastos operativos de SOLOCAR.
                </p>
                <div class="mt-8">
                    @auth
                        <a href="{{ route('dashboard') }}" class="kx-btn">Ir al panel</a>
                    @else
                        <a href="{{ route('login') }}" class="kx-btn">Iniciar sesión</a>
                    @endauth
                </div>
                <p class="kx-hint mt-5">Acceso exclusivo para personal autorizado. Si necesitas una cuenta, solicítala al administrador del sistema.</p>
            </div>

            @if (config('kendex.home_preview'))
                <figure class="kx-card" aria-labelledby="preview-cap">
                    <figcaption id="preview-cap" class="kx-h2">Presupuesto departamental</figcaption>
                    <p class="kx-hint">Vista ilustrativa con datos de ejemplo.</p>
                    <ul class="mt-5 space-y-5">
                        @foreach ([['Operaciones y Logística', 62, 'bg-harbor'], ['Ventas', 87, 'bg-amber-600'], ['Almacén', 96, 'bg-red-700']] as [$name, $pct, $color])
                            <li>
                                <div class="flex justify-between text-sm"><span>{{ $name }}</span><span class="font-semibold tabular-nums">{{ $pct }} %</span></div>
                                <div class="mt-1 h-3 rounded-full bg-slate-200" role="img" aria-label="{{ $name }}: {{ $pct }} % del presupuesto, dato de ejemplo">
                                    <div class="h-3 rounded-full {{ $color }}" style="width: {{ $pct }}%"></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </figure>
            @endif
        </div>
    </section>
</x-layouts.public>
