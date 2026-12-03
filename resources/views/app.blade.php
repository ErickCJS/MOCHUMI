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
<div id="login" class="mochumi-login-screen{{ request()->routeIs('main') ? ' d-none' : '' }}">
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
                        <button id="toggleLoginPassword" class="btn btn-outline-secondary" type="button" aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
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

<div id="app" class="{{ request()->routeIs('main') ? '' : 'd-none' }}">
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

<div class="backdrop" id="modal" aria-hidden="true">
    <form class="mochumi-dialog" id="assetForm" autocomplete="off">
        <div class="modalhead">
            <strong id="modalTitle">Registrar bien</strong>
            <button type="button" class="rowbtn" id="close" aria-label="Cerrar">×</button>
        </div>
        <div class="modalgrid" id="fields"></div>
        <div class="modalfoot">
            <button type="button" class="btn outline" id="cancel">Cancelar</button>
            <button type="submit" class="btn primary">Guardar bien</button>
        </div>
    </form>
</div>

<div class="backdrop" id="moveModal" aria-hidden="true">
    <form class="mochumi-dialog" id="moveForm" autocomplete="off">
        <div class="modalhead">
            <strong id="moveTitle">Asignar bien</strong>
            <button type="button" class="rowbtn" onclick="closeMove()" aria-label="Cerrar">×</button>
        </div>
        <div class="modalgrid" id="moveFields"></div>
        <div class="modalfoot">
            <button type="button" class="btn outline" onclick="closeMove()">Cancelar</button>
            <button type="submit" class="btn primary">Guardar movimiento</button>
        </div>
    </form>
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
<link rel="stylesheet" href="{{ asset('css/municipal-theme.css') }}?v=3.0.0">
@stop

@section('js')
<script>
    window.MOCHUMI_BASE_URL = @json(url('/').'/');
    window.MOCHUMI_API_BASE = @json(url('/api'));
    window.MOCHUMI_EXPORT_BASE = @json(url('/exports'));
    const muniNav = document.querySelector('.app-sidebar .nav-sidebar');
    if (muniNav) muniNav.id = 'adminNav';
</script>
<script src="{{ route('mochumi.app.js') }}?v=3.0.0"></script>
<script>
    (() => {
        // Mantener el idioma visible de toda la interfaz en español.
        document.documentElement.lang = 'es';

        const traducirPanel = (root) => {
            if (!root) return;
            const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
            let node;
            while ((node = walker.nextNode())) {
                node.nodeValue = node.nodeValue.replaceAll('Dashboard', 'Panel de control');
            }
        };

        const panel = document.getElementById('app');
        traducirPanel(panel);

        if (panel && 'MutationObserver' in window) {
            new MutationObserver(() => traducirPanel(panel))
                .observe(panel, { childList: true, subtree: true, characterData: true });
        }
    })();
</script>
<script>
    (() => {
        // Nunca mantener credenciales en la URL ni en el historial del navegador.
        if (window.location.search) {
            const params = new URLSearchParams(window.location.search);
            if (params.has('username') || params.has('password')) {
                window.history.replaceState({}, document.title, window.location.pathname + window.location.hash);
            }
        }

        const password = document.getElementById('login-password');
        const toggle = document.getElementById('toggleLoginPassword');
        const form = document.getElementById('loginForm');
        const error = document.getElementById('loginError');

        if (password && toggle) {
            toggle.addEventListener('click', () => {
                const show = password.type === 'password';
                password.type = show ? 'text' : 'password';
                const icon = toggle.querySelector('i');
                if (icon) {
                    icon.classList.toggle('bi-eye', !show);
                    icon.classList.toggle('bi-eye-slash', show);
                }
                toggle.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
                toggle.setAttribute('title', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
                toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
                password.focus();
            });
        }

        if (!form) return;

        // Este listener en captura sustituye cualquier manejador anterior del formulario.
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            event.stopImmediatePropagation();

            const submit = form.querySelector('button[type="submit"]');
            const username = document.getElementById('login-username').value.trim();
            const secret = password.value;

            if (error) error.textContent = '';
            if (!username || !secret) {
                if (error) error.textContent = 'Ingrese su usuario y contraseña.';
                return;
            }

            if (submit) {
                submit.disabled = true;
                submit.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>VERIFICANDO...';
            }

            try {
                // Obtiene la cookie de sesión y el token CSRF de Laravel.
                const sessionResponse = await fetch(window.MOCHUMI_API_BASE + '/me', {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' }
                });
                if (!sessionResponse.ok) throw new Error('No se pudo iniciar la sesión del navegador. Recargue la página e inténtelo otra vez.');
                const sessionData = await sessionResponse.json();

                const response = await fetch(window.MOCHUMI_API_BASE + '/login', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': sessionData.csrf
                    },
                    body: JSON.stringify({ username, password: secret })
                });

                const result = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(result.message || result.error || (response.status === 419
                        ? 'La sesión expiró. Recargue la página e inténtelo otra vez.'
                        : 'No se pudo iniciar sesión. Verifique sus credenciales.'));
                }

                // Laravel ya autenticó y regeneró la sesión. Recargar permite que
                // el panel consulte /api/me con la cookie recién establecida.
                window.location.replace(@json(route('main')));
            } catch (exception) {
                if (error) error.textContent = exception.message || 'Ocurrió un error al iniciar sesión.';
                if (submit) {
                    submit.disabled = false;
                    submit.innerHTML = '<i class="bi bi-box-arrow-in-right me-2"></i>INGRESAR AL SISTEMA';
                }
            }
        }, true);
    })();
</script>
@stop
