<?php
declare(strict_types=1);
// Mantenimiento por línea de órdenes: php bin/tareas.php
if (PHP_SAPI !== 'cli') exit;
define('RAIZ', dirname(__DIR__));
$destino = is_file(RAIZ . '/storage/destino') ? trim((string) file_get_contents(RAIZ . '/storage/destino')) : RAIZ . '/public';
define('PUBLICO', is_dir($destino) ? $destino : RAIZ . '/public');
require RAIZ . '/app/bootstrap.php';
bd();
if (in_array('--preparar', $argv, true)) {
    require RAIZ . '/app/privado.php';
    recontar_personas();
    if (!valor("SELECT COUNT(*) FROM usuarios WHERE rol = 'admin'")) {
        file_put_contents(ALMACEN . '/PRIMER-ACCESO.txt', "Abre esta dirección detrás de tu dominio para crear tu cuenta de administración:\n\n/instalar/" . ficha_instalacion() . "\n");
        @chmod(ALMACEN . '/PRIMER-ACCESO.txt', 0600);
    } else @unlink(ALMACEN . '/PRIMER-ACCESO.txt');
    exit;
}
guardar_ajuste('tarea_ultima', ahora());
echo json_encode(tareas()), "\n";
