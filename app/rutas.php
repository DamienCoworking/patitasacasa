<?php
declare(strict_types=1);

require __DIR__ . '/publico.php';
require __DIR__ . '/privado.php';

const RUTAS = [
    'GET /' => 'p_inicio',
    'GET /avisos' => 'p_avisos',
    'GET /publicar' => 'p_publicar_elegir',
    'GET /publicar/{tipo}' => 'p_publicar',
    'POST /publicar/{tipo}' => 'h_publicar',
    'GET /aviso/{c}' => 'p_aviso',
    'GET /aviso/{c}/cartel' => 'p_cartel',
    'POST /aviso/{c}/pista' => 'h_pista',
    'POST /aviso/{c}/contacto' => 'h_contacto_aviso',
    'POST /denunciar' => 'h_denunciar',
    'GET /gestionar/{c}/{f}' => 'p_gestionar',
    'POST /gestionar/{c}/{f}' => 'h_gestionar',
    'GET /refugios' => 'p_refugios',
    'GET /refugio/{s}' => 'p_refugio',
    'GET /adoptar' => 'p_adoptar',
    'GET /adoptar/{c}' => 'p_adopcion',
    'POST /adoptar/{c}' => 'h_contacto_adopcion',
    'GET /alertas' => 'p_alertas',
    'POST /alertas' => 'h_alertas',
    'GET /alertas/confirmar/{f}' => 'h_alerta_confirmar',
    'GET /alertas/baja/{f}' => 'p_alerta_baja',
    'POST /alertas/baja/{f}' => 'h_alerta_baja',
    'GET /que-hacer' => 'p_guia',
    'GET /mis-avisos' => 'p_mis_avisos',
    'POST /recordarme' => 'h_recordarme',
    'POST /olvidarme' => 'h_olvidarme',
    'GET /app' => 'p_app',
    'GET /app/{tienda}' => 'p_tienda',
    'GET /compartir/{n}.jpg' => 'x_foto_compartir',
    'POST /api/foto' => 'api_foto',
    'POST /hook/github' => 'x_github',
    'GET /privacidad' => 'p_privacidad',
    'GET /aviso-legal' => 'p_legal',
    'GET /sin-conexion' => 'p_sin_conexion',
    'GET /colaborar' => 'p_solicitud',
    'POST /colaborar' => 'h_solicitud',
    'GET /api/ip' => 'api_ip',
    'GET /api/calles' => 'api_calles',
    'GET /api/punto' => 'api_punto',
    'GET /api/inversa' => 'api_inversa',
    'GET /manifest.webmanifest' => 'x_manifiesto',
    'GET /sitemap.xml' => 'x_mapa_web',
    'GET /robots.txt' => 'x_robots',
    // acceso
    'GET /instalar/{f}' => 'p_instalar',
    'POST /instalar/{f}' => 'h_instalar',
    'GET /entrar' => 'p_entrar',
    'POST /entrar' => 'h_entrar',
    'POST /salir' => 'h_salir',
    'GET /olvide' => 'p_olvide',
    'POST /olvide' => 'h_olvide',
    'GET /clave/{f}' => 'p_clave',
    'POST /clave/{f}' => 'h_clave',
    // panel de los refugios
    'GET /panel' => 'p_panel',
    'GET /panel/animal' => 'p_animal',
    'GET /panel/animal/{id}' => 'p_animal',
    'POST /panel/animal' => 'h_animal',
    'POST /panel/animal/{id}' => 'h_animal',
    'GET /panel/ficha' => 'p_ficha',
    'POST /panel/ficha' => 'h_ficha',
    'GET /panel/mensajes' => 'p_mensajes',
    // administración
    'GET /admin' => 'p_admin',
    'GET /admin/visitas' => 'p_admin_visitas',
    'GET /admin/avisos' => 'p_admin_avisos',
    'POST /admin/avisos' => 'h_admin_avisos',
    'GET /admin/refugios' => 'p_admin_refugios',
    'GET /admin/refugio' => 'p_admin_refugio',
    'GET /admin/refugio/{id}' => 'p_admin_refugio',
    'POST /admin/refugio' => 'h_admin_refugio',
    'POST /admin/refugio/{id}' => 'h_admin_refugio',
    'POST /admin/solicitud' => 'h_admin_solicitud',
    'POST /admin/usuario' => 'h_admin_usuario',
    'GET /admin/ajustes' => 'p_admin_ajustes',
    'POST /admin/ajustes' => 'h_admin_ajustes',
];

function despachar(): void
{
    cabeceras_seguridad();
    $ruta = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    if (base() !== '' && str_starts_with($ruta, base())) $ruta = substr($ruta, strlen(base()));
    $ruta = '/' . trim($ruta, '/');
    $m = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? 'POST' : 'GET';
    header('Content-Type: text/html; charset=utf-8');
    foreach (RUTAS as $patron => $f) {
        [$metodo, $p] = explode(' ', $patron, 2);
        if ($metodo !== $m) continue;
        $re = '~^' . preg_replace('/\\\\\{(\w+)\\\\\}/', '(?<$1>[\w-]{1,64})', preg_quote($p, '~')) . '$~u';
        if (!preg_match($re, $ruta, $x)) continue;
        if ($m === 'POST' && $f !== 'x_github') {
            // Con un envío mayor de lo que admite el servidor, PHP deja $_POST vacío
            if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) { pagina('error', ['titulo' => 'Las fotos pesan demasiado', 'texto' => 'Vuelve atrás y prueba con menos fotos o con una más pequeña.'], 413); return; }
            exigir_firma();
        }
        $f(array_filter($x, 'is_string', ARRAY_FILTER_USE_KEY));
        return;
    }
    no_encontrado();
}
/** Al cerrar la petición (también tras una redirección): envía los correos pendientes sin hacer esperar a nadie. */
register_shutdown_function(function (): void {
    if (PHP_SAPI === 'cli') return;
    $correo = !empty($GLOBALS['hay_correo']);
    $visita = $GLOBALS['visita'] ?? null;
    $turno = random_int(1, 25) === 1;
    if (!$correo && !$visita && !$turno) return;
    ignore_user_abort(true);
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
    try {
        if ($visita) contar_visita($visita);
        if (!empty($GLOBALS['recontar'])) recontar_personas();
        if ($correo) vaciar_cola(5);
        // Si la tarea programada no está puesta, el mantenimiento se hace de vez en cuando desde aquí
        elseif ($turno) strtotime(ajuste('tarea_ultima', '2000-01-01')) < time() - 7200 ? tareas() : vaciar_cola(5);
    } catch (Throwable $e) { error_log('Cierre: ' . $e->getMessage()); }
});
