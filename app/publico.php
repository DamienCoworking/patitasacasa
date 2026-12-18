<?php
declare(strict_types=1);

// ---------- Portada y listados ----------
function p_inicio(): void
{
    $ult = buscar_avisos([], 12);
    $adop = con_portada(filas("SELECT a.*, r.nombre AS refugio, r.municipio FROM adopciones a JOIN refugios r ON r.id = a.refugio_id WHERE a.estado = 'disponible' AND r.activo = 1 ORDER BY a.urgente DESC, a.actualizado DESC LIMIT 8"), 'adopcion');
    pagina('inicio', ['titulo' => null, 'ultimos' => $ult, 'adopciones' => $adop,
        'reunidos' => (int) valor("SELECT COUNT(*) FROM avisos WHERE estado = 'reunido'"), 'activos' => (int) valor("SELECT COUNT(*) FROM avisos WHERE estado = 'activo'")]);
}
function filtros_url(): array
{
    $lat = coordenada('lat', $_GET); $lng = coordenada('lng', $_GET);
    $f = ['tipo' => opcion('tipo', TIPOS, '', $_GET), 'especie' => opcion('especie', ESPECIES, '', $_GET), 'q' => campo('q', 60, $_GET)];
    if (en_provincia($lat, $lng)) $f += ['lat' => $lat, 'lng' => $lng, 'radio' => max(1, min(100, (int) campo('radio', 3, $_GET) ?: 20)), 'lugar' => campo('lugar', 120, $_GET)];
    return $f;
}
function p_avisos(): void
{
    $f = filtros_url();
    $n = max(1, (int) campo('p', 4, $_GET)); $por = 24;
    $mapa = campo('ver', 8, $_GET) === 'mapa';
    $l = $mapa ? buscar_avisos($f, 400) : buscar_avisos($f, $por + 1, ($n - 1) * $por);
    $mas = !$mapa && count($l) > $por;
    pagina('avisos', ['titulo' => 'Avisos', 'f' => $f, 'lista' => $mapa ? $l : array_slice($l, 0, $por), 'mas' => $mas, 'n' => $n, 'mapa' => $mapa, 'leaflet' => $mapa]);
}

