<?php
declare(strict_types=1);

const VISIBLES = "estado IN ('activo', 'reunido')";

function aviso_por_codigo(string $c): ?array { return preg_match('/^[a-z0-9]{5,12}$/', $c) ? fila('SELECT * FROM avisos WHERE codigo = ?', [$c]) : null; }
function aviso_ruta(array $a): string { return "/aviso/$a[codigo]"; }
function aviso_gestion(array $a): string { return "/gestionar/$a[codigo]/$a[ficha]"; }
function aviso_titulo(array $a): string
{
    $que = trim(ESPECIES[$a['especie']] . ($a['raza'] ? ' ' . mb_strtolower($a['raza']) : ''));
    if ($a['nombre']) return $a['nombre'];
    return $que . ($a['colores'] ? ' ' . explode(', ', nombres_colores($a['colores']))[0] : '');
}
/** «Se busca a Luna en Plasencia», para compartir y para los correos. */
function aviso_frase(array $a): string
{
    $en = $a['municipio'] ? ' en ' . $a['municipio'] : '';
    $e = mb_strtolower(ESPECIES[$a['especie']]);
    return match ($a['tipo']) {
        'perdido' => ($a['nombre'] ? "Se busca a $a[nombre], $e" : "Se busca $e") . $en,
        'visto' => "Han visto un $e suelto$en",
        default => "Han encontrado un $e$en: ¿es tuyo?",
    };
}

/** Lista con filtros. Con coordenadas, ordena por cercanía. */
function buscar_avisos(array $f, int $max = 24, int $salta = 0): array
{
    $w = ["a.estado = 'activo'"]; $p = [];
    if (!empty($f['tipo'])) { $w[] = 'a.tipo = ?'; $p[] = $f['tipo']; }
    if (!empty($f['especie'])) { $w[] = 'a.especie = ?'; $p[] = $f['especie']; }
    if (!empty($f['municipio'])) { $w[] = 'a.municipio = ?'; $p[] = $f['municipio']; }
    if (!empty($f['q'])) {
        $w[] = '(a.nombre LIKE ? OR a.raza LIKE ? OR a.descripcion LIKE ? OR a.direccion LIKE ? OR a.codigo = ?)';
        $l = '%' . addcslashes($f['q'], '%_\\') . '%';
        array_push($p, $l, $l, $l, $l, mb_strtolower($f['q']));
    }
    $cerca = isset($f['lat'], $f['lng']);
    if ($cerca) { [$c, $q] = caja($f['lat'], $f['lng'], $f['radio'] ?? 20); $w[] = preg_replace('/\b(lat|lng)\b/', 'a.$1', $c); array_push($p, ...$q); }
    $sql = 'SELECT a.*, (SELECT COUNT(*) FROM avistamientos v WHERE v.aviso_id = a.id AND v.estado = \'visible\') AS pistas FROM avisos a WHERE ' . implode(' AND ', $w) . ' ORDER BY a.renovado DESC, a.id DESC';
    if ($cerca) {
        $r = filas($sql . ' LIMIT 500', $p);
        foreach ($r as &$x) $x['km'] = distancia($f['lat'], $f['lng'], (float) $x['lat'], (float) $x['lng']);
        unset($x);
        $r = array_values(array_filter($r, fn($x) => $x['km'] <= ($f['radio'] ?? 20)));
        usort($r, fn($a, $b) => $a['km'] <=> $b['km']);
        return con_portada(array_slice($r, $salta, $max), 'aviso');
    }
    return con_portada(filas("$sql LIMIT $max OFFSET $salta", $p), 'aviso');
}

