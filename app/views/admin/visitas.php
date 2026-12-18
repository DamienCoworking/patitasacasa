<?php
$mes = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$num = fn($n) => number_format((float) $n, 0, ',', '.');
$anual = $dias > 92;
$dia = fn(string $k) => $anual ? $mes[(int) substr($k, 5, 2) - 1] . ' ' . substr($k, 0, 4) : (int) substr($k, 8, 2) . ' ' . substr($mes[(int) substr($k, 5, 2) - 1], 0, 3);
/** Escala limpia: 4, 10, 20, 50, 100… */
$techo = function (int $m): int { if ($m <= 4) return 4; $p = 10 ** (int) floor(log10($m)); foreach ([1, 2, 3, 4, 5, 6, 8, 10] as $k) if ($k * $p >= $m && ($k * $p) % 2 === 0) return $k * $p; return 10 * $p; };
$grafico = function (string $c, string $titulo, string $uno, string $varios) use ($x, $techo, $dia, $num, $anual) {
    $s = $x['serie']; $max = $techo(max([0, ...array_column($s, $c)])); $k = array_keys($s); $u = count($k) - 1; ?>
    <figure class="grafico" data-grafico><figcaption><?= e($titulo) ?></figcaption>
      <div class="trama"><?php foreach ([$max, $max / 2, 0] as $g): ?><span class="guia" style="bottom:<?= 100 * $g / $max ?>%"><b><?= $num($g) ?></b></span><?php endforeach ?>
      <div class="columnas" tabindex="0" role="img" aria-label="<?= e($titulo . '. Los valores están en la tabla de abajo.') ?>"><?php foreach ($s as $d => $v): ?><i data-t="<?= e($dia($d) . ($d === $k[$u] ? ($anual ? ', hasta hoy' : ', hoy') : '')) ?>" data-v="<?= e($num($v[$c]) . ' ' . ($v[$c] === 1 ? $uno : $varios)) ?>"><em style="height:<?= round(100 * $v[$c] / $max, 2) ?>%"></em></i><?php endforeach ?></div></div>
      <p class="eje"><span><?= e($dia($k[0])) ?></span><span><?= e($dia($k[(int) ($u / 2)])) ?></span><span><?= $anual ? 'Este mes' : 'Hoy' ?></span></p><output class="globo" hidden></output></figure>
<?php };
$lista = function (string $t, array $l, string $vacio) use ($num) { $m = max([1, ...array_map(fn($r) => (int) $r['n'], $l)]); ?>
    <section><h2><?= e($t) ?></h2><?php if ($l): ?><ul class="medidas"><?php foreach ($l as $r): ?><li><span><?= e($r['nombre']) ?></span><b><?= $num($r['n']) ?></b><i><em style="width:<?= max(1, round(100 * $r['n'] / $m, 1)) ?>%"></em></i></li><?php endforeach ?></ul><?php else: ?><p class="tenue"><?= e($vacio) ?></p><?php endif ?></section>
<?php };
$tipos = []; foreach (PERSONAS as $k => $t) if (!empty($x['tipos'][$k])) $tipos[] = ['nombre' => $t, 'n' => $x['tipos'][$k]];
usort($tipos, fn($a, $b) => $b['n'] <=> $a['n']);
?>
<div class="ancho bloque"><h1>Visitas y usuarios</h1>
<dl class="cifras grandes"><div><dt>Visitantes hoy</dt><dd><?= $num($x['hoy']) ?></dd></div><div><dt>Visitantes distintos en <?= $mes[(int) date('n') - 1] ?></dt><dd><?= $num($x['mes']) ?></dd></div><div><dt>Usuarios en total</dt><dd><?= $num($x['personas']) ?></dd></div></dl>
<nav class="periodos" aria-label="Periodo"><?php foreach ([7 => '7 días', 30 => '30 días', 90 => '90 días', 365 => '12 meses'] as $d => $t): ?><a href="<?= url("/admin/visitas?dias=$d") ?>"<?= $dias === $d ? ' aria-current="true"' : '' ?>><?= $t ?></a><?php endforeach ?></nav>
<p class="resumen-periodo"><strong><?= $num($x['visitas']) ?></strong> <?= $x['visitas'] === 1 ? 'visita' : 'visitas' ?>, <strong><?= $num($x['paginas']) ?></strong> páginas vistas<?php if ($x['visitas']): ?>, <strong><?= round(100 * $x['movil'] / $x['visitas']) ?> %</strong> desde el móvil<?php endif ?> y <strong><?= $num($x['nuevas']) ?></strong> <?= $x['nuevas'] === 1 ? 'usuario nuevo' : 'usuarios nuevos' ?>.</p>
<div class="dos graficos"><?php $grafico('visitantes', $anual ? 'Visitas por mes' : 'Visitantes por día', 'visitante', 'visitantes'); $grafico('personas', $anual ? 'Usuarios nuevos por mes' : 'Usuarios nuevos por día', 'usuario nuevo', 'usuarios nuevos') ?></div>
<div class="dos"><?php $lista('Qué miran', $x['secciones'], 'Todavía no hay visitas en este periodo.'); $lista('De dónde vienen', $x['origenes'], 'Todavía no hay visitas en este periodo.'); $lista('Quiénes son los usuarios', $tipos, 'Nadie ha dejado todavía sus datos.'); $lista('Interés por la app', array_map(fn($n) => ['nombre' => $n, 'n' => $x['tiendas'][$n]], array_keys($x['tiendas'])), 'Nadie ha tocado todavía los botones de las tiendas.') ?></div>
<details class="plegado"><summary>Ver los datos en una tabla</summary><div class="tabla"><table><thead><tr><th><?= $anual ? 'Mes' : 'Día' ?></th><th>Visitantes</th><th>Páginas</th><th>Usuarios nuevos</th></tr></thead><tbody><?php foreach (array_reverse($x['serie'], true) as $d => $v): ?><tr><td><?= e($dia($d)) ?></td><td><?= $num($v['visitantes']) ?></td><td><?= $num($v['paginas']) ?></td><td><?= $num($v['personas']) ?></td></tr><?php endforeach ?></tbody></table></div></details>
<p class="tenue">Una visita es una persona en un día. Un usuario es quien ha dejado su correo o su teléfono. No se cuentan los robots ni tus propias visitas mientras tienes la sesión abierta.</p></div>
