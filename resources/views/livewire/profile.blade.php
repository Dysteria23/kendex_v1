<div class="mx-auto max-w-4xl">
    <h1 class="kx-h1">Mi perfil</h1>
    @if (session('status'))<p class="kx-alert kx-alert-ok mt-4" role="status">{{ session('status') }}</p>@endif

    @php($initials = \Illuminate\Support\Str::of($user->name)->explode(' ')->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode(''))
    <section class="kx-card mt-5 flex items-center gap-4" aria-label="Resumen de la cuenta">
        <span class="grid size-14 shrink-0 place-items-center rounded-full bg-harbor font-serif text-xl font-semibold text-white" aria-hidden="true">{{ $initials }}</span>
        <div class="min-w-0">
            <p class="truncate text-lg font-semibold text-ink">{{ $user->name }}</p>
            <p class="kx-muted truncate">{{ $user->position ?: 'Sin cargo' }} · {{ $user->department?->name ?? 'Sin departamento' }}</p>
        </div>
        <span class="kx-badge kx-badge-teal ml-auto">{{ $user->role->label() }}</span>
    </section>

    <div class="mt-5 grid gap-5 md:grid-cols-5">
        <form wire:submit="save" class="kx-card md:col-span-3" aria-labelledby="personal-h" novalidate>
            <h2 id="personal-h" class="kx-h2">Datos personales</h2>
            <p class="kx-hint">Puedes cambiar estos datos cuando lo necesites.</p>

            <div class="mt-4 space-y-4">
                <div>
                    <label for="name" class="kx-label">Nombre</label>
                    <input id="name" type="text" wire:model="name" autocomplete="name" class="kx-input"
                           @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    @error('name')<p id="name-error" class="kx-error" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="phone" class="kx-label">Teléfono</label>
                    <input id="phone" type="tel" inputmode="numeric" autocomplete="tel-national" wire:model="phone" x-mask="9999999999"
                           class="kx-input tabular-nums" placeholder="8095550100" aria-describedby="phone-hint @error('phone') phone-error @enderror"
                           @error('phone') aria-invalid="true" @enderror>
                    <p id="phone-hint" class="kx-hint">Solo números, 10 dígitos, sin guiones ni espacios.</p>
                    @error('phone')<p id="phone-error" class="kx-error" role="alert">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="mt-5 flex justify-end">
                <button type="submit" class="kx-btn" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">Guardar cambios</span>
                    <span wire:loading wire:target="save">Guardando…</span>
                </button>
            </div>
        </form>

        <section class="kx-card md:col-span-2" aria-labelledby="account-h">
            <h2 id="account-h" class="kx-h2">Datos de la cuenta</h2>
            <p class="kx-hint">Solo el administrador puede cambiarlos.</p>
            <dl class="mt-4 space-y-3 text-sm">
                <div><dt class="kx-muted">Correo</dt><dd class="mt-0.5 break-words font-medium">{{ $user->email }}</dd></div>
                <div><dt class="kx-muted">Departamento</dt><dd class="mt-0.5 font-medium">{{ $user->department?->name ?? 'Sin asignar' }}</dd></div>
                <div><dt class="kx-muted">Cargo</dt><dd class="mt-0.5 font-medium">{{ $user->position ?: 'Sin cargo' }}</dd></div>
                <div><dt class="kx-muted">Rol</dt><dd class="mt-0.5 font-medium">{{ $user->role->label() }}</dd></div>
            </dl>
        </section>
    </div>

    @if (auth()->user()->isAdmin())
    <section class="kx-card mt-5 overflow-x-auto" aria-labelledby="act-h">
        <h2 id="act-h" class="kx-h2">Actividad reciente</h2>
        <table class="kx-table mt-3">
            <thead><tr><th scope="col">Fecha</th><th scope="col">Acción</th><th scope="col">IP</th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr><td>@dt($log->created_at)</td><td>{{ $log->label }}</td><td>{{ $log->ip_address ?? '—' }}</td></tr>
                @empty
                    <tr><td colspan="3" class="py-6 text-center text-muted">Sin actividad registrada.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    @endif
</div>
