<?php
declare(strict_types=1);

/** Mantenimiento: correos pendientes, recordatorios, caducidad y borrado de datos personales. */
function tareas(): array
{
    $hecho = ['correos' => vaciar_cola(60)];
    limpiar_sueltos();
    if (ajuste('tarea_diaria') === date('Y-m-d')) return $hecho;
    guardar_ajuste('tarea_diaria', date('Y-m-d'));

    // «¿Sigue perdido?»: a los 21 días sin novedades
    $n = 0;
    foreach (filas("SELECT * FROM avisos WHERE estado = 'activo' AND email IS NOT NULL AND email <> '' AND renovado < ? AND (recordado IS NULL OR recordado < renovado) LIMIT 100", [ahora('-21 days')]) as $a) {
        enviar($a['email'], '¿Seguimos buscando a ' . ($a['nombre'] ?: 'este animal') . '?', '¿Hay novedades?', '<p>Tu aviso lleva tres semanas publicado. Si sigue haciendo falta, renuévalo y volverá a salir arriba. Si ya está en casa, márcalo y nos alegramos contigo.</p><p>Si no haces nada, dejará de verse en dos semanas.</p>', ['Renovar o cerrar el aviso', url_abs(aviso_gestion($a))]);
        actualizar('avisos', (int) $a['id'], ['recordado' => ahora()]); $n++;
    }
    $hecho['recordatorios'] = $n;
    // Un animal visto suelto deja de ser útil a los 30 días; los demás, a los 35 sin renovar
    $hecho['caducados'] = ejecutar("UPDATE avisos SET estado = 'cerrado', cerrado = ? WHERE estado = 'activo' AND ((tipo = 'visto' AND renovado < ?) OR renovado < ?)", [ahora(), ahora('-30 days'), ahora('-35 days')]);
    // Protección de datos: seis meses después de cerrarse se borra todo el aviso
    foreach (filas("SELECT * FROM avisos WHERE estado IN ('cerrado', 'oculto', 'reunido') AND cerrado IS NOT NULL AND cerrado < ? LIMIT 200", [ahora('-6 months')]) as $a) borrar_aviso($a);
    foreach (['DELETE FROM mensajes WHERE creado < ?' => '-12 months', 'DELETE FROM correos WHERE creado < ?' => '-15 days', 'DELETE FROM alertas WHERE confirmada = 0 AND creado < ?' => '-3 days', 'DELETE FROM limites WHERE caduca < ?' => 'now', 'DELETE FROM cache WHERE caduca < ?' => 'now'] as $sql => $t) ejecutar($sql, [ahora($t)]);
    cerrar_dias();
    ejecutar("UPDATE correos SET estado = 'cola' WHERE estado = 'envio' AND creado < ?", [ahora('-1 hour')]);
    return $hecho;
}

/** Fotos subidas que nunca llegaron a publicarse y sesiones viejas: cada archivo cuenta para el límite del alojamiento. */
function limpiar_sueltos(): void
{
    foreach (filas("SELECT * FROM fotos WHERE de = 'temporal' AND de_id < ? LIMIT 300", [time() - 86400]) as $f) borrar_foto($f);
    foreach (glob(ALMACEN . '/sesiones/sess_*') ?: [] as $s) {
        $edad = time() - (int) @filemtime($s);
        if ($edad > 31 * 86400 || ($edad > 3600 && !str_contains((string) @file_get_contents($s), 'usuario'))) @unlink($s);
    }
}
