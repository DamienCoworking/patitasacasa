<?php
declare(strict_types=1);

/** Todo lo de direcciones: CartoCiudad (callejero oficial del Estado) limitado a la provincia de Cáceres. */
const CARTOCIUDAD = 'https://www.cartociudad.es/geocoder/api/geocoder/';
const LIMITES = ['s' => 38.95, 'n' => 40.55, 'o' => -7.60, 'e' => -4.90];

function municipios(): array
{
    static $m = null;
    return $m ??= json_decode((string) file_get_contents(RAIZ . '/app/data/municipios.json'), true);
}
function distancia(float $a, float $b, float $c, float $d): float
{
    $r = M_PI / 180;
    $h = sin(($c - $a) * $r / 2) ** 2 + cos($a * $r) * cos($c * $r) * sin(($d - $b) * $r / 2) ** 2;
    return 12742 * asin(min(1, sqrt($h)));
}
function en_provincia(?float $lat, ?float $lng): bool
{
    return $lat !== null && $lng !== null && $lat > LIMITES['s'] && $lat < LIMITES['n'] && $lng > LIMITES['o'] && $lng < LIMITES['e'];
}
function municipio_cercano(float $lat, float $lng): array
{
    $mejor = null; $min = INF;
    foreach (municipios() as $m) { $d = distancia($lat, $lng, $m['lat'], $m['lng']); if ($d < $min) { $min = $d; $mejor = $m; } }
    return $mejor;
}
/** Condición SQL aproximada para un radio en km (se afina después con distancia()). */
function caja(float $lat, float $lng, float $km): array
{
    $dl = $km / 110.6; $dg = $km / (111.3 * cos($lat * M_PI / 180));
    return ['lat BETWEEN ? AND ? AND lng BETWEEN ? AND ?', [$lat - $dl, $lat + $dl, $lng - $dg, $lng + $dg]];
}

function pedir_json(string $url, int $espera = 6): ?array
{
    $ua = 'PatitasACasa/' . VERSION . ' (' . (PHP_SAPI === 'cli' ? 'cli' : origen()) . ')';
    if (function_exists('curl_init')) {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $espera, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_FOLLOWLOCATION => true, CURLOPT_USERAGENT => $ua, CURLOPT_ENCODING => '']);
        $r = curl_exec($c);
        $ok = curl_getinfo($c, CURLINFO_HTTP_CODE) === 200;
        curl_close($c);
    } else {
        $r = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => $espera, 'user_agent' => $ua]]));
        $ok = $r !== false;
    }
    if (!$ok || !is_string($r) || $r === '') return null;
    $d = json_decode($r, true);
    return is_array($d) ? $d : null;
}
/** Varias peticiones a la vez; devuelve null en las que fallan. */
function pedir_varios(array $urls, int $espera = 5): array
{
    if (!function_exists('curl_multi_init')) return array_map(fn($u) => pedir_json($u, $espera), $urls);
    $m = curl_multi_init(); $c = [];
    foreach ($urls as $k => $u) {
        $c[$k] = curl_init($u);
        curl_setopt_array($c[$k], [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $espera, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_USERAGENT => 'PatitasACasa/' . VERSION, CURLOPT_ENCODING => '']);
        curl_multi_add_handle($m, $c[$k]);
    }
    do { $e = curl_multi_exec($m, $vivos); if ($vivos) curl_multi_select($m, 1); } while ($vivos && $e === CURLM_OK);
    $r = [];
    foreach ($c as $k => $h) {
        $d = curl_getinfo($h, CURLINFO_HTTP_CODE) === 200 ? json_decode((string) curl_multi_getcontent($h), true) : null;
        $r[$k] = is_array($d) ? $d : null;
        curl_multi_remove_handle($m, $h); curl_close($h);
    }
    curl_multi_close($m);
    return $r;
}
/** «calle mayor, truj» → ['calle mayor', 'Trujillo']. Sin pueblo al final devuelve null. */
function separar_pueblo(string $q): array
{
    $coma = strrpos($q, ',');
    $corte = $coma !== false ? [[trim(substr($q, 0, $coma)), trim(substr($q, $coma + 1))]] : [];
    if (!$corte) { $p = explode(' ', $q); for ($i = max(1, count($p) - 5); $i < count($p); $i++) $corte[] = [implode(' ', array_slice($p, 0, $i)), implode(' ', array_slice($p, $i))]; }
    foreach ($corte as [$calle, $pueblo]) {
        $s = slug($pueblo);
        if (strlen($s) < ($coma !== false ? 2 : 4) || mb_strlen($calle) < 3) continue;
        $va = array_values(array_filter(municipios(), fn($m) => str_starts_with(slug($m['n']), $s)));
        usort($va, fn($a, $b) => strlen($a['n']) <=> strlen($b['n']));
        if ($va) return [$calle, $va[0]['n']];
    }
    return [$q, null];
}
function con_cache(string $clave, int $dias, callable $f): mixed
{
    $k = substr($clave, 0, 12) . ':' . sha1($clave);
    $c = fila('SELECT valor FROM cache WHERE clave = ? AND caduca > ?', [$k, ahora()]);
    if ($c) return json_decode($c['valor'], true);
    $v = $f();
    if ($v !== null) {
        ejecutar('DELETE FROM cache WHERE clave = ?', [$k]);
        try { ejecutar('INSERT INTO cache (clave, valor, caduca) VALUES (?, ?, ?)', [$k, json_encode($v, JSON_UNESCAPED_UNICODE), ahora("+$dias days")]); } catch (PDOException) {}
    }
    return $v;
}
/** «CALLE PINTORES» → «Calle Pintores», «CALLE TORO PINTAO (DEL)» → «Calle del Toro Pintao» */
function calle_bonita(string $t): string
{
    $t = trim($t);
    if (preg_match('/^(\S+)\s+(.+?)\s+\((DEL|DE LA|DE LOS|DE LAS|DE|LA|EL|LOS|LAS)\)$/u', $t, $m)) $t = "$m[1] $m[3] $m[2]";
    $p = explode(' ', mb_strtolower($t));
    foreach ($p as $i => $w) {
        if ($i && in_array($w, ['de', 'del', 'la', 'las', 'los', 'el', 'y', 'a', 'en', 'e'], true)) continue;
        if (preg_match('/^(m{0,3}(cm|cd|d?c{0,3})(xc|xl|l?x{0,3})(ix|iv|v?i{1,3}|v|x))$/', $w) && mb_strlen($w) > 1) { $p[$i] = mb_strtoupper($w); continue; }
        $p[$i] = preg_replace_callback('/(^|[-(\'.])(\p{L})/u', fn($m) => $m[1] . mb_strtoupper($m[2]), $w);
    }
    return implode(' ', $p);
}

