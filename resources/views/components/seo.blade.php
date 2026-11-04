@props(['title', 'description' => 'Portal interno de SOLOCAR para solicitar, aprobar y auditar gastos operativos.', 'noindex' => true])
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }}</title>
<meta name="description" content="{{ \Illuminate\Support\Str::limit($description, 158, '') }}">
{{-- Sistema de uso interno: no se indexa ni se promociona en buscadores. --}}
<meta name="robots" content="noindex, nofollow">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
<meta name="theme-color" content="#0e5f63">
