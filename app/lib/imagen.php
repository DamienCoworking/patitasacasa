<?php
declare(strict_types=1);

const FOTO_MAX = 1400;
const FOTO_MINI = 560;

function carpeta_fotos(): string { return PUBLICO . '/uploads'; }
function foto_url(?string $archivo, bool $mini = false): string
{
    if (!$archivo) return recurso('img/sin-foto.svg');
    return url('uploads/' . ($mini ? version_foto($archivo, '_m') : $archivo));
}
function version_foto(string $archivo, string $sufijo): string { return preg_replace('/\.(jpg|webp)$/', "$sufijo.$1", $archivo) ?? $archivo; }
function admite_webp(): bool { return function_exists('imagewebp') && function_exists('imagecreatefromwebp'); }
/** WhatsApp y Facebook prefieren JPG: la versión para compartir se crea la primera vez que la piden. */
function foto_compartir(?string $archivo): ?string { return $archivo ? url_abs('compartir/' . preg_replace('/\.\w+$/', '', $archivo) . '.jpg') : null; }
function fotos(string $de, int $id): array { return filas('SELECT * FROM fotos WHERE de = ? AND de_id = ? ORDER BY orden, id', [$de, $id]); }
/** Añade «foto» (la primera) a cada elemento de una lista sin hacer una consulta por fila. */
function con_portada(array $lista, string $de): array
{
    if (!$lista) return [];
    $ids = array_map(fn($x) => (int) $x['id'], $lista);
    $por = [];
    foreach (filas('SELECT * FROM fotos WHERE de = ? AND de_id IN (' . implode(',', $ids) . ') ORDER BY orden DESC, id DESC', [$de]) as $f) $por[$f['de_id']] = $f;
    foreach ($lista as &$x) $x['foto'] = $por[$x['id']]['archivo'] ?? null;
    return $lista;
}

/** Guarda las fotos subidas (campo «fotos[]»). Siempre se vuelven a codificar: así se borran los datos GPS y cualquier contenido extraño. */
function guardar_fotos(string $campo, string $de, int $id, int $max): array
{
    $errores = [];
    $hay = (int) valor('SELECT COUNT(*) FROM fotos WHERE de = ? AND de_id = ?', [$de, $id]);
    // Las que ya se subieron mientras se rellenaba el formulario solo hay que asignarlas
    foreach (fotos_subidas() as $f) {
        if ($hay >= $max) { borrar_foto($f); continue; }
        actualizar('fotos', (int) $f['id'], ['de' => $de, 'de_id' => $id, 'orden' => $hay++]);
    }
    $s = $_FILES[$campo] ?? null;
    if (!$s || !is_array($s['name'])) return $errores;
    foreach ($s['tmp_name'] as $i => $tmp) {
        if ($s['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        if ($hay >= $max) { $errores[] = "Máximo $max fotos."; break; }
        if ($s['error'][$i] !== UPLOAD_ERR_OK || !is_uploaded_file($tmp) || $s['size'][$i] > 15 * 1048576) { $errores[] = 'Una foto pesa demasiado o no ha llegado bien.'; continue; }
        $f = procesar_foto($tmp);
        if (!$f) { $errores[] = 'Una de las fotos no se puede leer. Prueba con JPG o PNG.'; continue; }
        insertar('fotos', ['de' => $de, 'de_id' => $id, 'archivo' => $f[0], 'ancho' => $f[1], 'alto' => $f[2], 'orden' => $hay++]);
    }
    return $errores;
}
function firma_foto(int $id): string { return $id . '.' . substr(hash_hmac('sha256', "foto|$id", (string) config('secreto')), 0, 24); }
/** Fotos subidas por adelantado que vienen en el formulario, comprobando su firma. */
function fotos_subidas(): array
{
    $r = [];
    foreach (array_slice((array) ($_POST['subidas'] ?? []), 0, 12) as $x) {
        $id = is_string($x) && ctype_digit($n = strstr($x, '.', true) ?: '') ? (int) $n : 0; // nunca (int) del texto entero: «12.3e4…» se leería como exponente
        if ($id && hash_equals(firma_foto($id), $x) && ($f = fila("SELECT * FROM fotos WHERE id = ? AND de = 'temporal'", [$id]))) $r[] = $f;
    }
    return $r;
}
function hay_fotos(): bool { return (bool) array_filter((array) ($_FILES['fotos']['error'] ?? []), fn($e) => $e === UPLOAD_ERR_OK) || fotos_subidas(); }
function procesar_foto(string $tmp): ?array
{
    $i = @getimagesize($tmp);
    if (!$i || $i[0] < 40 || $i[1] < 40 || $i[0] * $i[1] > 60000000) return null;
    @ini_set('memory_limit', '512M');
    $im = match ($i[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
        IMAGETYPE_PNG => @imagecreatefrompng($tmp),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
        default => false,
    };
    if (!$im) return null;
    if ($i[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $g = [3 => 180, 6 => -90, 8 => 90][(int) ((@exif_read_data($tmp) ?: [])['Orientation'] ?? 1)] ?? 0;
        if ($g) $im = imagerotate($im, $g, 0);
    }
    $webp = admite_webp();
    $n = date('ym') . '-' . bin2hex(random_bytes(9)) . ($webp ? '.webp' : '.jpg');
    $guardar = fn(GdImage $i, string $a, int $q) => $webp ? imagewebp($i, carpeta_fotos() . "/$a", $q) : imagejpeg($i, carpeta_fotos() . "/$a", $q + 4);
    $g = reducir($im, FOTO_MAX);
    if (!$guardar($g, $n, 78)) return null;
    $guardar(reducir($g, FOTO_MINI), version_foto($n, '_m'), 72);
    return [$n, imagesx($g), imagesy($g)];
}
function reducir(GdImage $im, int $max): GdImage
{
    $w = imagesx($im); $h = imagesy($im);
    $k = min(1, $max / max($w, $h));
    $nw = max(1, (int) round($w * $k)); $nh = max(1, (int) round($h * $k));
    $o = imagecreatetruecolor($nw, $nh);
    imagefill($o, 0, 0, imagecolorallocate($o, 255, 255, 255));
    imagecopyresampled($o, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imageinterlace($o, true);
    return $o;
}
function borrar_foto(array $f): void
{
    foreach ([$f['archivo'], version_foto($f['archivo'], '_m'), preg_replace('/\.\w+$/', '_c.jpg', $f['archivo'])] as $a) @unlink(carpeta_fotos() . '/' . basename((string) $a));
    ejecutar('DELETE FROM fotos WHERE id = ?', [$f['id']]);
}
function borrar_fotos(string $de, int $id): void { foreach (fotos($de, $id) as $f) borrar_foto($f); }
