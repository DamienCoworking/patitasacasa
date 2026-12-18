<?php
declare(strict_types=1);

/** Deja el correo en la cola. Los urgentes se intentan al terminar la petición; el resto, con la tarea programada. */
function enviar(string $para, string $asunto, string $titulo, string $html, ?array $boton = null, ?string $responder = null, int $prioridad = 1): void
{
    if (!correo_valido($para)) return;
    $cuerpo = vista('correo', compact('titulo', 'html', 'boton'));
    insertar('correos', ['para' => $para, 'asunto' => mb_substr($asunto, 0, 190), 'html' => $cuerpo, 'responder' => $responder && correo_valido($responder) ? $responder : null, 'prioridad' => $prioridad, 'creado' => ahora()]);
    $GLOBALS['hay_correo'] = true;
}
/**
 * El alojamiento admite un número limitado de correos por hora. Los avisos a las familias y los accesos (prioridad 1)
 * salen primero; las alertas de zona (prioridad 2) dejan siempre sitio libre para ellos y esperan su turno.
 */
function vaciar_cola(int $max = 10): int
{
    $n = 0;
    $tope = max(5, (int) (ajuste('correos_hora') ?: 45));
    $ya = (int) valor('SELECT COUNT(*) FROM correos WHERE enviado > ?', [ahora('-1 hour')]);
    foreach (filas("SELECT * FROM correos WHERE estado = 'cola' AND intentos < 5 ORDER BY prioridad, id LIMIT $max") as $c) {
        if ($ya + $n >= ((int) $c['prioridad'] === 1 ? $tope : (int) ($tope * .7))) break;
        // se reserva antes de enviar para que dos procesos no manden el mismo correo
        if (!ejecutar("UPDATE correos SET estado = 'envio', intentos = intentos + 1 WHERE id = ? AND estado = 'cola'", [$c['id']])) continue;
        $ok = mandar($c['para'], $c['asunto'], $c['html'], $c['responder']);
        ejecutar('UPDATE correos SET estado = ?, enviado = ? WHERE id = ?', [$ok ? 'enviado' : ($c['intentos'] >= 4 ? 'fallido' : 'cola'), ahora(), $c['id']]);
        $n += $ok ? 1 : 0;
    }
    return $n;
}
function remitente(): string
{
    $d = preg_replace('/^www\.|:\d+$/', '', (string) parse_url(url_abs('/'), PHP_URL_HOST)) ?: 'localhost';
    return ajuste('correo_de') ?: "avisos@$d";
}
function mandar(string $para, string $asunto, string $html, ?string $responder): bool
{
    if (getenv('PATITAS_PRUEBAS')) return (bool) file_put_contents(ALMACEN . '/correos-prueba.log', "PARA: $para\nASUNTO: $asunto\nRESPONDER: $responder\n$html\n\n=====\n", FILE_APPEND);
    $de = remitente();
    $nombre = '=?UTF-8?B?' . base64_encode('Patitas a Casa') . '?=';
    $sep = 'p' . bin2hex(random_bytes(10));
    $texto = trim(html_entity_decode(strip_tags(preg_replace(['~<style.*?</style>~s', '~<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>~s', '~</(p|h1|h2|tr|div)>~', '~<br ?/?>~'], ['', '$2: $1', "\n\n", "\n"], $html) ?? ''), ENT_QUOTES, 'UTF-8'));
    $texto = preg_replace("/\n\s*\n\s*/", "\n\n", $texto) ?? $texto;
    $cab = ["From: $nombre <$de>", 'Reply-To: ' . ($responder ?: $de), 'MIME-Version: 1.0', "Content-Type: multipart/alternative; boundary=\"$sep\"", 'Date: ' . date('r'), 'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . substr(strrchr($de, '@'), 1) . '>', 'Auto-Submitted: auto-generated'];
    $cuerpo = "--$sep\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($texto))
        . "--$sep\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . "--$sep--\r\n";
    $as = '=?UTF-8?B?' . base64_encode($asunto) . '?=';
    try {
        if (ajuste('smtp_servidor')) return smtp($de, $para, implode("\r\n", ["To: <$para>", "Subject: $as", ...$cab]) . "\r\n\r\n" . $cuerpo);
        return function_exists('mail') && @mail($para, $as, $cuerpo, implode("\r\n", $cab), "-f$de");
    } catch (Throwable $e) { error_log('Correo: ' . $e->getMessage()); return false; }
}
/** Cliente SMTP mínimo (SSL en 465, STARTTLS en 587). */
function smtp(string $de, string $para, string $datos): bool
{
    $srv = ajuste('smtp_servidor'); $puerto = (int) (ajuste('smtp_puerto') ?: 465);
    $c = @stream_socket_client(($puerto === 465 ? 'ssl://' : 'tcp://') . "$srv:$puerto", $n, $err, 12);
    if (!$c) throw new RuntimeException("SMTP $srv: $err");
    stream_set_timeout($c, 15);
    $leer = function (string $espera) use ($c): void {
        do { $l = (string) fgets($c, 1024); } while (isset($l[3]) && $l[3] === '-');
        if (!str_starts_with($l, $espera)) throw new RuntimeException('SMTP: ' . trim($l));
    };
    $di = function (string $l, string $espera) use ($c, $leer): void { fwrite($c, $l . "\r\n"); $leer($espera); };
    $yo = substr(strrchr($de, '@'), 1);
    $leer('220'); $di("EHLO $yo", '250');
    if ($puerto !== 465) { $di('STARTTLS', '220'); if (!stream_socket_enable_crypto($c, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('SMTP: TLS'); $di("EHLO $yo", '250'); }
    if (ajuste('smtp_usuario')) { $di('AUTH LOGIN', '334'); $di(base64_encode(ajuste('smtp_usuario')), '334'); $di(base64_encode(descifrar(ajuste('smtp_clave'))), '235'); }
    $di("MAIL FROM:<$de>", '250'); $di("RCPT TO:<$para>", '25'); $di('DATA', '354');
    $di(preg_replace('/^\./m', '..', $datos) . "\r\n.", '250');
    fwrite($c, "QUIT\r\n"); fclose($c);
    return true;
}
function cifrar(string $t): string
{
    if ($t === '') return '';
    $iv = random_bytes(12);
    $x = openssl_encrypt($t, 'aes-256-gcm', hash('sha256', (string) config('secreto'), true), OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $x);
}
function descifrar(string $t): string
{
    $b = base64_decode($t, true);
    if (!$b || strlen($b) < 29) return '';
    return (string) openssl_decrypt(substr($b, 28), 'aes-256-gcm', hash('sha256', (string) config('secreto'), true), OPENSSL_RAW_DATA, substr($b, 0, 12), substr($b, 12, 16));
}
