<?php
declare(strict_types=1);

// ---------- Catálogos ----------
const TIPOS = [
    'perdido'    => ['uno' => 'Perdido',     'varios' => 'Perdidos',     'accion' => 'Busco a mi mascota'],
    'visto'      => ['uno' => 'Visto',       'varios' => 'Vistos',       'accion' => 'He visto un animal suelto'],
    'encontrado' => ['uno' => 'Encontrado',  'varios' => 'Encontrados',  'accion' => 'Tengo un animal conmigo'],
];
const ESPECIES = ['perro' => 'Perro', 'gato' => 'Gato', 'pajaro' => 'Pájaro', 'conejo' => 'Conejo o roedor', 'otro' => 'Otro animal'];
const SEXOS = ['macho' => 'Macho', 'hembra' => 'Hembra', 'nose' => 'No lo sé'];
const TAMANOS = ['pequeno' => 'Pequeño', 'mediano' => 'Mediano', 'grande' => 'Grande'];
const EDADES = ['cachorro' => 'Cachorro', 'joven' => 'Joven', 'adulto' => 'Adulto', 'mayor' => 'Mayor'];
const COLORES = [
    'negro' => ['Negro', '#26211d'], 'blanco' => ['Blanco', '#ffffff'], 'marron' => ['Marrón', '#6b4226'], 'canela' => ['Canela', '#c98f52'],
    'gris' => ['Gris', '#858b91'], 'naranja' => ['Naranja', '#e08a3c'], 'atigrado' => ['Atigrado', 'repeating-linear-gradient(60deg,#8a6a44 0 4px,#4d3820 4px 7px)'],
    'manchas' => ['Con manchas', 'radial-gradient(circle at 30% 35%,#4d3820 0 28%,transparent 29%),radial-gradient(circle at 72% 68%,#4d3820 0 22%,#fff 23%)'],
    'amarillo' => ['Amarillo', '#ffd95a'], 'verde' => ['Verde', '#5fa850'], 'azul' => ['Azul', '#5fa9d3'], 'rojo' => ['Rojo', '#cf4a3c'],
];
const TRES = ['si' => 'Sí', 'no' => 'No', 'nose' => 'Sin probar'];
const TIPOS_REFUGIO = ['refugio' => 'Refugio', 'protectora' => 'Protectora', 'provincial' => 'Refugio provincial', 'municipal' => 'Centro municipal'];
const ESTADOS_ADOPCION = ['disponible' => 'Disponible', 'reservado' => 'Reservado', 'adoptado' => 'Adoptado', 'oculto' => 'Oculto'];

