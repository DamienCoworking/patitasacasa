<?php
declare(strict_types=1);

/**
 * Visitas y personas, sin cookies ni servicios externos.
 * Un visitante es una huella (IP, navegador e idioma) mezclada con una clave que cambia cada mes y después se destruye:
 * sirve para no contar dos veces a la misma persona, pero no para saber quién es.
 */
const SECCIONES = ['inicio' => 'Portada', 'avisos' => 'Lista y mapa de avisos', 'aviso' => 'Ficha de un aviso', 'publicar_elegir' => 'Publicar', 'publicar' => 'Publicar', 'gestionar' => 'Gestionar mi aviso', 'mis_avisos' => 'Mis avisos', 'adoptar' => 'Adoptar', 'adopcion' => 'Ficha en adopción', 'refugios' => 'Refugios', 'refugio' => 'Ficha de un refugio', 'guia' => 'Qué hacer', 'alertas' => 'Alertas por zona', 'solicitud' => 'Acceso para refugios', 'app' => 'La app'];
const PERSONAS = ['busca' => 'Buscan a su mascota', 'ayuda' => 'Han visto o encontrado un animal', 'escribe' => 'Escriben o dejan una pista', 'alerta' => 'Reciben alertas de su zona', 'refugio' => 'Refugios'];

function sal_visitas(): string
{
    $s = explode(':', ajuste('sal_visitas'));
    if ($s[0] !== date('Y-m')) { $s = [date('Y-m'), bin2hex(random_bytes(16))]; guardar_ajuste('sal_visitas', implode(':', $s)); }
    return $s[1];
}
function es_navegador(): bool
{
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    if (!str_contains($ua, 'Mozilla/') || preg_match('~bot|crawl|spider|slurp|preview|scan|monitor|headless|facebookexternalhit|whatsapp|curl|python|lighthouse~i', $ua)) return false;
    if (isset($_SERVER['HTTP_SEC_PURPOSE']) || isset($_SERVER['HTTP_PURPOSE'])) return false; // precarga
    // Los navegadores de verdad dicen que están abriendo una página; los anteriores a 2023 no lo decían
    if (isset($_SERVER['HTTP_SEC_FETCH_DEST'])) return $_SERVER['HTTP_SEC_FETCH_DEST'] === 'document';
    return !es_https() || (bool) preg_match('~Version/(9|1[0-6])\.|OS (9|1[0-6])_~', $ua);
}
function sumar_conteo(string $clase, string $nombre): void
{
    $k = [date('Y-m-d'), $clase, mb_substr($nombre, 0, 80)];
    if (ejecutar('UPDATE conteos SET n = n + 1 WHERE dia = ? AND clase = ? AND nombre = ?', $k)) return;
    try { ejecutar('INSERT INTO conteos (dia, clase, nombre, n) VALUES (?, ?, ?, 1)', $k); } catch (PDOException) {}
}
/** Se llama con la respuesta ya enviada, para no hacer esperar a nadie. */
function contar_visita(string $vista): void
{
    if (!es_navegador() || str_contains($vista, '/') || (usuario()['rol'] ?? '') === 'admin') return;
    $ua = (string) $_SERVER['HTTP_USER_AGENT'];
    $h = substr(hash_hmac('sha256', ip() . '|' . $ua . '|' . ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''), sal_visitas()), 0, 32);
    $app = isset($_GET['app']) ? 1 : 0;
    if (!ejecutar('UPDATE visitas SET paginas = paginas + 1' . ($app ? ', app = 1' : '') . ' WHERE dia = ? AND huella = ?', [date('Y-m-d'), $h])) {
        try { insertar('visitas', ['dia' => date('Y-m-d'), 'huella' => $h, 'paginas' => 1, 'movil' => preg_match('/Mobi|Android|iPhone|iPad/i', $ua) ? 1 : 0, 'app' => $app]); } catch (PDOException) {}
        $de = strtolower((string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_HOST));
        $yo = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
        sumar_conteo('origen', $app ? 'Icono en la pantalla de inicio' : ($de === '' || $de === $yo ? 'Directo, WhatsApp o correo' : nombre_origen($de)));
    }
    if (isset(SECCIONES[$vista])) sumar_conteo('pagina', SECCIONES[$vista]);
}
function nombre_origen(string $h): string
{
    foreach (['google.' => 'Google', 'bing.' => 'Bing', 'duckduckgo.' => 'DuckDuckGo', 'facebook.' => 'Facebook', 'fb.' => 'Facebook', 'instagram.' => 'Instagram', 't.co' => 'X', 'tiktok.' => 'TikTok', 'whatsapp.' => 'WhatsApp', 'telegram' => 'Telegram', 'chatgpt.' => 'ChatGPT'] as $k => $n) if (str_contains($h, $k)) return $n;
    return preg_replace('/^(www|m|l|lm)\./', '', $h) ?? $h;
}

