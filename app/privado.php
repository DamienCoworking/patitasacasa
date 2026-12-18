<?php
declare(strict_types=1);

// ---------- Primera puesta en marcha ----------
function ficha_instalacion(): string
{
    $f = ALMACEN . '/instalacion';
    if (!is_file($f)) { file_put_contents($f, ficha()); @chmod($f, 0600); }
    return trim((string) file_get_contents($f));
}
function comprobar_instalacion(array $x): void
{
    if (valor("SELECT COUNT(*) FROM usuarios WHERE rol = 'admin'") > 0 || !hash_equals(ficha_instalacion(), $x['f'])) no_encontrado();
}
function p_instalar(array $x, array $errores = []): void { comprobar_instalacion($x); pagina('instalar', ['titulo' => 'Primera puesta en marcha', 'errores' => $errores, 'v' => $_POST, 'noindex' => true], $errores ? 422 : 200); }
function h_instalar(array $x): void
{
    comprobar_instalacion($x);
    $c = mb_strtolower(campo('email', 160)); $p = (string) ($_POST['clave'] ?? ''); $err = [];
    if (campo('nombre', 120) === '') $err['nombre'] = 'Escribe tu nombre.';
    if (!correo_valido($c)) $err['email'] = 'Ese correo no parece correcto.';
    if ($m = clave_floja($p)) $err['clave'] = $m;
    if ($err) { p_instalar($x, $err); return; }
    $id = insertar('usuarios', ['email' => $c, 'nombre' => campo('nombre', 120), 'clave' => password_hash($p, PASSWORD_DEFAULT), 'rol' => 'admin', 'creado' => ahora()]);
    foreach (['titular', 'titular_nif', 'titular_direccion'] as $k) guardar_ajuste($k, campo($k, 200));
    guardar_ajuste('contacto', campo('contacto', 160) ?: $c);
    guardar_ajuste('url', rtrim(url_abs('/'), '/'));
    @unlink(ALMACEN . '/instalacion');
    entrar(fila('SELECT * FROM usuarios WHERE id = ?', [$id]));
    avisar('Todo listo. Esta es la administración de Patitas a Casa.');
    ir('/admin');
}
function clave_floja(string $p): ?string { return mb_strlen($p) < 10 ? 'La contraseña tiene que tener al menos 10 caracteres.' : (strlen($p) > 200 ? 'Es demasiado larga.' : null); }

// ---------- Entrar y salir ----------
function p_entrar(array $x = [], array $errores = []): void { if (usuario()) ir(usuario()['rol'] === 'admin' ? '/admin' : '/panel'); pagina('entrar', ['titulo' => 'Entrar', 'errores' => $errores, 'noindex' => true], $errores ? 422 : 200); }
function h_entrar(): void
{
    if (!permitido('entrar', 8, 900)) { p_entrar([], ['general' => 'Demasiados intentos. Espera 15 minutos.']); return; }
    $u = fila('SELECT * FROM usuarios WHERE email = ? AND activo = 1', [mb_strtolower(campo('email', 160))]);
    $ok = password_verify((string) ($_POST['clave'] ?? ''), $u['clave'] ?? '$2y$10$abcdefghijklmnopqrstuuWv0WbY1XcT2rH0oT1kZb1mQeZb1mQeZ');
    if (!$u || !$ok) { p_entrar([], ['general' => 'El correo o la contraseña no son correctos.']); return; }
    sesion();
    $volver = $_SESSION['volver'] ?? null;
    entrar($u); unset($_SESSION['volver']);
    ir($volver && preg_match('~^/(panel|admin)~', $volver) ? $volver : ($u['rol'] === 'admin' ? '/admin' : '/panel'));
}
function h_salir(): void { salir(); ir('/'); }
function p_olvide(): void { pagina('olvide', ['titulo' => 'Recuperar el acceso', 'noindex' => true]); }
function h_olvide(): void
{
    $u = fila('SELECT * FROM usuarios WHERE email = ? AND activo = 1', [mb_strtolower(campo('email', 160))]);
    if ($u && permitido('olvide', 5, 3600)) enviar($u['email'], 'Crea una contraseña nueva', 'Contraseña nueva', '<p>Has pedido cambiar la contraseña. El enlace sirve durante dos horas. Si no has sido tú, no hagas nada.</p>', ['Crear la contraseña', crear_enlace_clave((int) $u['id'], '+2 hours')]);
    pagina('mensaje', ['titulo' => 'Mira tu correo', 'texto' => 'Si ese correo tiene acceso, te hemos enviado un enlace para crear una contraseña nueva.', 'noindex' => true]);
}
function usuario_de_enlace(array $x): array
{
    $u = fila('SELECT * FROM usuarios WHERE ficha = ? AND ficha_caduca > ? AND activo = 1', [hash('sha256', $x['f']), ahora()]);
    if (!$u) { pagina('mensaje', ['titulo' => 'Este enlace ya no sirve', 'texto' => 'Ha caducado o ya se ha usado. Pide otro desde «He olvidado la contraseña».', 'noindex' => true], 410); exit; }
    header('Referrer-Policy: no-referrer');
    return $u;
}
function p_clave(array $x, array $errores = []): void { pagina('clave', ['titulo' => 'Crea tu contraseña', 'u' => usuario_de_enlace($x), 'errores' => $errores, 'noindex' => true], $errores ? 422 : 200); }
function h_clave(array $x): void
{
    $u = usuario_de_enlace($x); $p = (string) ($_POST['clave'] ?? '');
    if ($m = clave_floja($p)) { p_clave($x, ['clave' => $m]); return; }
    actualizar('usuarios', (int) $u['id'], ['clave' => password_hash($p, PASSWORD_DEFAULT), 'ficha' => null, 'ficha_caduca' => null]);
    entrar($u); avisar('Contraseña guardada.');
    ir($u['rol'] === 'admin' ? '/admin' : '/panel');
}

