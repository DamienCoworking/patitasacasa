<?php
declare(strict_types=1);

function sesion(): void
{
    if (session_status() === PHP_SESSION_ACTIVE || PHP_SAPI === 'cli') return;
    $d = ALMACEN . '/sesiones';
    if (!is_dir($d)) @mkdir($d, 0700, true);
    if (is_writable($d)) session_save_path($d);
    ini_set('session.gc_maxlifetime', '2592000');
    ini_set('session.use_strict_mode', '1');
    session_name('patitas');
    session_set_cookie_params(['lifetime' => 2592000, 'path' => base() . '/', 'secure' => es_https(), 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
/**
 * Firma de los formularios: una cookie al azar y su HMAC en el formulario.
 * No abre sesión, porque cada sesión es un archivo y el alojamiento limita cuántos puede haber.
 */
function firma_form(): string
{
    $c = (string) ($_COOKIE['patitas_f'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $c)) {
        $c = $_COOKIE['patitas_f'] = bin2hex(random_bytes(16));
        if (!headers_sent()) setcookie('patitas_f', $c, ['path' => base() . '/', 'secure' => es_https(), 'httponly' => true, 'samesite' => 'Lax']);
    }
    return hash_hmac('sha256', "form|$c", (string) config('secreto'));
}
function exigir_firma(): void
{
    if (empty($_COOKIE['patitas_f']) || !hash_equals(firma_form(), campo('_f', 64))) {
        if (isset($_SERVER['HTTP_X_FOTO'])) json(['error' => 'La página ha caducado. Recárgala.'], 419);
        pagina('error', ['titulo' => 'La página ha caducado', 'texto' => 'Vuelve atrás, recarga la página y envía de nuevo el formulario. No hemos guardado nada.'], 419);
        exit;
    }
}
function avisar(string $texto, string $clase = 'bien'): void { sesion(); $_SESSION['avisos'][] = [$clase, $texto]; }
function avisos_pendientes(): array
{
    if (!isset($_COOKIE['patitas'])) return [];
    sesion();
    $a = $_SESSION['avisos'] ?? [];
    unset($_SESSION['avisos']);
    if (!$_SESSION) { // ya no hace falta: se borra el archivo
        session_destroy();
        if (!headers_sent()) setcookie('patitas', '', ['expires' => 1, 'path' => base() . '/']);
    }
    return $a;
}
function usuario(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = null;
        if (isset($_COOKIE['patitas'])) {
            sesion();
            if (!empty($_SESSION['usuario'])) $u = fila('SELECT * FROM usuarios WHERE id = ? AND activo = 1', [$_SESSION['usuario']]);
        }
    }
    return $u;
}
function entrar(array $u): void
{
    sesion();
    session_regenerate_id(true);
    $_SESSION['usuario'] = (int) $u['id'];
    actualizar('usuarios', (int) $u['id'], ['ultimo' => ahora()]);
}
function salir(): void { sesion(); $_SESSION = []; session_regenerate_id(true); }
function exigir_rol(string $rol): array
{
    $u = usuario();
    if (!$u) { sesion(); $_SESSION['volver'] = substr((string) ($_SERVER['REQUEST_URI'] ?? ''), strlen(base())); ir('/entrar'); }
    if ($rol === 'admin' && $u['rol'] !== 'admin') no_encontrado();
    return $u;
}
/** Enlace de un solo uso para crear o cambiar la contraseña. */
function crear_enlace_clave(int $id, string $dura = '+7 days'): string
{
    $f = ficha();
    actualizar('usuarios', $id, ['ficha' => hash('sha256', $f), 'ficha_caduca' => ahora($dura)]);
    return url_abs("/clave/$f");
}
