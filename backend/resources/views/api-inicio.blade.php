<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Botica Brisas API</title>
    <style>
        :root {
            --sidebar: #0F5C5C; --primario: #1B7F79; --primario-claro: #2A8C82;
            --fondo: #F4F7F6; --tarjeta: #FFFFFF; --titulo: #183838; --gris: #5E6E6C; --linea: #E3EAE8;
            --ok-bg: #EAF6EE; --ok: #1E7B3F; --alerta-bg: #FFF3DC; --alerta: #8A5A00; --error-bg: #FDECEC; --error: #B42318;
            --codigo-bg: #10201F; --codigo: #D8F3EC;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: var(--fondo); color: var(--titulo); }
        header { background: var(--sidebar); color: #fff; padding: 22px 32px; display: flex; align-items: center; gap: 14px; }
        header .cruz { font-size: 30px; font-weight: 700; line-height: 1; }
        header h1 { margin: 0; font-size: 22px; }
        header p { margin: 2px 0 0; opacity: .8; font-size: 13px; }
        main { max-width: 1180px; margin: 0 auto; padding: 24px 32px 48px; display: grid; gap: 20px; grid-template-columns: 1fr 1fr; }
        .tarjeta { background: var(--tarjeta); border-radius: 12px; padding: 20px 22px; box-shadow: 0 1px 2px rgba(16,32,31,.06); }
        .ancha { grid-column: 1 / -1; }
        h2 { margin: 0 0 4px; font-size: 17px; }
        .sub { margin: 0 0 16px; color: var(--gris); font-size: 13px; }
        .badge { display: inline-block; font-size: 11px; font-weight: 600; text-transform: uppercase; padding: 3px 8px; border-radius: 4px; letter-spacing: .02em; }
        .ok { background: var(--ok-bg); color: var(--ok); } .alerta { background: var(--alerta-bg); color: var(--alerta); } .error { background: var(--error-bg); color: var(--error); }
        .estado dl { display: grid; grid-template-columns: 140px 1fr; gap: 8px 12px; margin: 0; font-size: 14px; }
        .estado dt { color: var(--gris); }
        .estado dd { margin: 0; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { text-align: left; font-size: 11px; color: var(--gris); text-transform: uppercase; padding: 8px 6px; border-bottom: 1px solid var(--linea); }
        td { padding: 7px 6px; border-bottom: 1px solid var(--linea); }
        td code { font-family: Consolas, "Courier New", monospace; font-size: 12.5px; }
        .metodo { font-family: Consolas, monospace; font-size: 11px; font-weight: 700; color: var(--primario); white-space: nowrap; }
        .grupo { margin: 18px 0 6px; font-size: 13px; font-weight: 700; }
        .columnas { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 22px; align-items: start; }
        .columnas .grupo { margin-top: 0; }
        .abrir-app { color: #fff; background: rgba(255,255,255,.15); padding: 10px 16px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; margin-left: auto; }
        label { font-size: 12px; color: var(--gris); display: block; margin-bottom: 4px; }
        input, select { width: 100%; padding: 9px 10px; border: 1px solid var(--linea); border-radius: 8px; font-size: 14px; background: #FBFCFC; }
        .fila { display: flex; gap: 10px; align-items: end; flex-wrap: wrap; margin-bottom: 12px; }
        .fila > div { flex: 1; min-width: 150px; }
        button { border: 0; border-radius: 8px; padding: 9px 14px; font-size: 13px; font-weight: 600; cursor: pointer; background: var(--primario); color: #fff; }
        button.sec { background: #fff; color: var(--primario); border: 1px solid var(--primario); }
        button:disabled { opacity: .5; cursor: default; }
        .chips { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; }
        .chips button { background: var(--ok-bg); color: var(--primario); font-weight: 600; }
        pre { background: var(--codigo-bg); color: var(--codigo); border-radius: 10px; padding: 14px; font-size: 12.5px; max-height: 420px; overflow: auto; margin: 0; white-space: pre-wrap; word-break: break-word; }
        .sesion { font-size: 13px; margin-bottom: 12px; }
        .nota { font-size: 12px; color: var(--gris); margin-top: 10px; }
        @media (max-width: 900px) { main { grid-template-columns: 1fr; } .columnas { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<header>
    <div class="cruz">✚</div>
    <div>
        <h1>Botica Brisas API</h1>
        <p>Backend Laravel 12 · Inventario y ventas sobre PostgreSQL 18 · Página técnica para el equipo de desarrollo.</p>
    </div>
    <a class="abrir-app" href="/app">Abrir la aplicación →</a>
</header>

<main>
    <section class="tarjeta estado">
        <h2>Estado del servicio</h2>
        <p class="sub">Consulta en vivo a <code>GET /api/salud</code>.</p>
        <dl>
            <dt>API</dt><dd id="e-api"><span class="badge alerta">Consultando…</span></dd>
            <dt>Base de datos</dt><dd id="e-base">—</dd>
            <dt>Zona horaria</dt><dd id="e-zona">—</dd>
            <dt>Hora del servidor</dt><dd id="e-hora">—</dd>
            <dt>Rutas</dt><dd>{{ $total }} bajo <code>/api</code></dd>
        </dl>
    </section>

    <section class="tarjeta">
        <h2>Cómo se usa</h2>
        <p class="sub">Flujo que debe seguir el frontend (SPA con cookies de sesión).</p>
        <ol style="margin:0; padding-left:18px; font-size:14px; line-height:1.7">
            <li><code>GET /sanctum/csrf-cookie</code> (deja la cookie <code>XSRF-TOKEN</code>).</li>
            <li><code>POST /api/auth/login</code> con <code>{"usuario","clave"}</code> y el encabezado <code>X-XSRF-TOKEN</code>.</li>
            <li>Las demás peticiones con <code>credentials: "include"</code>.</li>
            <li>Los errores llegan como <code>{"mensaje": "..."}</code>, listo para mostrarlo.</li>
        </ol>
        <p class="nota">Documentación completa: <code>backend/README.md</code>.</p>
    </section>

    @if ($probador)
    <section class="tarjeta ancha">
        <h2>Probar la API</h2>
        <p class="sub">Solo en desarrollo (<code>APP_ENV=local</code>). Inicia sesión con una cuenta de prueba y llama a las rutas: verás lo que permite cada rol.</p>

        <div class="sesion" id="sesion"><span class="badge alerta">Sin sesión</span></div>

        <div class="chips">
            <button type="button" onclick="usar('duena','Duena#2026')">duena · Administrador</button>
            <button type="button" onclick="usar('ltorres','Torres#2026')">ltorres · Vendedor</button>
            <button type="button" onclick="usar('mrios','Rios#2026')">mrios · Vendedor</button>
        </div>
        <div class="fila">
            <div><label for="usuario">Usuario</label><input id="usuario" autocomplete="username"></div>
            <div><label for="clave">Contraseña</label><input id="clave" type="password" autocomplete="current-password"></div>
            <button type="button" onclick="entrar()">Iniciar sesión</button>
            <button type="button" class="sec" onclick="salir()">Cerrar sesión</button>
        </div>

        <div class="fila">
            <div style="flex:3">
                <label for="ruta">Ruta GET</label>
                <select id="ruta">
                    <option>/api/auth/sesion</option>
                    <option>/api/inicio</option>
                    <option>/api/productos</option>
                    <option>/api/productos/1</option>
                    <option>/api/lotes/vendibles</option>
                    <option>/api/lotes/PAR500-L2401/kardex</option>
                    <option>/api/ventas</option>
                    <option>/api/recepciones</option>
                    <option>/api/promociones/vigentes</option>
                    <option>/api/reportes/mensual</option>
                    <option>/api/reportes/anual</option>
                    <option>/api/reportes/valorizacion</option>
                    <option>/api/reportes/productos</option>
                    <option>/api/usuarios</option>
                    <option>/api/cierres</option>
                </select>
            </div>
            <button type="button" onclick="consultar()">Consultar</button>
        </div>
        <pre id="respuesta">Elige una cuenta, inicia sesión y consulta una ruta.</pre>
        <p class="nota">El probador solo hace consultas (GET), así que no modifica tus datos. Para registrar ventas o recepciones usa el frontend o una herramienta como Postman.</p>
    </section>
    @endif

    <section class="tarjeta ancha">
        <h2>Rutas de la API</h2>
        <p class="sub">Agrupadas por quién puede usarlas. PostgreSQL vuelve a revisar los permisos en cada operación.</p>
        <div class="columnas">
        @foreach ($rutas as $acceso => $lista)
            <div>
            <div class="grupo">
                {{ $acceso }}
                <span class="badge {{ $acceso === 'Pública' ? 'ok' : ($acceso === 'Administrador' ? 'error' : 'alerta') }}">{{ count($lista) }}</span>
            </div>
            <table>
                <thead><tr><th style="width:70px">Método</th><th>Ruta</th></tr></thead>
                <tbody>
                @foreach ($lista as $r)
                    <tr><td class="metodo">{{ $r['metodo'] }}</td><td><code>{{ $r['uri'] }}</code></td></tr>
                @endforeach
                </tbody>
            </table>
            </div>
        @endforeach
        </div>
    </section>
</main>

<script>
    const $ = (id) => document.getElementById(id);
    const cookie = (n) => decodeURIComponent((document.cookie.split('; ').find((c) => c.startsWith(n + '=')) || '').split('=')[1] || '');

    async function llamar(metodo, url, cuerpo) {
        if (metodo !== 'GET') await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' });
        const r = await fetch(url, {
            method: metodo,
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': cookie('XSRF-TOKEN') },
            body: cuerpo ? JSON.stringify(cuerpo) : undefined,
        });
        let datos = null;
        try { datos = await r.json(); } catch (e) { datos = null; }
        return { estado: r.status, datos };
    }

    function mostrar(etiqueta, res) {
        $('respuesta').textContent = `${etiqueta}  →  HTTP ${res.estado}\n\n` + JSON.stringify(res.datos, null, 2);
    }

    function pintarSesion(p) {
        $('sesion').innerHTML = p
            ? `<span class="badge ok">${p.rol_etiqueta}</span> &nbsp;${p.nombre} (${p.usuario}) · ${p.cargo}`
            : '<span class="badge alerta">Sin sesión</span>';
    }

    function usar(u, c) { $('usuario').value = u; $('clave').value = c; entrar(); }

    async function entrar() {
        const res = await llamar('POST', '/api/auth/login', { usuario: $('usuario').value, clave: $('clave').value });
        mostrar('POST /api/auth/login', res);
        pintarSesion(res.estado === 200 ? res.datos : null);
    }

    async function salir() {
        const res = await llamar('POST', '/api/auth/logout');
        mostrar('POST /api/auth/logout', res);
        pintarSesion(null);
    }

    async function consultar() {
        const url = $('ruta').value;
        mostrar('GET ' + url, await llamar('GET', url));
    }

    (async () => {
        try {
            const r = await fetch('/api/salud', { headers: { 'Accept': 'application/json' } });
            const s = await r.json();
            $('e-api').innerHTML = r.ok ? '<span class="badge ok">En línea</span>' : '<span class="badge error">Con errores</span>';
            $('e-base').textContent = s.base_de_datos ?? '—';
            $('e-zona').textContent = s.zona_horaria ?? '—';
            $('e-hora').textContent = s.hora ?? '—';
        } catch (e) {
            $('e-api').innerHTML = '<span class="badge error">Sin conexión con la base</span>';
        }
        @if ($probador)
        const s = await llamar('GET', '/api/auth/sesion');
        pintarSesion(s.estado === 200 ? s.datos : null);
        @endif
    })();
</script>
</body>
</html>
