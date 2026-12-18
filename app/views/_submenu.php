<?php
$a = $u['rol'] === 'admin' && str_starts_with($ruta, '/admin');
$op = $a ? ['/admin' => 'Resumen', '/admin/visitas' => 'Visitas', '/admin/avisos' => 'Avisos', '/admin/refugios' => 'Refugios', '/admin/ajustes' => 'Ajustes'] : ['/panel' => 'Animales', '/panel/mensajes' => 'Mensajes', '/panel/ficha' => 'Datos del refugio'];
if (!$a && $u['rol'] === 'admin') $op['/admin'] = 'Volver a administración';
?>
<nav class="submenu" aria-label="Gestión"><div class="ancho">
<?php foreach ($op as $r => $t): ?><a href="<?= url($r) ?>"<?= $ruta === $r || ($r === '/panel' && str_starts_with($ruta, '/panel/animal')) || ($r === '/admin/refugios' && str_starts_with($ruta, '/admin/refugio')) ? ' aria-current="page"' : '' ?>><?= e($t) ?><?php if ($r === '/panel/mensajes' && $u['refugio_id'] && ($n = sin_leer((int) $u['refugio_id']))): ?> <b class="cuenta"><?= $n ?></b><?php endif ?></a><?php endforeach ?>
</div></nav>
