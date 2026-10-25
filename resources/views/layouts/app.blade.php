<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#082b3c">
    <link rel="icon" type="image/png" href="{{ asset(config('branding.favicon')) }}">
    <title>{{ config('branding.display_name') }} · {{ config('branding.system_name') }}</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body x-data="shell" :class="{dark:dark}">
    @php
        $screenTitle = match (true) {
            request()->routeIs('facturas.create') => 'Nueva factura',
            request()->routeIs('facturas.edit') => 'Editar factura',
            request()->routeIs('facturas.show') => 'Detalle de factura',
            request()->routeIs('facturas.*') => 'Facturas',
            request()->routeIs('clientes.create') => 'Nuevo cliente',
            request()->routeIs('clientes.edit') => 'Editar cliente',
            request()->routeIs('clientes.*') => 'Directorio de clientes',
            request()->routeIs('auditoria.*') => 'Auditoría de costos',
            request()->routeIs('logs.*') => 'Logs del sistema',
            request()->routeIs('profile.*') => 'Mi perfil',
            default => 'Panel de control',
        };
        $screenCrumb = request()->routeIs('facturas.*') ? 'Operaciones / Facturas' : 'Operaciones / '.$screenTitle;
    @endphp
    <a class="screen-reader" href="#contenido">Ir al contenido</a>
    <div class="shell">
        <div class="mobile-scrim" x-cloak x-show="menu" @click="menu=false"></div>
        @include('layouts.navigation')
        <main class="main">
            <header class="top">
                <div class="row">
                    <button type="button" class="btn ghost mobile-menu" @click="menu=!menu" :aria-expanded="menu" aria-label="Abrir menú">☰</button>
                    <div><div class="crumb">{{ $screenCrumb }}</div><div class="top-title">{{ $screenTitle }}</div></div>
                </div>
                <div class="tools">
                    <span class="corporate-tag">{{ mb_strtoupper(config('branding.institutional_name')) }}</span>
                    <form action="{{ route('facturas.index') }}" class="searchtop">
                        <x-icon name="search"/>
                        <input type="hidden" name="sort_by" value="todos">
                        <input type="search" name="search_term" placeholder="Buscar factura o cliente..." aria-label="Buscar factura o cliente">
                    </form>
                    <button type="button" class="btn ghost" @click="toggleTheme" aria-label="Cambiar tema" x-text="dark?'☀':'☾'"></button>
                    <span class="avatar userdisplay" title="{{ auth()->user()->nombre }}">{{ mb_strtoupper(mb_substr(auth()->user()->nombre,0,2)) }}</span>
                </div>
            </header>
            <div id="contenido" class="page">@include('components.feedback'){{ $slot }}</div>
        </main>
    </div>
    @if(session('draft_saved') !== null)<script type="application/json" id="draft-saved">@json(['user'=>auth()->id(),'id'=>session('draft_saved')])</script>@endif
</body>
</html>