// ---------- Publicar ----------
function p_publicar_elegir(): void { pagina('publicar_elegir', ['titulo' => 'Publicar un aviso']); }
function p_publicar(array $x, array $errores = []): void
{
    if (!isset(TIPOS[$x['tipo']])) no_encontrado();
    $v = $_POST ?: datos_recordados() + ['ver_tel' => $x['tipo'] === 'perdido' ? 1 : 0];
    pagina('publicar', ['titulo' => TIPOS[$x['tipo']]['accion'], 'tipo' => $x['tipo'], 'errores' => $errores, 'v' => $v, 'leaflet' => true, 'sinpie' => true], $errores ? 422 : 200);
}
function leer_aviso(string $tipo, array &$errores): array
{
    $lat = coordenada('lat'); $lng = coordenada('lng');
    $d = [
        'especie' => opcion('especie', ESPECIES), 'nombre' => campo('nombre', 60) ?: null, 'raza' => campo('raza', 80) ?: null, 'sexo' => opcion('sexo', SEXOS) ?: null,
        'tamano' => opcion('tamano', TAMANOS) ?: null, 'colores' => implode(',', array_intersect(array_keys(COLORES), (array) ($_POST['colores'] ?? []))) ?: null,
        'collar' => campo('collar', 160) ?: null, 'chip' => opcion('chip', ['si' => 1, 'no' => 1, 'nose' => 1]) ?: null, 'herido' => marcado('herido'), 'recompensa' => marcado('recompensa'),
        'descripcion' => campo('descripcion', 1500) ?: null, 'fecha' => fecha_form('fecha'), 'direccion' => campo('direccion', 240) ?: null, 'lat' => $lat, 'lng' => $lng,
        'contacto' => campo('contacto', 90) ?: null, 'email' => mb_strtolower(campo('email', 160)) ?: null, 'tel' => telefono(campo('tel', 30)) ?: null, 'ver_tel' => marcado('ver_tel'),
    ];
    if (!$d['especie']) $errores['especie'] = 'Elige qué animal es.';
    if ($lat === null || $lng === null) $errores['lugar'] = 'Falta el lugar: elige una dirección de la lista, usa tu ubicación o toca el mapa.';
    elseif (!en_provincia($lat, $lng)) $errores['lugar'] = 'Ese punto queda fuera de la provincia de Cáceres.';
    else {
        $z = direccion_de($lat, $lng);
        $d['municipio'] = $z['municipio'];
        $d['direccion'] = $d['direccion'] ?: $z['direccion'];
    }
    if (campo('tel', 30) !== '' && !$d['tel']) $errores['tel'] = 'Ese teléfono no parece correcto. Escribe los nueve números.';
    if ($d['email'] && !correo_valido($d['email'])) $errores['email'] = 'Ese correo no parece correcto.';
    if ($tipo === 'perdido' && !$d['email'] && !isset($errores['email'])) $errores['email'] = 'Necesitamos tu correo para avisarte en cuanto alguien lo vea.';
    if ($tipo === 'encontrado' && !$d['email'] && !$d['tel'] && !$errores) $errores['email'] = 'Deja un correo o un teléfono para que la familia pueda localizarte.';
    if ($tipo !== 'visto' && !$d['contacto']) $errores['contacto'] = 'Escribe tu nombre, aunque sea solo el de pila.';
    if (!$d['tel']) $d['ver_tel'] = 0;
    return $d;
}
function h_publicar(array $x): void
{
    $tipo = $x['tipo'];
    if (!isset(TIPOS[$tipo])) no_encontrado();
    $err = [];
    $d = leer_aviso($tipo, $err);
    $hay = hay_fotos();
    if (!$hay && $tipo !== 'visto') $err['fotos'] = 'Añade al menos una foto. Es lo que más ayuda.';
    if (!$hay && $tipo === 'visto' && mb_strlen((string) $d['descripcion']) < 12) $err['fotos'] = 'Haz una foto. Si no has podido, describe el animal un poco más abajo.';
    if (empty($_POST['acepto'])) $err['acepto'] = 'Para publicar tienes que aceptar la política de privacidad.';
    if ($err) { p_publicar($x, $err); return; }
    if (parece_robot()) ir('/');
    $u = usuario();
    if (!$u && !permitido('publicar', 8, 3600)) { p_publicar($x, ['general' => 'Has publicado varios avisos seguidos. Espera un rato antes de publicar otro.']); return; }
    $a = ['codigo' => codigo(), 'ficha' => ficha(), 'tipo' => $tipo, 'refugio_id' => $u['refugio_id'] ?? null, 'ip' => ip_anonima(), 'creado' => ahora(), 'actualizado' => ahora(), 'renovado' => ahora()] + $d;
    $a['id'] = insertar('avisos', $a);
    foreach (guardar_fotos('fotos', 'aviso', $a['id'], 5) as $m) avisar($m, 'mal');
    if (!$a['descripcion'] && !fotos('aviso', $a['id']) && $tipo === 'visto') { borrar_aviso($a); p_publicar($x, ['fotos' => 'La foto no se puede leer. Prueba con otra.']); return; }
    if (!$u) {
        anotar_persona($tipo === 'perdido' ? 'busca' : 'ayuda', $a['email'], $a['tel']);
        recordar_contacto($a['contacto'], $a['email'], $a['tel'], $a['ver_tel'], $a['id']);
    }
    if ($a['email']) enviar($a['email'], 'Tu aviso ya está publicado', 'Tu aviso ya está publicado', '<p><strong>' . e(aviso_frase($a)) . '</strong></p><p>Guarda este correo: con el botón de abajo puedes corregir el aviso, añadir fotos o cerrarlo cuando el animal esté en casa. No hace falta contraseña.</p>' . ($tipo === 'perdido' ? '<p>Te escribiremos si alguien lo ve. No pagues nunca por adelantado a quien diga tenerlo: pide antes una foto del momento.</p>' : ''), ['Gestionar mi aviso', url_abs(aviso_gestion($a))]);
    difundir($a);
    ir(aviso_gestion($a) . '?nuevo=1');
}

