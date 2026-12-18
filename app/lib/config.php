<?php
declare(strict_types=1);

/** Configuración del servidor (storage/config.php, fuera de Git). */
function config(?string $clave = null, mixed $defecto = null): mixed
{
    static $c = null;
    if ($c === null) {
        $f = ALMACEN . '/config.php';
        $c = is_file($f) ? (array) require $f : [];
        $c += ['bd' => 'sqlite:' . ALMACEN . '/patitas.sqlite', 'bd_usuario' => null, 'bd_clave' => null, 'secreto' => null, 'url' => null];
        if (!$c['secreto']) {
            $s = ALMACEN . '/secreto';
            if (!is_file($s)) { file_put_contents($s, bin2hex(random_bytes(32))); @chmod($s, 0600); }
            $c['secreto'] = trim((string) file_get_contents($s));
        }
    }
    return $clave === null ? $c : ($c[$clave] ?? $defecto);
}

/** Ajustes editables desde la administración. */
function ajuste(string $clave, string $defecto = ''): string
{
    return ajustes()[$clave] ?? $defecto;
}
function ajustes(bool $recargar = false): array
{
    static $a = null;
    if ($a === null || $recargar) {
        $a = [];
        foreach (filas('SELECT clave, valor FROM ajustes') as $f) $a[$f['clave']] = (string) $f['valor'];
    }
    return $a;
}
function guardar_ajuste(string $clave, string $valor): void
{
    if (fila('SELECT clave FROM ajustes WHERE clave = ?', [$clave])) ejecutar('UPDATE ajustes SET valor = ? WHERE clave = ?', [$valor, $clave]);
    else ejecutar('INSERT INTO ajustes (clave, valor) VALUES (?, ?)', [$clave, $valor]);
    ajustes(true);
}