/** Posibles coincidencias: perdidos contra vistos y encontrados, por especie, zona, fechas y aspecto. */
function coincidencias(array $a, int $max = 6, int $minimo = 45): array
{
    $contra = $a['tipo'] === 'perdido' ? "('visto', 'encontrado')" : "('perdido')";
    [$c, $p] = caja((float) $a['lat'], (float) $a['lng'], 45);
    $r = [];
    foreach (filas("SELECT * FROM avisos WHERE estado = 'activo' AND tipo IN $contra AND especie = ? AND id <> ? AND $c LIMIT 400", [$a['especie'], $a['id'], ...$p]) as $b) {
        [$per, $vis] = $a['tipo'] === 'perdido' ? [$a, $b] : [$b, $a];
        $dias = (strtotime($vis['fecha']) - strtotime($per['fecha'])) / 86400;
        if ($dias < -1) continue; // visto antes de perderse
        $k = distancia((float) $a['lat'], (float) $a['lng'], (float) $b['lat'], (float) $b['lng']);
        $alcance = min(45, 6 + max(0, $dias) * 2); // cuanto más tiempo, más lejos puede estar
        if ($k > $alcance) continue;
        $n = 40 * (1 - $k / ($alcance + .1)) + 10;
        $ca = lista_colores($a['colores']); $cb = lista_colores($b['colores']);
        if ($ca && $cb) $n += ($x = count(array_intersect($ca, $cb))) ? 18 + 8 * min(2, $x - 1) : -18;
        if ($a['tamano'] && $b['tamano']) $n += $a['tamano'] === $b['tamano'] ? 12 : (in_array('mediano', [$a['tamano'], $b['tamano']], true) ? -4 : -25);
        $sx = ['macho', 'hembra'];
        if (in_array($a['sexo'], $sx, true) && in_array($b['sexo'], $sx, true)) $n += $a['sexo'] === $b['sexo'] ? 6 : -18;
        if ($a['raza'] && $b['raza']) { similar_text(slug($a['raza']), slug($b['raza']), $pc); $n += $pc > 70 ? 16 : 0; }
        if ($dias <= 3) $n += 6;
        if ($n >= $minimo) $r[] = $b + ['km' => $k, 'puntos' => (int) min(99, $n)];
    }
    usort($r, fn($x, $y) => $y['puntos'] <=> $x['puntos']);
    return con_portada(array_slice($r, 0, $max), 'aviso');
}

/** Tras publicar: avisa a dueños con posible coincidencia y a quien vigila la zona. */
function difundir(array $a): void
{
    $yo = mb_strtolower((string) $a['email']);
    foreach (coincidencias($a, 8, 55) as $b) {
        if ($a['tipo'] !== 'perdido' && $b['email'] && mb_strtolower($b['email']) !== $yo) {
            enviar($b['email'], 'Puede que hayan visto a ' . ($b['nombre'] ?: 'tu mascota'), '¿Es ' . ($b['nombre'] ? e($b['nombre']) : 'tu mascota') . '?',
                '<p>Acaban de publicar un aviso que se parece al tuyo, a ' . km($b['km']) . ' de donde se perdió.</p><p><strong>' . e(aviso_frase($a)) . '</strong><br>' . e($a['direccion']) . ', ' . fecha($a['fecha'], true) . '</p><p>Mira la foto cuanto antes. Si no es, no tienes que hacer nada.</p>',
                ['Ver la foto', url_abs(aviso_ruta($a))]);
        }
    }
    [$c, $p] = caja((float) $a['lat'], (float) $a['lng'], 50);
    foreach (filas("SELECT * FROM alertas WHERE confirmada = 1 AND (especie = '' OR especie IS NULL OR especie = ?) AND $c", [$a['especie'], ...$p]) as $s) {
        $k = distancia((float) $s['lat'], (float) $s['lng'], (float) $a['lat'], (float) $a['lng']);
        if ($k > (int) $s['radio'] || mb_strtolower($s['email']) === $yo) continue;
        enviar($s['email'], aviso_frase($a), e(aviso_frase($a)), '<p>' . e($a['direccion']) . ', a ' . km($k) . ' de la zona que vigilas.</p><p>' . parrafos(mb_substr((string) $a['descripcion'], 0, 400)) . '</p><p style="font-size:14px;color:#7a6a5c">¿No quieres más avisos? <a href="' . e(url_abs('/alertas/baja/' . $s['ficha'])) . '">Darme de baja</a></p>', ['Ver el aviso', url_abs(aviso_ruta($a))], null, 2);
    }
}
function borrar_aviso(array $a): void
{
    borrar_fotos('aviso', (int) $a['id']);
    foreach (filas('SELECT id FROM avistamientos WHERE aviso_id = ?', [$a['id']]) as $v) borrar_fotos('pista', (int) $v['id']);
    ejecutar('DELETE FROM avistamientos WHERE aviso_id = ?', [$a['id']]);
    ejecutar("DELETE FROM mensajes WHERE de = 'aviso' AND de_id = ?", [$a['id']]);
    ejecutar('DELETE FROM avisos WHERE id = ?', [$a['id']]);
}
/** Datos mínimos para los mapas. */
function para_mapa(array $l): array
{
    return array_map(fn($a) => ['tipo' => $a['tipo'], 'lat' => (float) $a['lat'], 'lng' => (float) $a['lng'], 't' => aviso_titulo($a), 's' => ESPECIES[$a['especie']] . ', ' . hace($a['fecha']), 'f' => foto_url($a['foto'] ?? null, true), 'u' => url(aviso_ruta($a))], $l);
}