// ---------- Ficha de un aviso ----------
function aviso_visible(array $x): array
{
    $a = aviso_por_codigo($x['c']);
    $u = usuario();
    if (!$a || ($a['estado'] === 'oculto' && ($u['rol'] ?? '') !== 'admin')) no_encontrado();
    return $a;
}
function pistas(int $id): array
{
    return con_portada(filas("SELECT * FROM avistamientos WHERE aviso_id = ? AND estado = 'visible' ORDER BY fecha DESC", [$id]), 'pista');
}
function p_aviso(array $x, array $errores = []): void
{
    $a = aviso_visible($x);
    if (!$errores && !preg_match('/bot|crawl|spider|facebookexternalhit|whatsapp/i', $_SERVER['HTTP_USER_AGENT'] ?? '')) ejecutar('UPDATE avisos SET visitas = visitas + 1 WHERE id = ?', [$a['id']]);
    $f = fotos('aviso', (int) $a['id']);
    pagina('aviso', ['titulo' => aviso_frase($a), 'a' => $a, 'fotos' => $f, 'pistas' => pistas((int) $a['id']), 'parecidos' => $a['estado'] === 'activo' ? coincidencias($a, 6) : [],
        'cerca' => refugios_cerca((float) $a['lat'], (float) $a['lng'], 3), 'errores' => $errores, 'leaflet' => true,
        'og' => ['img' => foto_compartir($f[0]['archivo'] ?? null), 'desc' => trim($a['direccion'] . ', ' . fecha($a['fecha']) . '. ' . mb_substr((string) $a['descripcion'], 0, 160))]], $errores ? 422 : 200);
}
function p_cartel(array $x): void
{
    $a = aviso_visible($x);
    echo vista('cartel', ['a' => $a, 'foto' => fotos('aviso', (int) $a['id'])[0] ?? null]);
}
function h_pista(array $x): void
{
    $a = aviso_visible($x);
    $err = [];
    $lat = coordenada('lat'); $lng = coordenada('lng');
    if ($lat === null) $err['lugar'] = 'Falta el lugar donde lo has visto.';
    elseif (!en_provincia($lat, $lng)) $err['lugar'] = 'Ese punto queda fuera de la provincia de Cáceres.';
    if ($a['estado'] !== 'activo' || $a['tipo'] !== 'perdido') $err['general'] = 'Este aviso ya está cerrado.';
    if ($err) { p_aviso($x, $err + ['form' => 'pista']); return; }
    if (parece_robot()) ir(aviso_ruta($a));
    if (!permitido('pista', 12, 3600)) { p_aviso($x, ['general' => 'Has enviado muchas pistas seguidas. Espera un rato.', 'form' => 'pista']); return; }
    $z = direccion_de($lat, $lng);
    $v = ['aviso_id' => $a['id'], 'fecha' => fecha_form('fecha'), 'direccion' => campo('direccion', 240) ?: $z['direccion'], 'municipio' => $z['municipio'], 'lat' => $lat, 'lng' => $lng,
        'comentario' => campo('comentario', 800) ?: null, 'nombre' => campo('nombre', 90) ?: null, 'contacto' => campo('contacto', 160) ?: null, 'ip' => ip_anonima(), 'creado' => ahora()];
    $id = insertar('avistamientos', $v);
    foreach (guardar_fotos('fotos', 'pista', $id, 3) as $m) avisar($m, 'mal');
    actualizar('avisos', (int) $a['id'], ['renovado' => ahora()]);
    $c = (string) $v['contacto'];
    [$ce, $ct] = [correo_valido($c) ? mb_strtolower($c) : null, telefono($c) ?: null];
    anotar_persona('escribe', $ce, $ct);
    if ($ce || $ct) recordar_contacto($v['nombre'], $ce, $ct);
    if ($a['email']) enviar($a['email'], 'Han visto a ' . ($a['nombre'] ?: 'tu mascota'), '¡Alguien lo ha visto!', '<p><strong>' . e($v['direccion']) . '</strong><br>' . fecha($v['fecha'], true) . '</p>' . ($v['comentario'] ? '<p>' . parrafos($v['comentario']) . '</p>' : '') . ($v['nombre'] || $v['contacto'] ? '<p>Lo ha visto: ' . e(trim($v['nombre'] . ' ' . $v['contacto'])) . '</p>' : ''), ['Ver el mapa y la foto', url_abs(aviso_ruta($a) . '#pistas')], correo_valido((string) $v['contacto']) ? $v['contacto'] : null);
    avisar('Gracias. La familia ya ha recibido tu pista.');
    ir(aviso_ruta($a) . '#pistas');
}
/** Guarda un mensaje de contacto. Devuelve los errores del formulario. */
function recibir_mensaje(string $de, int $id, ?int $refugio): array
{
    $err = [];
    $m = ['nombre' => campo('nombre', 90), 'email' => mb_strtolower(campo('email', 160)) ?: null, 'tel' => telefono(campo('tel', 30)) ?: null, 'texto' => campo('texto', 2000)];
    if ($m['nombre'] === '') $err['nombre'] = 'Escribe tu nombre.';
    if ($m['email'] && !correo_valido($m['email'])) $err['email'] = 'Ese correo no parece correcto.';
    elseif (!$m['email'] && !$m['tel']) $err['email'] = 'Deja un correo o un teléfono para que puedan responderte.';
    if (mb_strlen($m['texto']) < 5) $err['texto'] = 'Escribe un mensaje.';
    if (!$err && !permitido('mensaje', 10, 3600)) $err['general'] = 'Has enviado muchos mensajes seguidos. Espera un rato.';
    if (!$err && !parece_robot()) {
        insertar('mensajes', $m + ['de' => $de, 'de_id' => $id, 'refugio_id' => $refugio, 'ip' => ip_anonima(), 'creado' => ahora()]);
        anotar_persona('escribe', $m['email'], $m['tel']);
        recordar_contacto($m['nombre'], $m['email'], $m['tel']);
    }
    return [$err, $m];
}
function mensaje_html(array $m): string
{
    return '<blockquote style="margin:0 0 16px;padding:12px 16px;background:#fff6ea;border-left:4px solid #b5802f">' . parrafos($m['texto']) . '</blockquote><p><strong>' . e($m['nombre']) . '</strong>' . ($m['email'] ? '<br>' . e($m['email']) : '') . ($m['tel'] ? '<br>' . e(tel_bonito($m['tel'])) : '') . '</p>';
}
function h_contacto_aviso(array $x): void
{
    $a = aviso_visible($x);
    if (!$a['email']) no_encontrado();
    [$err, $m] = recibir_mensaje('aviso', (int) $a['id'], $a['refugio_id'] ? (int) $a['refugio_id'] : null);
    if ($err) { p_aviso($x, $err + ['form' => 'contacto']); return; }
    enviar($a['email'], 'Te escriben por tu aviso: ' . aviso_titulo($a), 'Tienes un mensaje', mensaje_html($m) . '<p style="font-size:14px;color:#7a6a5c">Tu correo no se ha mostrado: solo lo verá si respondes. No pagues nunca por adelantado y queda siempre en un lugar con gente.</p>', ['Ver mi aviso', url_abs(aviso_gestion($a))], $m['email']);
    avisar('Mensaje enviado. Te responderán directamente.');
    ir(aviso_ruta($a));
}
function h_denunciar(): void
{
    $de = opcion('de', ['aviso' => 1, 'pista' => 1, 'adopcion' => 1]);
    $id = (int) campo('de_id', 10);
    if (!$de || !$id) no_encontrado();
    if (permitido('denuncia', 10, 3600) && !parece_robot()) {
        insertar('denuncias', ['de' => $de, 'de_id' => $id, 'motivo' => opcion('motivo', ['falso' => 1, 'ofensivo' => 1, 'datos' => 1, 'venta' => 1, 'otro' => 1], 'otro'), 'texto' => campo('texto', 500) ?: null, 'ip' => ip_anonima(), 'creado' => ahora()]);
        // Tres personas distintas bastan para ocultarlo hasta que lo revise la administración
        if ($de === 'aviso' && (int) valor("SELECT COUNT(DISTINCT ip) FROM denuncias WHERE de = 'aviso' AND de_id = ? AND resuelta = 0", [$id]) >= 3) ejecutar("UPDATE avisos SET estado = 'oculto', cerrado = ? WHERE id = ? AND estado = 'activo'", [ahora(), $id]);
        foreach (filas("SELECT email FROM usuarios WHERE rol = 'admin' AND activo = 1") as $u) enviar($u['email'], 'Contenido denunciado', 'Hay una denuncia por revisar', '<p>Alguien ha señalado un contenido de Patitas a Casa.</p>', ['Revisarlo', url_abs('/admin')]);
    }
    avisar('Gracias por avisar. Lo revisaremos.');
    ir('/avisos');
}