/** Una persona es alguien que ha dejado su correo o su teléfono. Solo se guarda una huella, no el dato. */
function anotar_persona(string $tipo, ?string $email, ?string $tel, ?string $cuando = null): void
{
    $id = $email ? mb_strtolower($email) : ($tel ? tel_internacional($tel) : '');
    if ($id === '') return;
    $h = substr(hash_hmac('sha256', "persona|$id", (string) config('secreto')), 0, 40);
    $t = $cuando ?? ahora();
    if (ejecutar('UPDATE personas SET veces = veces + 1, ultimo = ? WHERE huella = ?', [$t, $h])) return;
    try { insertar('personas', ['huella' => $h, 'tipo' => $tipo, 'creado' => $t, 'ultimo' => $t]); } catch (PDOException) {}
}
function recontar_personas(): void
{
    if ((int) valor('SELECT COUNT(*) FROM personas')) return;
    $l = [];
    foreach (filas('SELECT tipo, email, tel, creado FROM avisos') as $a) $l[] = [$a['tipo'] === 'perdido' ? 'busca' : 'ayuda', $a['email'], $a['tel'], $a['creado']];
    foreach (filas('SELECT email, tel, creado FROM mensajes') as $a) $l[] = ['escribe', $a['email'], $a['tel'], $a['creado']];
    foreach (filas('SELECT email, creado FROM alertas WHERE confirmada = 1') as $a) $l[] = ['alerta', $a['email'], null, $a['creado']];
    foreach (filas("SELECT email, creado FROM usuarios WHERE rol = 'refugio'") as $a) $l[] = ['refugio', $a['email'], null, $a['creado']];
    usort($l, fn($a, $b) => $a[3] <=> $b[3]);
    foreach ($l as $p) anotar_persona(...$p);
}

/** Cierra los días terminados y borra las huellas que ya no hacen falta. */
function cerrar_dias(): void
{
    $hoy = date('Y-m-d');
    foreach (filas('SELECT dia, COUNT(*) AS v, SUM(paginas) AS p, SUM(movil) AS m, SUM(app) AS a FROM visitas WHERE dia < ? AND dia NOT IN (SELECT dia FROM resumen_dia) GROUP BY dia', [$hoy]) as $d) {
        try { insertar('resumen_dia', ['dia' => $d['dia'], 'visitantes' => $d['v'], 'paginas' => $d['p'], 'movil' => $d['m'], 'app' => $d['a']]); } catch (PDOException) {}
    }
    $mes = date('Y-m-01');
    foreach (array_unique(array_map(fn($f) => substr($f['dia'], 0, 7), filas('SELECT DISTINCT dia FROM visitas WHERE dia < ?', [$mes]))) as $m) {
        $n = (int) valor('SELECT COUNT(DISTINCT huella) FROM visitas WHERE dia >= ? AND dia < ?', ["$m-01", date('Y-m-d', strtotime("$m-01 +1 month"))]);
        try { insertar('resumen_mes', ['mes' => $m, 'visitantes' => $n]); } catch (PDOException) {}
    }
    ejecutar('DELETE FROM visitas WHERE dia < ?', [$mes]);
}
/** Todo lo que enseña la página de estadísticas para un periodo en días. */
function estadisticas(int $dias): array
{
    cerrar_dias();
    $hoy = date('Y-m-d'); $desde = date('Y-m-d', strtotime('-' . ($dias - 1) . ' days'));
    $v = [];
    foreach (filas('SELECT * FROM resumen_dia WHERE dia >= ?', [$desde]) as $d) $v[$d['dia']] = $d;
    $v[$hoy] = fila('SELECT COUNT(*) AS visitantes, COALESCE(SUM(paginas), 0) AS paginas, COALESCE(SUM(movil), 0) AS movil, COALESCE(SUM(app), 0) AS app FROM visitas WHERE dia = ?', [$hoy]);
    $p = array_column(filas('SELECT SUBSTR(creado, 1, 10) AS dia, COUNT(*) AS n FROM personas WHERE creado >= ? GROUP BY SUBSTR(creado, 1, 10)', [$desde]), 'n', 'dia');
    // Un año se lee mejor por meses
    $serie = [];
    for ($i = $dias - 1; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i days")); $k = $dias > 92 ? substr($d, 0, 7) : $d;
        $serie[$k] ??= ['visitantes' => 0, 'paginas' => 0, 'movil' => 0, 'app' => 0, 'personas' => 0];
        foreach (['visitantes', 'paginas', 'movil', 'app'] as $c) $serie[$k][$c] += (int) ($v[$d][$c] ?? 0);
        $serie[$k]['personas'] += (int) ($p[$d] ?? 0);
    }
    $suma = fn(string $c) => array_sum(array_column($serie, $c));
    $lista = fn(string $c) => filas('SELECT nombre, SUM(n) AS n FROM conteos WHERE clase = ? AND dia >= ? GROUP BY nombre ORDER BY n DESC, nombre LIMIT 8', [$c, $desde]);
    return ['serie' => $serie, 'hoy' => (int) $v[$hoy]['visitantes'], 'mes' => (int) valor('SELECT COUNT(DISTINCT huella) FROM visitas WHERE dia >= ?', [date('Y-m-01')]),
        'visitas' => $suma('visitantes'), 'paginas' => $suma('paginas'), 'movil' => $suma('movil'), 'app' => $suma('app'), 'nuevas' => $suma('personas'), 'personas' => (int) valor('SELECT COUNT(*) FROM personas'),
        'tipos' => array_column(filas('SELECT tipo, COUNT(*) AS n FROM personas GROUP BY tipo'), 'n', 'tipo'), 'secciones' => $lista('pagina'), 'origenes' => $lista('origen'), 'tiendas' => array_column($lista('tienda'), 'n', 'nombre')];
}
