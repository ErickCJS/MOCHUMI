@extends('adminlte::page')

@section('title', 'Gestión Patrimonial')

@section('content_header')
<div class="municipal-page-head">
    <div>
        <span class="municipal-kicker">MUNICIPALIDAD DISTRITAL DE MOCHUMÍ</span>
        <h1>Sistema de Gestión Patrimonial</h1>
        <p>Administración, control y trazabilidad de los bienes muebles municipales</p>
    </div>
    <div class="municipal-header-seal">
        <img src="{{ asset('images/escudo_mochumi_referencia.jpg') }}" alt="Escudo de Mochumí">
        <span>Patrimonio<br><strong>Municipal</strong></span>
    </div>
</div>
@stop

@section('content')
<div id="login" class="mochumi-login-screen">
    <section class="mochumi-login-card" aria-labelledby="login-title">
        <div class="login-brand-band">
            <img src="{{ asset('images/escudo_mochumi_referencia.jpg') }}" alt="Escudo de la Municipalidad Distrital de Mochumí">
            <div>
                <span>MUNICIPALIDAD DISTRITAL</span>
                <h2 id="login-title">MOCHUMÍ</h2>
                <small>Gestión Patrimonial</small>
            </div>
        </div>
        <div class="login-content">
            <span class="municipal-kicker">PLATAFORMA INSTITUCIONAL</span>
            <h3>Acceso al sistema</h3>
            <p class="login-description">Ingrese sus credenciales institucionales para continuar.</p>
            <form id="loginForm" autocomplete="on">
                <div class="mb-3">
                    <label for="login-username" class="form-label">Usuario</label>
                    <input id="login-username" name="username" class="form-control" required autocomplete="username" placeholder="Ingrese su usuario">
                </div>
                <div class="mb-3">
                    <label for="login-password" class="form-label">Contraseña</label>
                    <div class="input-group">
                        <input id="login-password" name="password" type="password" class="form-control" required autocomplete="current-password" placeholder="Ingrese su contraseña">
                        <button id="toggleLoginPassword" class="btn btn-outline-secondary" type="button" aria-label="Mostrar contraseña" aria-pressed="false">Mostrar</button>
                    </div>
                </div>
                <button class="btn btn-primary w-100" type="submit">
                    <i class="bi bi-box-arrow-in-right me-2"></i>INGRESAR AL SISTEMA
                </button>
                <div id="loginError" class="text-danger small mt-3" role="alert" aria-live="polite"></div>
            </form>
        </div>
        <footer class="login-footer">Acceso exclusivo para personal municipal y responsables de oficina.</footer>
    </section>
    <div class="login-legal">© {{ date('Y') }} Municipalidad Distrital de Mochumí · Lambayeque, Perú</div>
</div>

<div id="app" class="d-none">
    <div class="workspace-bar d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <span class="workspace-label">ÁREA DE TRABAJO</span>
            <div class="fw-semibold" id="crumb">Panel de control</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-3">
            <span class="small text-body-secondary" id="today"></span>
            <div class="profile-chip d-flex align-items-center gap-2">
                <span class="profile-avatar" id="profileAvatar">M</span>
                <span class="small">
                    <strong id="profileName">Usuario</strong>
                    <span class="d-block text-body-secondary" id="profileRole">Personal municipal</span>
                </span>
            </div>
            <button id="logout" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-box-arrow-right me-1"></i>Cerrar sesión
            </button>
        </div>
    </div>
    <div id="page" aria-live="polite"></div>
</div>

<div id="toast" class="toast align-items-center text-bg-dark border-0 position-fixed bottom-0 end-0 m-3"
     role="status" aria-live="polite" data-bs-delay="3500">
    <div class="d-flex">
        <div class="toast-body"></div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Cerrar"></button>
    </div>
</div>
@stop

@section('css')
<link rel="stylesheet" href="{{ asset('css/municipal-theme.css') }}?v=1.0.1">
@stop

@section('js')
<script>
    window.MOCHUMI_BASE_URL = @json(url('/').'/');
    window.MOCHUMI_API_BASE = @json(url('/api'));
    window.MOCHUMI_EXPORT_BASE = @json(url('/exports'));
    const muniNav = document.querySelector('.app-sidebar .nav-sidebar');
    if (muniNav) muniNav.id = 'adminNav';
</script>
<script src="{{ route('mochumi.app.js') }}"></script>
<script>
    (() => {
        const password = document.getElementById('login-password');
        const toggle = document.getElementById('toggleLoginPassword');
        if (!password || !toggle) return;

        toggle.addEventListener('click', () => {
            const show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            toggle.textContent = show ? 'Ocultar' : 'Mostrar';
            toggle.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
            toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
            password.focus();
        });
    })();
</script>
@stop
