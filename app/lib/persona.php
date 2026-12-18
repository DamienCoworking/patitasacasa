<?php
declare(strict_types=1);

/**
 * «Recordar mis datos»: una cookie cifrada con el nombre, el correo, el teléfono y los avisos publicados desde ese aparato.
 * Los navegadores no admiten más de 400 días, así que se renueva en cada visita: quien vuelve no la pierde nunca.
 */
const COOKIE_YO = 'patitas_yo';
const DIAS_YO = 400;

function yo(): array
{
    static $leida = null, $y = [];
    $c = (string) ($_COOKIE[COOKIE_YO] ?? '');
    if ($leida === $c) return $y;
    $leida = $c;
    $d = $c !== '' && strlen($c) < 4000 ? json_decode(descifrar($c), true) : null;
    return $y = is_array($d) ? $d : [];
}
function recordarme(array $cambios): void
{
    $y = array_filter($cambios, fn($v) => $v !== null && $v !== '') + yo();
    $y['a'] = array_slice(array_values(array_unique(array_map('intval', (array) ($y['a'] ?? [])))), -40);
    $y['d'] = date('Y-m-d');
    poner_recuerdo(cifrar((string) json_encode($y, JSON_UNESCAPED_UNICODE)), time() + DIAS_YO * 86400);
}
function olvidarme(): void { poner_recuerdo('', 1); }
function poner_recuerdo(string $valor, int $caduca): void
{
    if (headers_sent()) return;
    setcookie(COOKIE_YO, $valor, ['expires' => $caduca, 'path' => base() . '/', 'secure' => es_https(), 'httponly' => true, 'samesite' => 'Lax']);
    if ($valor === '') unset($_COOKIE[COOKIE_YO]); else $_COOKIE[COOKIE_YO] = $valor;
}
/** Una vez al día, en cualquier página, vuelve a contar desde cero los 400 días. */
function renovar_recuerdo(): void
{
    if (($y = yo()) && ($y['d'] ?? '') !== date('Y-m-d')) recordarme([]);
}
/** Datos de contacto de un formulario: se guardan si la persona lo ha pedido, ahora o antes. */
function recordar_contacto(?string $nombre, ?string $email, ?string $tel, ?int $ver_tel = null, ?int $aviso = null): void
{
    if (!marcado('recordar') && !yo()) return;
    recordarme(['n' => $nombre, 'e' => $email, 't' => $tel, 'v' => $ver_tel] + ($aviso ? ['a' => [...(array) (yo()['a'] ?? []), $aviso]] : []));
}
/** Los mismos datos con los nombres de los campos, para rellenar un formulario vacío. */
function datos_recordados(string $campo_nombre = 'contacto'): array
{
    $y = yo();
    if (!$y) return [];
    return array_filter([$campo_nombre => $y['n'] ?? null, 'email' => $y['e'] ?? null, 'tel' => $y['t'] ?? null, 'ver_tel' => $y['v'] ?? null], fn($v) => $v !== null && $v !== '');
}