// ---------- Gestionar sin contraseña ----------
function aviso_propio(array $x): array
{
    $a = aviso_por_codigo($x['c']);
    if (!$a || !hash_equals($a['ficha'], $x['f'])) no_encontrado();
    header('Referrer-Policy: no-referrer');
    header('X-Robots-Tag: noindex');
    return $a;
}
function p_gestionar(array $x, array $errores = []): void
{
    $a = aviso_propio($x);
    if (yo() && !in_array((int) $a['id'], (array) (yo()['a'] ?? []), true)) recordarme(['a' => [...(array) (yo()['a'] ?? []), (int) $a['id']]]);
    pagina('gestionar', ['titulo' => 'Mi aviso', 'a' => $a, 'nuevo' => isset($_GET['nuevo']), 'fotos' => fotos('aviso', (int) $a['id']), 'pistas' => pistas((int) $a['id']), 'errores' => $errores,
        'mensajes' => filas("SELECT * FROM mensajes WHERE de = 'aviso' AND de_id = ? ORDER BY id DESC", [$a['id']]), 'parecidos' => $a['estado'] === 'activo' ? coincidencias($a, 6) : [],
        'cerca' => refugios_cerca((float) $a['lat'], (float) $a['lng'], 3), 'leaflet' => true, 'noindex' => true, 'v' => $errores ? $_POST : $a], $errores ? 422 : 200);
}
function h_gestionar(array $x): void
{
    $a = aviso_propio($x); $id = (int) $a['id'];
    switch (campo('accion', 20)) {
        case 'guardar':
            $err = []; $d = leer_aviso($a['tipo'], $err);
            if ($err) { p_gestionar($x, $err); return; }
            actualizar('avisos', $id, $d + ['actualizado' => ahora()]);
            foreach (guardar_fotos('fotos', 'aviso', $id, 5) as $m) avisar($m, 'mal');
            avisar('Cambios guardados.'); break;
        case 'reunido':
            actualizar('avisos', $id, ['estado' => 'reunido', 'cerrado' => ahora(), 'actualizado' => ahora()]);
            avisar('¡Qué alegría! El aviso ya figura como «En casa».'); break;
        case 'cerrar': actualizar('avisos', $id, ['estado' => 'cerrado', 'cerrado' => ahora()]); avisar('Aviso cerrado. Ya no se ve.'); break;
        case 'renovar':
            if ($a['estado'] !== 'oculto') { actualizar('avisos', $id, ['estado' => 'activo', 'cerrado' => null, 'renovado' => ahora(), 'recordado' => null]); avisar('Aviso renovado: vuelve a estar arriba.'); } break;
        case 'foto':
            $f = fila("SELECT * FROM fotos WHERE id = ? AND de = 'aviso' AND de_id = ?", [(int) campo('foto', 10), $id]);
            if ($f && count(fotos('aviso', $id)) > 1) { borrar_foto($f); avisar('Foto eliminada.'); } else avisar('El aviso necesita al menos una foto. Añade otra antes de borrar esta.', 'mal'); break;
        case 'pista': ejecutar("UPDATE avistamientos SET estado = 'oculto' WHERE id = ? AND aviso_id = ?", [(int) campo('pista', 10), $id]); avisar('Pista descartada.'); break;
        case 'borrar': borrar_aviso($a); avisar('Aviso y datos eliminados.'); ir('/');
    }
    ir(aviso_gestion($a));
}
function p_mis_avisos(): void
{
    $ids = array_map('intval', (array) (yo()['a'] ?? []));
    pagina('mis_avisos', ['titulo' => 'Mis avisos', 'noindex' => true, 'yo' => yo(), 'lista' => $ids ? con_portada(filas('SELECT * FROM avisos WHERE id IN (' . implode(',', $ids) . ') ORDER BY id DESC'), 'aviso') : []]);
}
/** Botón «Sí, recordar mis datos» de la página de un aviso recién publicado. */
function h_recordarme(): void
{
    $a = aviso_por_codigo(campo('c', 12));
    if (!$a || !hash_equals($a['ficha'], campo('f', 64))) no_encontrado();
    recordarme(['n' => $a['contacto'], 'e' => $a['email'], 't' => $a['tel'], 'v' => (int) $a['ver_tel'], 'a' => [...(array) (yo()['a'] ?? []), (int) $a['id']]]);
    avisar('Hecho. La próxima vez tus datos ya estarán puestos.');
    ir(aviso_gestion($a) . '?nuevo=1');
}
function h_olvidarme(): void
{
    olvidarme();
    if (isset($_SERVER['HTTP_X_ENVIO'])) json(['ok' => true]);
    avisar('Hemos olvidado tus datos en este aparato.');
    ir('/mis-avisos');
}

