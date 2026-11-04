<div wire:poll.20s x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
    <button type="button" @click="open = !open" class="relative rounded-md border border-white/40 px-3 py-1.5 text-sm text-white hover:bg-white/10"
            :aria-expanded="open" aria-haspopup="true">
        Avisos
        @if ($unread > 0)
            <span class="ml-1 inline-flex min-w-5 justify-center rounded-full bg-amber-400 px-1.5 text-xs font-bold text-ink" aria-label="{{ $unread }} sin leer">{{ $unread }}</span>
        @endif
    </button>

    {{-- Panel fijo: no lo recorta el menú lateral ni se sale de la pantalla en el celular --}}
    <div x-show="open" x-cloak
         class="fixed inset-x-2 top-16 z-[70] overflow-hidden rounded-lg border border-line bg-white text-ink shadow-xl sm:inset-x-auto sm:right-4 sm:w-96 lg:left-[17rem] lg:right-auto lg:top-4">
        <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-2">
            <p class="text-sm font-semibold">Notificaciones</p>
            <div class="flex items-center gap-3">
                @if ($unread > 0)<button type="button" wire:click="markAll" class="kx-link text-xs">Marcar todas como leídas</button>@endif
                <button type="button" @click="open = false" class="rounded px-2 py-1 text-sm hover:bg-slate-100" aria-label="Cerrar notificaciones">✕</button>
            </div>
        </div>
        <ul class="max-h-[60vh] overflow-y-auto">
            @forelse ($items as $n)
                <li wire:key="n-{{ $n->id }}" class="border-b border-line last:border-0">
                    <button type="button" wire:click="markRead({{ $n->id }})" class="block w-full px-4 py-3 text-left text-sm hover:bg-slate-50">
                        <span class="break-words {{ $n->read_at ? 'text-muted' : 'font-semibold' }}">{{ $n->message }}</span>
                        <span class="mt-1 block text-xs text-muted">@dt($n->created_at)</span>
                    </button>
                </li>
            @empty
                <li class="px-4 py-6 text-center text-sm text-muted">No tienes notificaciones.</li>
            @endforelse
        </ul>
    </div>
</div>
