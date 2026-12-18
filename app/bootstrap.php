<?php
declare(strict_types=1);

const VERSION = '1.0.0';
date_default_timezone_set('Europe/Madrid');
mb_internal_encoding('UTF-8');

if (!defined('RAIZ')) define('RAIZ', dirname(__DIR__));
if (!defined('PUBLICO')) define('PUBLICO', RAIZ . '/public');
const ALMACEN = RAIZ . '/storage';

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
if (is_writable(ALMACEN)) ini_set('error_log', ALMACEN . '/errores.log');

foreach (['config', 'bd', 'utiles', 'geo', 'imagen', 'correo', 'sesion', 'persona', 'estadisticas', 'avisos', 'tareas'] as $f) require __DIR__ . "/lib/$f.php";

set_exception_handler(function (Throwable $e): void {
    error_log('[' . date('c') . '] ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    if (PHP_SAPI === 'cli') { fwrite(STDERR, $e->getMessage() . "\n"); exit(1); }
    if (!headers_sent()) http_response_code(500);
    if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) { header('Content-Type: application/json'); echo '{"error":"Error interno"}'; return; }
    echo '<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Algo ha fallado</title>'
       . '<body style="font:18px/1.5 system-ui;max-width:32rem;margin:15vh auto;padding:0 1.5rem;color:#3b2212"><h1>Algo ha fallado</h1><p>No hemos podido completar la operación. Vuelve a intentarlo en un minuto.</p><p>Si es una urgencia con un animal herido, llama al <a href="tel:112">112</a>.</p>';
});