// ---------- La app ----------
const TIENDAS = ['ios' => ['App Store', 'app_ios', 'iPhone'], 'android' => ['Google Play', 'app_android', 'Android']];
function app_publicada(): bool { return ajuste('app_ios') !== '' || ajuste('app_android') !== ''; }
function p_app(): void { pagina('app', ['titulo' => 'La app de Patitas a Casa', 'tienda' => null]); }
/** Enlace propio de cada tienda: cuando la app esté publicada y su dirección puesta en Ajustes, lleva directamente a ella. */
function p_tienda(array $x): void
{
    $t = TIENDAS[$x['tienda']] ?? no_encontrado();
    if (es_navegador() && (usuario()['rol'] ?? '') !== 'admin') sumar_conteo('tienda', $t[0]);
    if (ajuste($t[1]) !== '') ir(ajuste($t[1]));
    pagina('app', ['titulo' => 'La app llega muy pronto', 'tienda' => $x['tienda'], 'noindex' => true]);
}

// ---------- Refugios y adopción ----------
function p_refugios(): void
{
    $lat = coordenada('lat', $_GET); $lng = coordenada('lng', $_GET);
    $hay = en_provincia($lat, $lng);
    pagina('refugios', ['titulo' => 'Refugios y protectoras', 'lista' => refugios_cerca($hay ? $lat : null, $hay ? $lng : null), 'lugar' => $hay ? campo('lugar', 120, $_GET) : '', 'leaflet' => true]);
}
function p_refugio(array $x): void
{
    $r = fila('SELECT * FROM refugios WHERE slug = ? AND activo = 1', [$x['s']]) ?? no_encontrado();
    pagina('refugio', ['titulo' => $r['nombre'], 'r' => $r, 'leaflet' => true, 'lista' => con_portada(filas("SELECT a.*, r.nombre AS refugio, r.municipio FROM adopciones a JOIN refugios r ON r.id = a.refugio_id WHERE a.refugio_id = ? AND a.estado IN ('disponible', 'reservado') ORDER BY a.urgente DESC, a.actualizado DESC", [$r['id']]), 'adopcion')]);
}
function p_adoptar(): void
{
    $f = ['especie' => opcion('especie', ESPECIES, '', $_GET), 'edad' => opcion('edad', EDADES, '', $_GET), 'tamano' => opcion('tamano', TAMANOS, '', $_GET), 'con' => opcion('con', ['perros' => 1, 'gatos' => 1, 'ninos' => 1], '', $_GET), 'refugio' => (int) campo('refugio', 8, $_GET)];
    $w = ["a.estado IN ('disponible', 'reservado')", 'r.activo = 1']; $p = [];
    foreach (['especie', 'edad', 'tamano'] as $c) if ($f[$c]) { $w[] = "a.$c = ?"; $p[] = $f[$c]; }
    if ($f['con']) $w[] = "a.con_$f[con] = 'si'";
    if ($f['refugio']) { $w[] = 'a.refugio_id = ?'; $p[] = $f['refugio']; }
    pagina('adoptar', ['titulo' => 'Adoptar', 'f' => $f, 'total' => (int) valor("SELECT COUNT(*) FROM adopciones WHERE estado IN ('disponible', 'reservado')"),
        'lista' => con_portada(filas('SELECT a.*, r.nombre AS refugio, r.municipio FROM adopciones a JOIN refugios r ON r.id = a.refugio_id WHERE ' . implode(' AND ', $w) . " ORDER BY CASE a.estado WHEN 'disponible' THEN 0 ELSE 1 END, a.urgente DESC, a.actualizado DESC LIMIT 200", $p), 'adopcion'),
        'refugios' => filas("SELECT DISTINCT r.id, r.nombre FROM refugios r JOIN adopciones a ON a.refugio_id = r.id AND a.estado IN ('disponible', 'reservado') WHERE r.activo = 1 ORDER BY r.nombre")]);
}
function p_adopcion(array $x, array $errores = []): void
{
    $a = fila("SELECT * FROM adopciones WHERE codigo = ? AND estado <> 'oculto'", [$x['c']]) ?? no_encontrado();
    $r = fila('SELECT * FROM refugios WHERE id = ?', [$a['refugio_id']]);
    if (!$errores) ejecutar('UPDATE adopciones SET visitas = visitas + 1 WHERE id = ?', [$a['id']]);
    $f = fotos('adopcion', (int) $a['id']);
    pagina('adopcion', ['titulo' => "$a[nombre] busca casa", 'a' => $a, 'r' => $r, 'fotos' => $f, 'errores' => $errores, 'og' => ['img' => foto_compartir($f[0]['archivo'] ?? null), 'desc' => ESPECIES[$a['especie']] . ' en adopción en ' . $r['nombre'] . ($r['municipio'] ? ", $r[municipio]" : '')]], $errores ? 422 : 200);
}
function h_contacto_adopcion(array $x): void
{
    $a = fila("SELECT * FROM adopciones WHERE codigo = ? AND estado IN ('disponible', 'reservado')", [$x['c']]) ?? no_encontrado();
    [$err, $m] = recibir_mensaje('adopcion', (int) $a['id'], (int) $a['refugio_id']);
    if ($err) { p_adopcion($x, $err); return; }
    $para = array_unique(array_filter([valor('SELECT email FROM refugios WHERE id = ?', [$a['refugio_id']]), ...array_column(filas('SELECT email FROM usuarios WHERE refugio_id = ? AND activo = 1', [$a['refugio_id']]), 'email')]));
    foreach ($para as $c) enviar($c, "Quieren conocer a $a[nombre]", 'Alguien se interesa por ' . e($a['nombre']), mensaje_html($m), ['Ver mensajes', url_abs('/panel/mensajes')], $m['email']);
    avisar('Mensaje enviado al refugio. Te responderán directamente.');
    ir("/adoptar/$a[codigo]");
}