// ---------- Panel del refugio ----------
/** El refugio con el que se trabaja: el propio, o el que elija la administración. */
function mi_refugio(): array
{
    $u = exigir_rol('refugio');
    $id = (int) $u['refugio_id'];
    if ($u['rol'] === 'admin') {
        sesion();
        if (isset($_GET['refugio'])) $_SESSION['refugio'] = (int) campo('refugio', 8, $_GET);
        $id = (int) ($_SESSION['refugio'] ?? 0);
        if (!$id) { avisar('Elige primero un refugio.', 'mal'); ir('/admin/refugios'); }
    }
    return fila('SELECT * FROM refugios WHERE id = ?', [$id]) ?? no_encontrado();
}
function sin_leer(int $rid): int { return (int) valor('SELECT COUNT(*) FROM mensajes WHERE refugio_id = ? AND leido = 0', [$rid]); }
function p_panel(): void
{
    $r = mi_refugio();
    pagina('panel/inicio', ['titulo' => 'Panel del refugio', 'r' => $r, 'noindex' => true, 'sinleer' => sin_leer((int) $r['id']),
        'animales' => con_portada(filas("SELECT * FROM adopciones WHERE refugio_id = ? ORDER BY CASE estado WHEN 'disponible' THEN 0 WHEN 'reservado' THEN 1 WHEN 'oculto' THEN 2 ELSE 3 END, actualizado DESC", [$r['id']]), 'adopcion'),
        'entradas' => con_portada(filas("SELECT * FROM avisos WHERE refugio_id = ? AND estado = 'activo' ORDER BY id DESC LIMIT 30", [$r['id']]), 'aviso'),
        'cerca' => $r['lat'] ? buscar_avisos(['tipo' => 'perdido', 'lat' => (float) $r['lat'], 'lng' => (float) $r['lng'], 'radio' => 40], 12) : []]);
}
function animal_propio(int $id, array $r): array { return fila('SELECT * FROM adopciones WHERE id = ? AND refugio_id = ?', [$id, $r['id']]) ?? no_encontrado(); }
function p_animal(array $x, array $errores = []): void
{
    $r = mi_refugio();
    $a = isset($x['id']) ? animal_propio((int) $x['id'], $r) : null;
    pagina('panel/animal', ['titulo' => $a ? $a['nombre'] : 'Nuevo animal en adopción', 'r' => $r, 'a' => $a, 'fotos' => $a ? fotos('adopcion', (int) $a['id']) : [], 'errores' => $errores, 'v' => $errores ? $_POST : ($a ?? []), 'noindex' => true], $errores ? 422 : 200);
}
function h_animal(array $x): void
{
    $r = mi_refugio();
    $a = isset($x['id']) ? animal_propio((int) $x['id'], $r) : null;
    $accion = campo('accion', 12);
    if ($a && $accion === 'borrar') { borrar_fotos('adopcion', (int) $a['id']); ejecutar('DELETE FROM adopciones WHERE id = ?', [$a['id']]); avisar('Ficha eliminada.'); ir('/panel'); }
    if ($a && $accion === 'foto') { $f = fila("SELECT * FROM fotos WHERE id = ? AND de = 'adopcion' AND de_id = ?", [(int) campo('foto', 10), $a['id']]); if ($f) { borrar_foto($f); avisar('Foto eliminada.'); } ir("/panel/animal/$a[id]"); }
    if ($a && $accion === 'estado') { actualizar('adopciones', (int) $a['id'], ['estado' => opcion('estado', ESTADOS_ADOPCION, $a['estado']), 'actualizado' => ahora()]); avisar($_POST['estado'] === 'adoptado' ? "¡$a[nombre] ya tiene casa!" : 'Estado cambiado.'); ir('/panel'); }
    $d = ['nombre' => campo('nombre', 60), 'especie' => opcion('especie', ESPECIES), 'raza' => campo('raza', 80) ?: null, 'sexo' => opcion('sexo', SEXOS) ?: null, 'edad' => opcion('edad', EDADES) ?: null, 'edad_texto' => campo('edad_texto', 40) ?: null, 'tamano' => opcion('tamano', TAMANOS) ?: null,
        'colores' => implode(',', array_intersect(array_keys(COLORES), (array) ($_POST['colores'] ?? []))) ?: null, 'con_perros' => opcion('con_perros', TRES) ?: null, 'con_gatos' => opcion('con_gatos', TRES) ?: null, 'con_ninos' => opcion('con_ninos', TRES) ?: null,
        'esterilizado' => marcado('esterilizado'), 'vacunado' => marcado('vacunado'), 'chip' => marcado('chip'), 'urgente' => marcado('urgente'), 'acogida' => marcado('acogida'), 'descripcion' => campo('descripcion', 3000) ?: null, 'estado' => opcion('estado', ESTADOS_ADOPCION, 'disponible'), 'actualizado' => ahora()];
    $err = [];
    if ($d['nombre'] === '') $err['nombre'] = 'Ponle un nombre.';
    if (!$d['especie']) $err['especie'] = 'Elige qué animal es.';
    $hay = hay_fotos();
    if (!$a && !$hay) $err['fotos'] = 'Añade al menos una foto.';
    if ($err) { p_animal($x, $err); return; }
    if ($a) { actualizar('adopciones', (int) $a['id'], $d); $id = (int) $a['id']; }
    else $id = insertar('adopciones', $d + ['codigo' => codigo(), 'refugio_id' => $r['id'], 'creado' => ahora()]);
    foreach (guardar_fotos('fotos', 'adopcion', $id, 8) as $m) avisar($m, 'mal');
    avisar($a ? 'Cambios guardados.' : "$d[nombre] ya está en la página de adopción.");
    ir('/panel');
}
function datos_refugio(array &$err): array
{
    $lat = coordenada('lat'); $lng = coordenada('lng');
    $d = ['direccion' => campo('direccion', 220) ?: null, 'municipio' => campo('municipio', 90) ?: null, 'lat' => $lat, 'lng' => $lng, 'exacta' => marcado('exacta'), 'horario' => campo('horario', 600) ?: null, 'descripcion' => campo('descripcion', 3000) ?: null, 'aviso' => campo('aviso', 400) ?: null, 'email' => mb_strtolower(campo('email', 160)) ?: null, 'actualizado' => ahora()];
    foreach (['tel', 'tel2', 'whatsapp'] as $k) { $v = campo($k, 30); $d[$k] = telefono($v) ?: null; if ($v !== '' && !$d[$k]) $err[$k] = 'Ese teléfono no parece correcto.'; }
    foreach (['web', 'facebook', 'instagram'] as $k) { $v = campo($k, 200); $d[$k] = web_valida($v) ?: null; if ($v !== '' && !$d[$k]) $err[$k] = 'Esa dirección web no parece correcta.'; }
    if ($d['email'] && !correo_valido($d['email'])) $err['email'] = 'Ese correo no parece correcto.';
    if ($lat !== null && !en_provincia($lat, $lng)) $err['lugar'] = 'Ese punto queda fuera de la provincia de Cáceres.';
    if ($lat !== null && !$d['municipio'] && !isset($err['lugar'])) $d['municipio'] = direccion_de($lat, $lng)['municipio'];
    return $d;
}
function p_ficha(array $x = [], array $errores = []): void { $r = mi_refugio(); pagina('panel/ficha', ['titulo' => 'Datos del refugio', 'r' => $r, 'v' => $errores ? $_POST : $r, 'errores' => $errores, 'leaflet' => true, 'noindex' => true], $errores ? 422 : 200); }
function h_ficha(): void
{
    $r = mi_refugio(); $err = []; $d = datos_refugio($err);
    if ($err) { p_ficha([], $err); return; }
    actualizar('refugios', (int) $r['id'], $d + ['confirmado' => 1]);
    avisar('Datos guardados.'); ir('/panel/ficha');
}
function p_mensajes(): void
{
    $r = mi_refugio();
    $l = filas("SELECT m.*, a.nombre AS animal, a.codigo FROM mensajes m LEFT JOIN adopciones a ON m.de = 'adopcion' AND a.id = m.de_id WHERE m.refugio_id = ? ORDER BY m.id DESC LIMIT 200", [$r['id']]);
    pagina('panel/mensajes', ['titulo' => 'Mensajes', 'r' => $r, 'lista' => $l, 'noindex' => true]);
    ejecutar('UPDATE mensajes SET leido = 1 WHERE refugio_id = ?', [$r['id']]);
}

