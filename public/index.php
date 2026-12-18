<?php
declare(strict_types=1);
// La raíz del proyecto es la carpeta de encima, salvo cuando el despliegue copia
// «public» a otra carpeta: entonces .raiz.php dice dónde está el proyecto.
$raiz = is_file(__DIR__ . '/../app/bootstrap.php') ? dirname(__DIR__) : (is_file(__DIR__ . '/.raiz.php') ? require __DIR__ . '/.raiz.php' : null);
if (!$raiz) { http_response_code(500); exit('Falta la configuración del despliegue.'); }
define('RAIZ', $raiz);
define('PUBLICO', __DIR__);
// Servidor de desarrollo de PHP: deja pasar los archivos reales
if (PHP_SAPI === 'cli-server') {
    $f = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($f) && !str_ends_with($f, '.php')) return false;
}
require RAIZ . '/app/bootstrap.php';
require RAIZ . '/app/rutas.php';
despachar();