// ---------- Alertas por zona ----------
function p_alertas(array $x = [], array $errores = []): void { pagina('alertas', ['titulo' => 'Avísame si pasa algo cerca', 'errores' => $errores, 'v' => $_POST ?: datos_recordados(), 'leaflet' => true], $errores ? 422 : 200); }
function h_alertas(): void
{
    $err = []; $lat = coordenada('lat'); $lng = coordenada('lng'); $c = mb_strtolower(campo('email', 160));
    if (!correo_valido($c)) $err['email'] = 'Ese correo no parece correcto.';
    if (!en_provincia($lat, $lng)) $err['lugar'] = 'Elige un lugar de la provincia de Cáceres.';
    if (empty($_POST['acepto'])) $err['acepto'] = 'Tienes que aceptar la política de privacidad.';
    if (!$err && !permitido('alerta', 6, 3600)) $err['general'] = 'Has creado varias alertas seguidas. Espera un rato.';
    if ($err) { p_alertas([], $err); return; }
    if (!parece_robot()) {
        $f = ficha();
        insertar('alertas', ['email' => $c, 'especie' => opcion('especie', ESPECIES), 'direccion' => campo('direccion', 240) ?: direccion_de($lat, $lng)['direccion'], 'lat' => $lat, 'lng' => $lng, 'radio' => max(1, min(50, (int) campo('radio', 3) ?: 10)), 'ficha' => $f, 'creado' => ahora()]);
        enviar($c, 'Confirma tu alerta', 'Un último paso', '<p>Has pedido que te avisemos cuando se pierda o se vea un animal cerca de <strong>' . e(campo('direccion', 240) ?: 'la zona elegida') . '</strong>.</p><p>Si no has sido tú, ignora este correo y no recibirás nada más.</p>', ['Activar la alerta', url_abs("/alertas/confirmar/$f")]);
    }
    pagina('mensaje', ['titulo' => 'Mira tu correo', 'texto' => 'Te hemos enviado un mensaje a ' . $c . '. Toca el botón que lleva dentro para activar la alerta. Si no lo ves, mira en el correo no deseado.']);
}
function h_alerta_confirmar(array $x): void
{
    $a = fila('SELECT * FROM alertas WHERE ficha = ?', [$x['f']]) ?? no_encontrado();
    if (!$a['confirmada']) anotar_persona('alerta', $a['email'], null);
    actualizar('alertas', (int) $a['id'], ['confirmada' => 1]);
    pagina('mensaje', ['titulo' => 'Alerta activada', 'texto' => "Te escribiremos cuando haya un aviso a menos de $a[radio] km de $a[direccion].", 'noindex' => true]);
}
function p_alerta_baja(array $x): void
{
    $a = fila('SELECT * FROM alertas WHERE ficha = ?', [$x['f']]);
    if (!$a) { pagina('mensaje', ['titulo' => 'Ya estás de baja', 'texto' => 'Esta alerta no existe o ya se había borrado.', 'noindex' => true]); return; }
    pagina('baja', ['titulo' => 'Dejar de recibir avisos', 'a' => $a, 'noindex' => true]);
}
function h_alerta_baja(array $x): void { ejecutar('DELETE FROM alertas WHERE ficha = ?', [$x['f']]); pagina('mensaje', ['titulo' => 'Alerta borrada', 'texto' => 'No recibirás más correos de esta zona.', 'noindex' => true]); }

