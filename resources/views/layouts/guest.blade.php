<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><meta name="theme-color" content="#082b3c"><link rel="icon" type="image/png" href="{{ asset(config('branding.favicon')) }}"><title>Acceso · {{ config('branding.display_name') }}</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body class="guest-body" x-data="shell" :class="{dark:dark}">
    <button type="button" class="btn ghost guest-theme" @click="toggleTheme" aria-label="Cambiar tema" x-text="dark?'☀':'☾'"></button>
    <main class="auth-wrap">
        <section class="auth-brand-panel" aria-label="Identidad corporativa">
            <div class="auth-brand-inner">
                <span class="auth-eyebrow">PLATAFORMA ADMINISTRATIVA · {{ mb_strtoupper(config('branding.location')) }}</span>
                <x-brand-logo class="auth-brand-logo"/>
                <h2>{{ config('branding.legal_name') }}</h2>
                <p>{{ config('branding.institutional_name') }}</p>
                <div class="auth-brand-divider"></div>
                <div class="auth-brand-meta"><span>Operaciones logísticas</span><span>Control de facturación</span><span>Gestión documental</span></div>
            </div>
        </section>
        <section class="card auth-card">
        <div class="row auth-inline-brand"><x-brand-logo/><div><b>{{ mb_strtoupper(config('branding.display_name')) }}</b><small>{{ mb_strtoupper(config('branding.institutional_name')) }}</small></div></div>
        @include('components.feedback')
        {{ $slot }}
        </section>
    </main>
</body>
</html>
