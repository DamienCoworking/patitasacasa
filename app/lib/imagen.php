<?php
declare(strict_types=1);

const FOTO_MAX = 1400;
const FOTO_MINI = 640;

function carpeta_fotos(): string { return PUBLICO . '/uploads'; }
function foto_url(?string $archivo, bool $mini = false): string
{
    if (!$archivo) return recurso('img/sin-foto.svg');
    return url('uploads/' . ($mini ? str_replace('.jpg', '_m.jpg', $archivo) : $archivo));
}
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
    $s = $_FILES[$campo] ?? null;
    if (!$s || !is_array($s['name'])) return $errores;
    $hay = (int) valor('SELECT COUNT(*) FROM fotos WHERE de = ? AND de_id = ?', [$de, $id]);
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
    $n = date('ym') . '-' . bin2hex(random_bytes(9)) . '.jpg';
    $g = reducir($im, FOTO_MAX);
    if (!imagejpeg($g, carpeta_fotos() . '/' . $n, 82)) return null;
    imagejpeg(reducir($im, FOTO_MINI), carpeta_fotos() . '/' . str_replace('.jpg', '_m.jpg', $n), 78);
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
    foreach ([$f['archivo'], str_replace('.jpg', '_m.jpg', $f['archivo'])] as $a) @unlink(carpeta_fotos() . '/' . basename($a));
    ejecutar('DELETE FROM fotos WHERE id = ?', [$f['id']]);
}
function borrar_fotos(string $de, int $id): void { foreach (fotos($de, $id) as $f) borrar_foto($f); }