// ---------- Páginas fijas ----------
function p_guia(): void { pagina('guia', ['titulo' => 'Qué hacer si pierdes o encuentras un animal']); }
function p_privacidad(): void { pagina('privacidad', ['titulo' => 'Política de privacidad']); }
function p_legal(): void { pagina('legal', ['titulo' => 'Aviso legal']); }
function p_sin_conexion(): void { pagina('mensaje', ['titulo' => 'Sin conexión', 'texto' => 'No hay cobertura ahora mismo. Si acabas de ver un animal, hazle una foto con la cámara del móvil: podrás publicarla en cuanto vuelva la señal.', 'noindex' => true]); }
function p_solicitud(array $x = [], array $errores = []): void { pagina('solicitud', ['titulo' => 'Acceso para refugios y protectoras', 'errores' => $errores, 'v' => $_POST, 'refugios' => filas('SELECT id, nombre, municipio FROM refugios WHERE activo = 1 ORDER BY nombre')], $errores ? 422 : 200); }
function h_solicitud(): void
{
    $rid = (int) campo('refugio_id', 8); $r = $rid ? fila('SELECT * FROM refugios WHERE id = ?', [$rid]) : null;
    $d = ['entidad' => $r['nombre'] ?? campo('entidad', 140), 'refugio_id' => $r['id'] ?? null, 'persona' => campo('persona', 120), 'email' => mb_strtolower(campo('email', 160)), 'tel' => telefono(campo('tel', 30)) ?: null, 'municipio' => $r['municipio'] ?? campo('municipio', 90), 'mensaje' => campo('mensaje', 1500) ?: null, 'creado' => ahora()];
    $err = [];
    if ($d['entidad'] === '') $err['entidad'] = 'Escribe el nombre del refugio o elígelo en la lista.';
    if ($d['persona'] === '') $err['persona'] = 'Escribe tu nombre.';
    if (!correo_valido($d['email'])) $err['email'] = 'Ese correo no parece correcto.';
    if (!$d['tel']) $err['tel'] = 'Necesitamos un teléfono para comprobar que sois vosotros.';
    if (empty($_POST['acepto'])) $err['acepto'] = 'Tienes que aceptar la política de privacidad.';
    if (!$err && !permitido('solicitud', 4, 3600)) $err['general'] = 'Ya has enviado varias solicitudes. Espera un rato.';
    if ($err) { p_solicitud([], $err); return; }
    if (!parece_robot()) {
        insertar('solicitudes', $d);
        foreach (filas("SELECT email FROM usuarios WHERE rol = 'admin' AND activo = 1") as $u) enviar($u['email'], 'Un refugio pide acceso: ' . $d['entidad'], 'Solicitud de acceso', '<p><strong>' . e($d['entidad']) . '</strong><br>' . e($d['persona']) . '<br>' . e($d['email']) . '<br>' . e(tel_bonito($d['tel'])) . '</p><p>' . parrafos($d['mensaje']) . '</p>', ['Revisar la solicitud', url_abs('/admin')], $d['email']);
    }
    pagina('mensaje', ['titulo' => 'Solicitud recibida', 'texto' => 'Comprobaremos los datos y os enviaremos un correo a ' . $d['email'] . ' con el enlace para entrar.']);
}

