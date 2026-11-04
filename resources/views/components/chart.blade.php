@props(['config', 'label', 'empty' => 'Todavía no hay gastos aprobados este mes para mostrar.'])
@php($hasData = collect($config['data']['datasets'][0]['data'] ?? [])->sum() > 0)
@if ($hasData)
    <div class="relative mt-3 h-64" wire:ignore wire:key="chart-{{ md5(json_encode($config)) }}"
         data-chart="{{ json_encode($config, JSON_UNESCAPED_UNICODE) }}">
        <canvas role="img" aria-label="{{ $label }}"></canvas>
    </div>
@else
    <p class="mt-3 flex h-32 items-center justify-center rounded-md bg-slate-50 px-4 text-center text-sm text-muted">{{ $empty }}</p>
@endif