// ---------- Salida ----------
function e(mixed $v): string { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function parrafos(?string $t): string { return nl2br(e(trim((string) $t))); }

function base(): string
{
    static $b = null;
    if ($b === null) {
        $b = PHP_SAPI === 'cli' ? '' : rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        if (PHP_SAPI === 'cli-server') $b = '';
    }
    return $b;
}
function url(string $ruta = '/'): string { return base() . '/' . ltrim($ruta, '/'); }
function recurso(string $ruta): string
{
    $f = PUBLICO . '/assets/' . $ruta;
    return url('assets/' . $ruta) . '?v=' . (is_file($f) ? base_convert((string) filemtime($f), 10, 36) : VERSION);
}
/** Dirección completa. En las tareas programadas usa la última dirección pública conocida. */
function url_abs(string $ruta = '/'): string
{
    if (config('url')) return rtrim((string) config('url'), '/') . '/' . ltrim($ruta, '/');
    if (PHP_SAPI === 'cli') return rtrim(ajuste('url', 'http://localhost'), '/') . '/' . ltrim($ruta, '/');
    return origen() . url($ruta);
}
function es_https(): bool { return (($_SERVER['HTTPS'] ?? '') && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'; }
function origen(): string
{
    $h = strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    if (!preg_match('/^[a-z0-9.-]+(:\d+)?$/', $h)) $h = 'localhost';
    return (es_https() ? 'https://' : 'http://') . $h;
}

function vista(string $__vista, array $__datos = []): string
{
    extract($__datos, EXTR_SKIP);
    ob_start();
    require RAIZ . "/app/views/$__vista.php";
    return (string) ob_get_clean();
}
/** Pinta una página completa dentro de la plantilla general. */
function pagina(string $nombre, array $datos = [], int $codigo = 200): void
{
    http_response_code($codigo);
    renovar_recuerdo();
    if ($codigo === 200) $GLOBALS['visita'] = $nombre;
    $contenido = vista($nombre, $datos);
    $html = vista('plantilla', $datos + ['contenido' => $contenido, 'vista' => $nombre]);
    header('Server-Timing: app;dur=' . round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) * 1000, 1));
    echo $html;
}
function ir(string $ruta): never
{
    $d = str_starts_with($ruta, 'http') ? $ruta : url($ruta);
    if (isset($_SERVER['HTTP_X_ENVIO'])) json(['ir' => $d]); // formularios enviados con fetch (conservan las fotos si hay errores)
    header('Location: ' . $d, true, 303);
    exit;
}
function json(mixed $datos, int $codigo = 200): never
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function no_encontrado(): never { pagina('error', ['titulo' => 'No está aquí'], 404); exit; }
function datos_js(string $id, mixed $d): string
{
    return '<script type="application/json" id="' . e($id) . '">' . json_encode($d, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
}

// ---------- Entrada ----------
function campo(string $n, int $max = 200, ?array $de = null): string
{
    $v = ($de ?? $_POST)[$n] ?? '';
    if (!is_string($v)) return '';
    $v = preg_replace('/[^\P{C}\n\t]/u', '', str_replace("\r\n", "\n", $v)) ?? '';
    return mb_substr(trim($v), 0, $max);
}
function opcion(string $n, array $validas, string $defecto = '', ?array $de = null): string
{
    $v = campo($n, 40, $de);
    return array_key_exists($v, $validas) ? $v : $defecto;
}
function marcado(string $n): int { return empty($_POST[$n]) ? 0 : 1; }
function coordenada(string $n, ?array $de = null): ?float
{
    $v = ($de ?? $_POST)[$n] ?? '';
    return is_string($v) && is_numeric($v) ? round((float) $v, 6) : null;
}
function correo_valido(string $c): bool { return (bool) filter_var($c, FILTER_VALIDATE_EMAIL) && strlen($c) <= 160; }
function telefono(string $t): string
{
    $t = preg_replace('/[^\d+]/', '', $t) ?? '';
    return preg_match('/^\+?\d{9,15}$/', $t) ? $t : '';
}
function tel_bonito(?string $t): string
{
    $n = preg_replace('/^(\+34|0034)/', '', (string) $t) ?? '';
    return preg_match('/^\d{9}$/', $n) ? substr($n, 0, 3) . ' ' . substr($n, 3, 3) . ' ' . substr($n, 6) : (string) $t;
}
function tel_internacional(?string $t): string
{
    $n = preg_replace('/\D/', '', preg_replace('/^00/', '', (string) $t) ?? '') ?? '';
    return strlen($n) === 9 ? '34' . $n : $n;
}
function web_valida(string $u): string
{
    if ($u === '') return '';
    if (!preg_match('~^https?://~i', $u)) $u = 'https://' . $u;
    return filter_var($u, FILTER_VALIDATE_URL) ? mb_substr($u, 0, 200) : '';
}
/** Fecha y hora locales del formulario, nunca en el futuro ni hace más de dos años. */
function fecha_form(string $n): string
{
    $v = campo($n, 20);
    $t = $v === '' ? false : strtotime(str_replace('T', ' ', $v));
    if ($t === false || $t > time()) $t = time();
    if ($t < strtotime('-2 years')) $t = strtotime('-2 years');
    return date('Y-m-d H:i:s', $t);
}

// ---------- Textos ----------
function slug(string $t): string
{
    $t = strtr(mb_strtolower($t), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n', 'à' => 'a', 'è' => 'e', 'ç' => 'c']);
    return trim(preg_replace('/[^a-z0-9]+/', '-', $t) ?? '', '-');
}
function hace(string $f): string
{
    $s = max(0, time() - strtotime($f));
    if ($s < 90) return 'ahora mismo';
    if ($s < 3600) return 'hace ' . round($s / 60) . ' min';
    if ($s < 86400) { $h = (int) round($s / 3600); return "hace $h " . ($h === 1 ? 'hora' : 'horas'); }
    $d = (int) floor((strtotime('today') - strtotime(date('Y-m-d', strtotime($f)))) / 86400);
    if ($d <= 1) return 'ayer';
    if ($d < 31) return "hace $d días";
    return 'el ' . fecha($f);
}
function fecha(string $f, bool $hora = false): string
{
    static $m = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $t = strtotime($f);
    return date('j', $t) . ' de ' . $m[(int) date('n', $t) - 1] . (date('Y', $t) !== date('Y') ? ' de ' . date('Y', $t) : '') . ($hora ? ', ' . date('H:i', $t) : '');
}
function km(?float $k): string
{
    if ($k === null) return '';
    if ($k < 1) return max(50, (int) round($k * 1000, -1)) . ' m';
    return str_replace('.', ',', (string) ($k < 10 ? round($k, 1) : round($k))) . ' km';
}
function plural(int $n, string $uno, string $varios): string { return $n . ' ' . ($n === 1 ? $uno : $varios); }
function lista_colores(?string $c): array { return array_values(array_intersect(explode(',', (string) $c), array_keys(COLORES))); }
function nombres_colores(?string $c): string { return implode(', ', array_map(fn($k) => mb_strtolower(COLORES[$k][0]), lista_colores($c))); }

// ---------- Seguridad ----------
function codigo(int $n = 7): string
{
    $a = 'abcdefghjkmnpqrstuvwxyz23456789';
    for ($s = '', $i = 0; $i < $n; $i++) $s .= $a[random_int(0, strlen($a) - 1)];
    return $s;
}
function ficha(): string { return bin2hex(random_bytes(20)); }
/** Dirección de quien visita. Si la petición llega por el proxy del propio servidor, se lee la que este apunta. */
function ip(): string
{
    $r = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $local = $r === ($_SERVER['SERVER_ADDR'] ?? '-') || !filter_var($r, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    if (!$local) return $r;
    $x = trim((string) ($_SERVER['HTTP_X_REAL_IP'] ?? ''));
    if ($x === '') { $l = explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')); $x = trim(end($l)); }
    return filter_var($x, FILTER_VALIDATE_IP) ? $x : $r;
}
function ip_anonima(): string { return substr(hash_hmac('sha256', ip(), (string) config('secreto')), 0, 32); }

/** Devuelve false cuando se supera el máximo de usos en la ventana indicada. */
function permitido(string $que, int $max, int $segundos): bool
{
    $k = substr($que, 0, 40) . ':' . ip_anonima();
    $f = fila('SELECT cuenta, caduca FROM limites WHERE clave = ?', [$k]);
    if (!$f || $f['caduca'] < ahora()) {
        ejecutar('DELETE FROM limites WHERE clave = ?', [$k]);
        try { ejecutar('INSERT INTO limites (clave, cuenta, caduca) VALUES (?, 1, ?)', [$k, ahora("+$segundos seconds")]); } catch (PDOException) {}
        return true;
    }
    if ((int) $f['cuenta'] >= $max) return false;
    ejecutar('UPDATE limites SET cuenta = cuenta + 1 WHERE clave = ?', [$k]);
    return true;
}
/** Trampa para robots: campo oculto relleno o formulario enviado en menos de dos segundos. */
function parece_robot(): bool
{
    if (campo('web_personal') !== '') return true;
    $t = (int) campo('momento', 12);
    return $t > 0 && time() - $t < 2;
}
function campos_ocultos(): string
{
    return '<input type="hidden" name="_f" value="' . e(firma_form()) . '"><input type="hidden" name="momento" value="' . time() . '">'
        . '<div class="trampa" aria-hidden="true"><label>No rellenes esto <input type="text" name="web_personal" tabindex="-1" autocomplete="off"></label></div>';
}
function cabeceras_seguridad(): void
{
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob: https://tile.openstreetmap.org https://www.ign.es; style-src 'self' 'unsafe-inline'; script-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'");
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-cache');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(self), camera=(self), microphone=(), payment=()');
    if (es_https()) header('Strict-Transport-Security: max-age=15552000');
    header_remove('X-Powered-By');
}

// ---------- Iconos (trazo de 24 px) ----------
function icono(string $n): string
{
    static $d = [
        'casa' => '<path d="M4 11l8-7 8 7v8a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 19z"/><path d="M9.5 20.5v-6h5v6"/>',
        'mapa' => '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'camara' => '<path d="M3.5 8.5A1.5 1.5 0 0 1 5 7h2.5l1.5-2.5h6L16.5 7H19a1.5 1.5 0 0 1 1.5 1.5v9A1.5 1.5 0 0 1 19 19H5a1.5 1.5 0 0 1-1.5-1.5z"/><circle cx="12" cy="13" r="3.5"/>',
        'bajar' => '<path d="M12 4v11M7.5 11l4.5 4.5L16.5 11M5 20h14"/>',
        'galeria' => '<rect x="3.5" y="4.5" width="17" height="15" rx="2"/><circle cx="9" cy="10" r="1.7"/><path d="M4 17l5-4.5 3.5 3L16 12l4.5 4.5"/>',
        'corazon' => '<path d="M12 20S3.5 15 3.5 9A4.5 4.5 0 0 1 12 7a4.5 4.5 0 0 1 8.5 2c0 6-8.5 11-8.5 11z"/>',
        'refugio' => '<path d="M3.5 20.5V9h3V6.5h3V9h5V6.5h3V9h3v11.5z"/><path d="M9.5 20.5V16a2.5 2.5 0 0 1 5 0v4.5"/>',
        'mas' => '<path d="M12 5v14M5 12h14"/>', 'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>', 'cerrar' => '<path d="M6 6l12 12M18 6L6 18"/>',
        'punto' => '<circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="7.5"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/>',
        'buscar' => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>',
        'tel' => '<path d="M6 3.5h3l1.5 4.5-2 1.5a12 12 0 0 0 6 6l1.5-2 4.5 1.5v3A2.5 2.5 0 0 1 18 20.5C10 20 4 14 3.5 6A2.5 2.5 0 0 1 6 3.5z"/>',
        'chat' => '<path d="M4 20l1.3-4A8 8 0 1 1 8.5 19z"/><path d="M9 10.5h6M9 13.5h4"/>',
        'correo' => '<rect x="3.5" y="5.5" width="17" height="13" rx="1.5"/><path d="M4 7l8 6 8-6"/>',
        'compartir' => '<circle cx="6.5" cy="12" r="2.5"/><circle cx="17" cy="6" r="2.5"/><circle cx="17" cy="18" r="2.5"/><path d="M8.8 10.8l6-3.5M8.8 13.2l6 3.5"/>',
        'imprimir' => '<path d="M7 9V4h10v5M7 17H4.5v-6.5A1.5 1.5 0 0 1 6 9h12a1.5 1.5 0 0 1 1.5 1.5V17H17"/><path d="M7 14h10v6H7z"/>',
        'ruta' => '<path d="M20.5 3.5L3.5 10.5l7 3 3 7z"/>', 'ojo' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.8"/>',
        'web' => '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c5 5 5 12 0 17-5-5-5-12 0-17z"/>', 'campana' => '<path d="M5 17h14l-1.5-2.5V10a5.5 5.5 0 0 0-11 0v4.5z"/><path d="M10 20h4"/>',
        'lista' => '<path d="M9 6.5h11M9 12h11M9 17.5h11M4.5 6.5h.01M4.5 12h.01M4.5 17.5h.01"/>', 'bandera' => '<path d="M6 21V4h11l-2 4 2 4H6"/>', 'bien' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>', 'reloj' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3.5 2"/>',
        'alerta' => '<path d="M12 4L2.8 20h18.4z"/><path d="M12 10v4.5M12 17.2h.01"/>',
    ];
    return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">' . ($d[$n] ?? '') . '</svg>';
}