// ---------- Servicios para el navegador ----------
function api_ip(): void { json(['ip' => ip(), 'directa' => $_SERVER['REMOTE_ADDR'] ?? '', 'exec' => function_exists('exec'), 'webp' => admite_webp(), 'php' => PHP_VERSION, 'bd' => es_sqlite(bd()) ? 'sqlite' : 'mysql']); }
function api_calles(): void
{
    if (!permitido('calles', 400, 600)) json(['error' => 'Demasiadas búsquedas seguidas'], 429);
    $lat = coordenada('lat', $_GET); $lng = coordenada('lng', $_GET);
    json(sugerir(campo('q', 100, $_GET), $lat, $lng));
}
function api_punto(): void
{
    if (!permitido('calles', 400, 600)) json(['error' => 'Demasiadas búsquedas seguidas'], 429);
    $p = situar(campo('id', 60, $_GET), campo('tipo', 20, $_GET), campo('q', 200, $_GET));
    $p ? json($p) : json(['error' => 'No se ha podido situar'], 404);
}
function api_inversa(): void
{
    if (!permitido('calles', 400, 600)) json(['error' => 'Demasiadas búsquedas seguidas'], 429);
    $lat = coordenada('lat', $_GET); $lng = coordenada('lng', $_GET);
    if (!en_provincia($lat, $lng)) json(['error' => 'Fuera de la provincia de Cáceres'], 422);
    json(direccion_de($lat, $lng));
}
function x_manifiesto(): void
{
    header('Content-Type: application/manifest+json');
    echo json_encode(['name' => 'Patitas a Casa, Cáceres', 'short_name' => 'Patitas a Casa', 'description' => 'Mascotas perdidas, encontradas y en adopción en la provincia de Cáceres', 'lang' => 'es', 'start_url' => url('/?app=1'), 'scope' => url('/'), 'display' => 'standalone', 'background_color' => '#ffefe1', 'theme_color' => '#633312',
        'icons' => [['src' => recurso('img/icono-192.png'), 'sizes' => '192x192', 'type' => 'image/png'], ['src' => recurso('img/icono-512.png'), 'sizes' => '512x512', 'type' => 'image/png'], ['src' => recurso('img/icono-mascara.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable']],
        'shortcuts' => [['name' => 'He visto un animal', 'url' => url('/publicar/visto')], ['name' => 'Busco a mi mascota', 'url' => url('/publicar/perdido')]]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
function x_mapa_web(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach (['/', '/avisos', '/adoptar', '/refugios', '/que-hacer', '/colaborar'] as $r) echo '<url><loc>' . e(url_abs($r)) . '</loc></url>';
    foreach (filas("SELECT codigo, actualizado FROM avisos WHERE estado = 'activo' ORDER BY id DESC LIMIT 2000") as $a) echo '<url><loc>' . e(url_abs("/aviso/$a[codigo]")) . '</loc><lastmod>' . substr($a['actualizado'], 0, 10) . '</lastmod></url>';
    foreach (filas("SELECT codigo, actualizado FROM adopciones WHERE estado = 'disponible' LIMIT 2000") as $a) echo '<url><loc>' . e(url_abs("/adoptar/$a[codigo]")) . '</loc><lastmod>' . substr($a['actualizado'], 0, 10) . '</lastmod></url>';
    foreach (filas('SELECT slug FROM refugios WHERE activo = 1') as $r) echo '<url><loc>' . e(url_abs("/refugio/$r[slug]")) . '</loc></url>';
    echo '</urlset>';
}
/** Recibe una foto mientras se rellena el formulario. Se queda sin dueño hasta que se publica; si no, se borra en un día. */
function api_foto(): void
{
    if (!permitido('foto', 60, 3600)) json(['error' => 'Has subido muchas fotos seguidas. Espera un rato.'], 429);
    $f = $_FILES['foto'] ?? null;
    if (!$f || is_array($f['error']) || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || $f['size'] > 15 * 1048576) json(['error' => 'La foto no ha llegado bien.'], 422);
    $p = procesar_foto($f['tmp_name']);
    if (!$p) json(['error' => 'Esta foto no se puede leer.'], 422);
    json(['f' => firma_foto(insertar('fotos', ['de' => 'temporal', 'de_id' => time(), 'archivo' => $p[0], 'ancho' => $p[1], 'alto' => $p[2], 'orden' => 0]))]);
}
function x_foto_compartir(array $x): void
{
    $f = fila("SELECT archivo FROM fotos WHERE de <> 'temporal' AND archivo IN (?, ?)", ["$x[n].webp", "$x[n].jpg"]) ?? no_encontrado();
    $o = carpeta_fotos() . '/' . $f['archivo'];
    $c = carpeta_fotos() . "/$x[n]_c.jpg";
    if (str_ends_with($o, '.jpg')) $c = $o;
    elseif (!is_file($c)) { $i = is_file($o) ? @imagecreatefromwebp($o) : false; if (!$i) no_encontrado(); imagejpeg(reducir($i, 1000), $c, 76); }
    header('Content-Type: image/jpeg'); header('Cache-Control: public, max-age=2592000'); header('Content-Length: ' . filesize($c));
    readfile($c);
}
/** GitHub avisa aquí cuando hay cambios. No se usa nada de lo que envía: solo se pide actualizar desde el repositorio propio. */
function x_github(): void
{
    $m = ALMACEN . '/aviso-github';
    if (is_file($m) && time() - filemtime($m) < 10) json(['ok' => true, 'espera' => true]);
    @touch($m);
    $puede = function_exists('exec');
    if ($puede) @exec('nohup /bin/bash ' . escapeshellarg(RAIZ . '/bin/actualizar.sh') . ' >/dev/null 2>&1 &');
    json(['ok' => $puede]);
}
function x_robots(): void { header('Content-Type: text/plain'); echo "User-agent: *\nDisallow: " . url('/panel') . "\nDisallow: " . url('/admin') . "\nDisallow: " . url('/gestionar') . "\nSitemap: " . url_abs('/sitemap.xml') . "\n"; }