/** Sugerencias mientras se escribe: pueblos, calles y portales de la provincia. */
function sugerir(string $q, ?float $lat = null, ?float $lng = null): array
{
    $q = trim(preg_replace('/\s+/', ' ', $q) ?? '');
    if (mb_strlen($q) < 2) return [];
    $s = slug($q);
    $pueblos = [];
    foreach (municipios() as $m) {
        $n = slug($m['n']);
        if (str_starts_with($n, $s) || str_contains("-$n", "-$s")) $pueblos[] = ['t' => $m['n'], 's' => 'Todo el municipio', 'm' => $m['n'], 'lat' => $m['lat'], 'lng' => $m['lng'], 'zona' => true, '_' => str_starts_with($n, $s) ? 0 : 1];
    }
    usort($pueblos, fn($a, $b) => [$a['_'], strlen($a['t'])] <=> [$b['_'], strlen($b['t'])]);
    $pueblos = array_slice($pueblos, 0, 3);
    $calles = [];
    if (mb_strlen($q) >= 3) {
        [$calle, $pueblo] = separar_pueblo($q);
        $aqui = $lat !== null && $lng !== null ? municipio_cercano($lat, $lng)['n'] : 'Cáceres';
        // Tres búsquedas a la vez: en el pueblo escrito al final, en el de la persona (o la capital) y en toda la provincia
        $r = con_cache('calle|' . mb_strtolower("$q|$aqui"), 30, function () use ($q, $calle, $pueblo, $aqui) {
            $base = ['limit' => 20, 'provincia_filter' => 'Cáceres', 'no_process' => 'municipio,expendeduria,punto_recarga_electrica,refcatastral'];
            $u = fn(array $p) => CARTOCIUDAD . 'candidates?' . http_build_query($p + $base);
            $buscar = ['aqui' => $u(['q' => $q, 'municipio_filter' => $aqui]), 'todo' => $u(['q' => $q])];
            if ($pueblo) $buscar['pueblo'] = $u(['q' => $calle, 'municipio_filter' => $pueblo]);
            $d = pedir_varios($buscar);
            if (!array_filter($d, fn($x) => $x !== null)) return null;
            $sin = trim(preg_replace('/^(calle|c\/|avenida|avda\.?|av\.?|plaza|pza\.?|paseo|camino|travesía|travesia|ronda|carretera|ctra\.?)\s+(de la |de los |de las |del |de )?/iu', '', $calle) ?? '');
            if (!array_filter($d) && $sin !== $calle && mb_strlen($sin) > 2) $d = pedir_varios([$u(['q' => $sin, 'municipio_filter' => $pueblo ?? $aqui]), $u(['q' => $sin])]);
            return array_map(fn($x) => array_intersect_key($x, array_flip(['id', 'type', 'address', 'muni', 'poblacion', 'postalCode', 'lat', 'lng', 'tip_via', 'portalNumber', 'provinceCode'])), array_merge(...array_map(fn($x) => $x ?? [], array_values($d))));
        });
        foreach ($r ?? [] as $x) {
            if (($x['provinceCode'] ?? '') !== '10') continue;
            $nombre = (string) $x['address'];
            if (str_contains($nombre, ',')) $nombre = preg_replace('/,[^,]*$/u', '', $nombre);
            $nombre = trim(preg_replace('/\s*\((?!(?:DEL|DE LAS?|DE LOS|DE|LAS?|EL|LOS)\)$)[^()]*\)$/u', '', trim($nombre)) ?? $nombre);
            $nombre = trim(preg_replace('/\\s*\\((Paraje|Barrio|Montaña|Masa de agua|Hidrónimo puntual|Curso de agua|Edificación|Otras[^)]*)\\)/u', '', $nombre) ?? $nombre);
            $donde = ($x['poblacion'] && $x['poblacion'] !== $x['muni']) ? "$x[poblacion], $x[muni]" : (string) $x['muni'];
            if ($x['type'] === 'poblacion' && $x['poblacion'] === $x['muni']) continue;
            $calles[] = ['t' => in_array($x['type'], ['callejero', 'portal'], true) ? calle_bonita($nombre) : $nombre, 's' => $donde, 'm' => $x['muni'], 'id' => $x['id'], 'tipo' => $x['type'],
                'lat' => (float) $x['lat'] ?: null, 'lng' => (float) $x['lng'] ?: null, 'q' => $x['address']];
        }
        if ($calles) { // primero lo que coincide letra a letra, luego el pueblo esperado y la cercanía
            $pos = array_column(municipios(), null, 'n'); $c0 = $pos[$pueblo ?? $aqui] ?? null; $sq = slug($q); $sc = slug($calle);
            $peso = function ($c) use ($pos, $c0, $sq, $sc, $aqui, $pueblo) {
                $t = '-' . slug($c['t']);
                $bien = str_contains($t, "-$sq") ? ($c['m'] === $aqui ? 0 : 2) : ($pueblo && $c['m'] === $pueblo && str_contains($t, "-$sc") ? 1 : 3);
                return [$bien, in_array($c['tipo'], ['callejero', 'portal'], true) ? 0 : 1, $c0 && isset($pos[$c['m']]) ? (int) distancia($c0['lat'], $c0['lng'], $pos[$c['m']]['lat'], $pos[$c['m']]['lng']) : 999];
            };
            usort($calles, fn($a, $b) => $peso($a) <=> $peso($b));
        }
    }
    $vistos = [];
    $todo = array_values(array_filter([...$pueblos, ...$calles], function ($c) use (&$vistos) { $k = $c['t'] . '|' . $c['s']; if (isset($vistos[$k])) return false; return $vistos[$k] = true; }));
    return array_map(function ($c) { unset($c['_']); return $c; }, array_slice($todo, 0, 8));
}
function situar(string $id, string $tipo, string $q): ?array
{
    if (!preg_match('/^[\w.\-]{3,60}$/', $id) || !preg_match('/^[a-z_]{3,20}$/i', $tipo)) return null;
    return con_cache("punto|$tipo|$id", 180, function () use ($id, $tipo, $q) {
        $d = pedir_json(CARTOCIUDAD . 'find?' . http_build_query(['id' => $id, 'type' => $tipo, 'q' => $q]));
        return $d && !empty($d['lat']) ? ['lat' => round((float) $d['lat'], 6), 'lng' => round((float) $d['lng'], 6)] : null;
    });
}
/** De coordenadas a «Calle Pintores, Cáceres». Fuera del casco urbano devuelve el municipio más próximo. */
function direccion_de(float $lat, float $lng): array
{
    $m = municipio_cercano($lat, $lng);
    $km = distancia($lat, $lng, $m['lat'], $m['lng']);
    $d = con_cache(sprintf('inversa|%.4f|%.4f', $lat, $lng), 180, fn() => pedir_json(CARTOCIUDAD . 'reverseGeocode?' . http_build_query(['lat' => $lat, 'lon' => $lng])));
    if ($d && !empty($d['address']) && !empty($d['lat']) && distancia($lat, $lng, (float) $d['lat'], (float) $d['lng']) < 0.25) {
        return ['direccion' => calle_bonita(trim(($d['tip_via'] ?? '') . ' ' . $d['address'])) . ', ' . ($d['poblacion'] ?: $d['muni']), 'municipio' => $d['muni']];
    }
    return ['direccion' => ($km > 1.5 ? 'Campo, a ' . km($km) . ' de ' : '') . $m['n'], 'municipio' => $d['muni'] ?? $m['n']];
}
function refugios_cerca(?float $lat, ?float $lng, int $max = 99): array
{
    $r = filas('SELECT * FROM refugios WHERE activo = 1 ORDER BY confirmado DESC, nombre');
    foreach ($r as &$x) $x['km'] = $lat !== null && $lng !== null && $x['lat'] !== null ? distancia($lat, $lng, (float) $x['lat'], (float) $x['lng']) : null;
    unset($x);
    if ($lat !== null) usort($r, fn($a, $b) => ($a['km'] ?? 999) <=> ($b['km'] ?? 999));
    return array_slice($r, 0, $max);
}
