<?php
$q = fn(array $c = []) => url('/avisos?' . http_build_query(array_filter(array_merge(['tipo' => $f['tipo'], 'especie' => $f['especie'], 'q' => $f['q'], 'lat' => $f['lat'] ?? null, 'lng' => $f['lng'] ?? null, 'radio' => $f['radio'] ?? null, 'lugar' => $f['lugar'] ?? null, 'ver' => $mapa ? 'mapa' : null], $c), fn($x) => $x !== null && $x !== '')));
$hay = $f['tipo'] || $f['especie'] || $f['q'] || isset($f['lat']);
?>
<div class="ancho bloque">
  <div class="titular"><h1>Avisos</h1><p class="vistas"><a href="<?= e($q(['ver' => null])) ?>"<?= $mapa ? '' : ' aria-current="true"' ?>><?= icono('lista') ?>Lista</a><a href="<?= e($q(['ver' => 'mapa'])) ?>"<?= $mapa ? ' aria-current="true"' : '' ?>><?= icono('mapa') ?>Mapa</a></p></div>
  <form class="filtros" method="get" action="<?= url('/avisos') ?>" data-filtros>
    <?php if ($mapa): ?><input type="hidden" name="ver" value="mapa"><?php endif ?>
    <div class="buscador" data-lugar-filtro><?= icono('mapa') ?><input type="text" name="lugar" value="<?= e($f['lugar'] ?? '') ?>" placeholder="Calle o pueblo" aria-label="Cerca de" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="sug-filtro"><ul id="sug-filtro" role="listbox" hidden></ul>
      <input type="hidden" name="lat" value="<?= e($f['lat'] ?? '') ?>"><input type="hidden" name="lng" value="<?= e($f['lng'] ?? '') ?>"><button type="button" class="solo-icono" data-aqui aria-label="Usar mi ubicación"><?= icono('punto') ?></button></div>
    <select name="tipo" aria-label="Tipo de aviso"><option value="">Todos los avisos</option><?php foreach (TIPOS as $k => $t): ?><option value="<?= $k ?>"<?= $f['tipo'] === $k ? ' selected' : '' ?>><?= $t['varios'] ?></option><?php endforeach ?></select>
    <select name="especie" aria-label="Animal"><option value="">Todos los animales</option><?php foreach (ESPECIES as $k => $t): ?><option value="<?= $k ?>"<?= $f['especie'] === $k ? ' selected' : '' ?>><?= $t ?></option><?php endforeach ?></select>
    <?php if (isset($f['lat'])): ?><select name="radio" aria-label="Distancia"><?php foreach ([2, 5, 10, 20, 50, 100] as $r): ?><option value="<?= $r ?>"<?= $f['radio'] === $r ? ' selected' : '' ?>>A menos de <?= $r ?> km</option><?php endforeach ?></select><?php endif ?>
    <button class="boton chico">Filtrar</button><?php if ($hay): ?><a class="quitar" href="<?= url('/avisos' . ($mapa ? '?ver=mapa' : '')) ?>">Quitar filtros</a><?php endif ?>
  </form>
  <?php if ($mapa): ?>
    <div class="mapa mapa-grande" data-mapa-lista data-lat="<?= e($f['lat'] ?? '') ?>" data-lng="<?= e($f['lng'] ?? '') ?>"></div><?= datos_js('puntos', para_mapa($lista)) ?>
    <p class="leyenda"><?php foreach (TIPOS as $k => $t): ?><span class="t-<?= $k ?>"><i></i><?= $t['varios'] ?></span><?php endforeach ?></p>
  <?php elseif ($lista): ?>
    <div class="rejilla"><?php foreach ($lista as $a) echo vista('_tarjeta', ['a' => $a]) ?></div>
    <p class="paginas"><?php if ($n > 1): ?><a class="boton claro" href="<?= e($q(['p' => $n - 1])) ?>">Más recientes</a><?php endif ?><?php if ($mas): ?><a class="boton claro" href="<?= e($q(['p' => $n + 1])) ?>">Ver más</a><?php endif ?></p>
  <?php else: ?>
    <div class="vacio"><p><strong><?= $hay ? 'No hay avisos con esos filtros.' : 'Ahora mismo no hay ningún aviso.' ?></strong></p><p><?= $hay ? 'Prueba con más distancia o quita algún filtro.' : 'Ojalá siga así. Puedes pedir que te avisemos si cambia.' ?></p><p class="acciones centro"><a class="boton" href="<?= url('/publicar') ?>">Publicar un aviso</a><a class="boton claro" href="<?= url('/alertas') ?>">Avisadme si hay uno cerca</a></p></div>
  <?php endif ?>
</div>