// ---------- Administración ----------
function p_admin(): void
{
    $u = exigir_rol('admin');
    $c = fn(string $s, array $p = []) => (int) valor($s, $p);
    pagina('admin/inicio', ['titulo' => 'Administración', 'noindex' => true, 'u' => $u,
        'hoy' => $c('SELECT COUNT(*) FROM visitas WHERE dia = ?', [date('Y-m-d')]), 'mes' => $c('SELECT COUNT(DISTINCT huella) FROM visitas WHERE dia >= ?', [date('Y-m-01')]), 'personas' => $c('SELECT COUNT(*) FROM personas'),
        'n' => ['Avisos activos' => $c("SELECT COUNT(*) FROM avisos WHERE estado = 'activo'"), 'Publicados en 7 días' => $c('SELECT COUNT(*) FROM avisos WHERE creado > ?', [ahora('-7 days')]), 'Ya en casa' => $c("SELECT COUNT(*) FROM avisos WHERE estado = 'reunido'"), 'En adopción' => $c("SELECT COUNT(*) FROM adopciones WHERE estado = 'disponible'"), 'Alertas activas' => $c('SELECT COUNT(*) FROM alertas WHERE confirmada = 1'), 'Correos sin enviar' => $c("SELECT COUNT(*) FROM correos WHERE estado IN ('cola', 'fallido')")],
        'solicitudes' => filas("SELECT * FROM solicitudes WHERE estado = 'pendiente' ORDER BY id DESC"),
        'denuncias' => filas("SELECT d.*, a.codigo, a.estado AS aestado FROM denuncias d LEFT JOIN avisos a ON d.de = 'aviso' AND a.id = d.de_id WHERE d.resuelta = 0 ORDER BY d.id DESC LIMIT 100"),
        'usuarios' => filas('SELECT u.*, r.nombre AS refugio FROM usuarios u LEFT JOIN refugios r ON r.id = u.refugio_id ORDER BY u.rol, u.email')]);
}
function p_admin_visitas(): void
{
    exigir_rol('admin');
    $d = (int) opcion('dias', ['7' => 1, '30' => 1, '90' => 1, '365' => 1], '30', $_GET);
    pagina('admin/visitas', ['titulo' => 'Visitas y usuarios', 'noindex' => true, 'dias' => $d, 'x' => estadisticas($d)]);
}
function p_admin_avisos(): void
{
    exigir_rol('admin');
    $e = opcion('estado', ['activo' => 1, 'reunido' => 1, 'cerrado' => 1, 'oculto' => 1], '', $_GET); $q = campo('q', 60, $_GET);
    $w = ['1 = 1']; $p = [];
    if ($e) { $w[] = 'estado = ?'; $p[] = $e; }
    if ($q) { $w[] = '(codigo = ? OR nombre LIKE ? OR email LIKE ? OR municipio LIKE ?)'; array_push($p, mb_strtolower($q), "%$q%", "%$q%", "%$q%"); }
    pagina('admin/avisos', ['titulo' => 'Avisos', 'e' => $e, 'q' => $q, 'noindex' => true, 'lista' => con_portada(filas('SELECT * FROM avisos WHERE ' . implode(' AND ', $w) . ' ORDER BY id DESC LIMIT 200', $p), 'aviso')]);
}
function h_admin_avisos(): void
{
    exigir_rol('admin');
    $id = (int) campo('id', 10); $acc = campo('accion', 12);
    if ($acc === 'denuncia') { ejecutar('UPDATE denuncias SET resuelta = 1 WHERE id = ?', [$id]); avisar('Denuncia resuelta.'); ir('/admin'); }
    $a = fila('SELECT * FROM avisos WHERE id = ?', [$id]) ?? no_encontrado();
    if ($acc === 'ocultar') actualizar('avisos', $id, ['estado' => 'oculto', 'cerrado' => ahora()]);
    if ($acc === 'mostrar') { actualizar('avisos', $id, ['estado' => 'activo', 'cerrado' => null]); ejecutar("UPDATE denuncias SET resuelta = 1 WHERE de = 'aviso' AND de_id = ?", [$id]); }
    if ($acc === 'borrar') { borrar_aviso($a); ejecutar("UPDATE denuncias SET resuelta = 1 WHERE de = 'aviso' AND de_id = ?", [$id]); }
    avisar('Hecho.'); ir('/admin/avisos');
}
function p_admin_refugios(): void
{
    exigir_rol('admin');
    pagina('admin/refugios', ['titulo' => 'Refugios', 'noindex' => true, 'lista' => filas("SELECT r.*, (SELECT COUNT(*) FROM adopciones a WHERE a.refugio_id = r.id AND a.estado = 'disponible') AS animales, (SELECT COUNT(*) FROM usuarios u WHERE u.refugio_id = r.id AND u.activo = 1) AS cuentas FROM refugios r ORDER BY r.activo DESC, r.nombre")]);
}
function p_admin_refugio(array $x, array $errores = []): void
{
    exigir_rol('admin');
    $r = isset($x['id']) ? (fila('SELECT * FROM refugios WHERE id = ?', [(int) $x['id']]) ?? no_encontrado()) : null;
    pagina('admin/refugio', ['titulo' => $r['nombre'] ?? 'Nuevo refugio', 'r' => $r, 'v' => $errores ? $_POST : ($r ?? ['activo' => 1, 'exacta' => 1]), 'errores' => $errores, 'leaflet' => true, 'noindex' => true], $errores ? 422 : 200);
}
function h_admin_refugio(array $x): void
{
    exigir_rol('admin');
    $err = []; $d = datos_refugio($err) + ['nombre' => campo('nombre', 140), 'tipo' => opcion('tipo', TIPOS_REFUGIO, 'protectora'), 'cp' => campo('cp', 10) ?: null, 'notas' => campo('notas', 2000) ?: null, 'confirmado' => marcado('confirmado'), 'activo' => marcado('activo')];
    if ($d['nombre'] === '') $err['nombre'] = 'Escribe el nombre.';
    if ($err) { p_admin_refugio($x, $err); return; }
    if (isset($x['id'])) actualizar('refugios', (int) $x['id'], $d);
    else {
        $s = $b = slug($d['nombre']) ?: 'refugio'; $i = 2;
        while (fila('SELECT id FROM refugios WHERE slug = ?', [$s])) $s = "$b-" . $i++;
        insertar('refugios', $d + ['slug' => $s, 'creado' => ahora()]);
    }
    avisar('Refugio guardado.'); ir('/admin/refugios');
}
function h_admin_solicitud(): void
{
    exigir_rol('admin');
    $s = fila("SELECT * FROM solicitudes WHERE id = ? AND estado = 'pendiente'", [(int) campo('id', 10)]) ?? no_encontrado();
    if (campo('accion', 12) !== 'aprobar') { actualizar('solicitudes', (int) $s['id'], ['estado' => 'rechazada']); avisar('Solicitud rechazada.'); ir('/admin'); }
    $rid = (int) $s['refugio_id'];
    if (!$rid) {
        $b = $sl = slug($s['entidad']) ?: 'refugio'; $i = 2;
        while (fila('SELECT id FROM refugios WHERE slug = ?', [$sl])) $sl = "$b-" . $i++;
        $m = null; foreach (municipios() as $y) if (slug($y['n']) === slug((string) $s['municipio'])) $m = $y;
        $rid = insertar('refugios', ['slug' => $sl, 'nombre' => $s['entidad'], 'municipio' => $m['n'] ?? $s['municipio'], 'lat' => $m['lat'] ?? null, 'lng' => $m['lng'] ?? null, 'exacta' => 0, 'tel' => $s['tel'], 'email' => $s['email'], 'confirmado' => 1, 'activo' => 1, 'creado' => ahora()]);
    }
    dar_acceso($s['email'], $s['persona'], $rid, $s['entidad']);
    actualizar('solicitudes', (int) $s['id'], ['estado' => 'aprobada', 'refugio_id' => $rid]);
    avisar("Acceso creado. $s[email] recibirá un enlace para poner su contraseña."); ir('/admin');
}
function dar_acceso(string $email, ?string $nombre, int $rid, string $entidad): void
{
    $u = fila('SELECT * FROM usuarios WHERE email = ?', [$email]);
    if ($u && $u['rol'] === 'admin') return;
    if ($u) { actualizar('usuarios', (int) $u['id'], ['refugio_id' => $rid, 'activo' => 1]); $id = (int) $u['id']; }
    else $id = insertar('usuarios', ['email' => $email, 'nombre' => $nombre, 'rol' => 'refugio', 'refugio_id' => $rid, 'creado' => ahora()]);
    anotar_persona('refugio', $email, null);
    enviar($email, 'Ya podéis entrar en Patitas a Casa', 'Bienvenidos, ' . e($entidad), '<p>Ya podéis publicar animales en adopción, registrar los que entran en el refugio y corregir vuestros datos. Para empezar, crea tu contraseña. El enlace sirve durante siete días.</p>', ['Crear mi contraseña', crear_enlace_clave($id)]);
}
function h_admin_usuario(): void
{
    $yo = exigir_rol('admin');
    if (campo('accion', 12) === 'invitar') {
        $c = mb_strtolower(campo('email', 160)); $r = fila('SELECT * FROM refugios WHERE id = ?', [(int) campo('refugio_id', 8)]);
        if (!correo_valido($c) || !$r) { avisar('Revisa el correo y el refugio.', 'mal'); ir('/admin/refugios'); }
        dar_acceso($c, null, (int) $r['id'], $r['nombre']); avisar("Invitación enviada a $c."); ir('/admin/refugios');
    }
    $u = fila('SELECT * FROM usuarios WHERE id = ?', [(int) campo('id', 10)]) ?? no_encontrado();
    if ((int) $u['id'] === (int) $yo['id']) { avisar('No puedes quitarte el acceso a ti mismo.', 'mal'); ir('/admin'); }
    actualizar('usuarios', (int) $u['id'], ['activo' => $u['activo'] ? 0 : 1]);
    avisar($u['activo'] ? 'Acceso retirado.' : 'Acceso devuelto.'); ir('/admin');
}
function p_admin_ajustes(): void { exigir_rol('admin'); pagina('admin/ajustes', ['titulo' => 'Ajustes', 'a' => ajustes(), 'noindex' => true]); }
function h_admin_ajustes(): void
{
    $u = exigir_rol('admin');
    if (campo('accion', 12) === 'probar') {
        $ok = mandar($u['email'], 'Prueba de correo', vista('correo', ['titulo' => 'El correo funciona', 'html' => '<p>Si lees esto, Patitas a Casa puede enviar avisos.</p>', 'boton' => null]), null);
        avisar($ok ? "Correo de prueba enviado a $u[email]. Si no llega, mira en el correo no deseado." : 'El servidor no ha podido enviar el correo. Revisa los datos.', $ok ? 'bien' : 'mal'); ir('/admin/ajustes');
    }
    foreach (['titular', 'titular_nif', 'titular_direccion', 'contacto', 'correo_de', 'smtp_servidor', 'smtp_puerto', 'smtp_usuario', 'correos_hora'] as $k) guardar_ajuste($k, campo($k, 200));
    foreach (['app_ios', 'app_android'] as $k) { $v = campo($k, 200); guardar_ajuste($k, web_valida($v)); }
    if (($_POST['smtp_clave'] ?? '') !== '') guardar_ajuste('smtp_clave', cifrar((string) $_POST['smtp_clave']));
    guardar_ajuste('url', rtrim(url_abs('/'), '/'));
    avisar('Ajustes guardados.'); ir('/admin/ajustes');
}
