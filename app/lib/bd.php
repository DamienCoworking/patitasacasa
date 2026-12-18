<?php
declare(strict_types=1);

const ESQUEMA = 2;

function bd(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO((string) config('bd'), config('bd_usuario'), config('bd_clave'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        if (es_sqlite($pdo)) $pdo->exec('PRAGMA journal_mode=WAL; PRAGMA busy_timeout=5000; PRAGMA foreign_keys=ON;');
        else $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        migrar($pdo);
    }
    return $pdo;
}
function es_sqlite(PDO $p): bool { return $p->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'; }

function consulta(string $sql, array $p = []): PDOStatement
{
    $s = bd()->prepare($sql);
    $s->execute(array_values($p));
    return $s;
}
function filas(string $sql, array $p = []): array { return consulta($sql, $p)->fetchAll(); }
function fila(string $sql, array $p = []): ?array { $r = consulta($sql, $p)->fetch(); return $r === false ? null : $r; }
function valor(string $sql, array $p = []): mixed { $r = consulta($sql, $p)->fetchColumn(); return $r === false ? null : $r; }
function ejecutar(string $sql, array $p = []): int { return consulta($sql, $p)->rowCount(); }
function insertar(string $tabla, array $datos): int
{
    $c = array_keys($datos);
    ejecutar("INSERT INTO $tabla (" . implode(', ', $c) . ') VALUES (' . implode(', ', array_fill(0, count($c), '?')) . ')', array_values($datos));
    return (int) bd()->lastInsertId();
}
function actualizar(string $tabla, int $id, array $datos): void
{
    ejecutar("UPDATE $tabla SET " . implode(', ', array_map(fn($k) => "$k = ?", array_keys($datos))) . ' WHERE id = ?', [...array_values($datos), $id]);
}
function ahora(string $mod = 'now'): string { return date('Y-m-d H:i:s', strtotime($mod)); }

/** Crea las tablas la primera vez. El mismo esquema sirve para MySQL/MariaDB y SQLite. */
function migrar(PDO $pdo): void
{
    $marca = ALMACEN . '/esquema-' . md5((string) config('bd')) . '-' . ESQUEMA;
    if (is_file($marca)) return;
    $lite = es_sqlite($pdo);
    $id = $lite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
    $fin = $lite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $sql = str_replace(['{id}', '{fin}'], [$id, $fin], (string) file_get_contents(RAIZ . '/app/esquema.sql'));
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $orden) {
        try { $pdo->exec($orden); }
        catch (PDOException $e) { if (!preg_match('/exist|duplicate/i', $e->getMessage())) throw $e; }
    }
    if (!(int) $pdo->query('SELECT COUNT(*) FROM refugios')->fetchColumn()) {
        $s = null;
        foreach (json_decode((string) file_get_contents(RAIZ . '/app/data/refugios.json'), true) as $r) {
            $r += ['creado' => date('Y-m-d H:i:s')];
            $s = $pdo->prepare('INSERT INTO refugios (' . implode(',', array_keys($r)) . ') VALUES (' . implode(',', array_fill(0, count($r), '?')) . ')');
            $s->execute(array_values($r));
        }
    }
    foreach (glob(ALMACEN . '/esquema-*') ?: [] as $vieja) @unlink($vieja);
    @touch($marca);
    $GLOBALS['recontar'] = true; // las personas de antes de existir el contador se añaden al cerrar la petición
}
