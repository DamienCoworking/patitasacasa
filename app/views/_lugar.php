<?php
/** Dirección con sugerencias, ubicación del móvil y mapa con chincheta. $v valores, $errores, $etiqueta, $ayuda */
$lat = $v['lat'] ?? ''; $lng = $v['lng'] ?? '';
?>
<div class="lugar campo<?= isset($errores['lugar']) ? ' con-error' : '' ?>" data-lugar>
  <label for="direccion"><?= e($etiqueta ?? '¿Dónde?') ?></label>
  <?php if (!empty($ayuda)): ?><p class="ayuda"><?= e($ayuda) ?></p><?php endif ?>
  <div class="buscador">
    <?= icono('buscar') ?>
    <input type="text" id="direccion" name="direccion" value="<?= e($v['direccion'] ?? '') ?>" placeholder="Calle, plaza o pueblo" autocomplete="off" autocapitalize="words" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="sugerencias" maxlength="240">
    <ul id="sugerencias" role="listbox" hidden></ul>
  </div>
  <button type="button" class="boton claro ancho-total" data-ubicar><?= icono('punto') ?>Usar mi ubicación</button>
  <input type="hidden" name="lat" value="<?= e($lat) ?>"><input type="hidden" name="lng" value="<?= e($lng) ?>">
  <div class="mapa mapa-elegir" data-mapa-elegir aria-label="Mapa para ajustar el punto"></div>
  <p class="estado-lugar" data-estado-lugar role="status"><?= $lat ? 'Punto marcado. Arrástralo si hace falta.' : 'Toca el mapa o arrastra la chincheta para afinar el punto.' ?></p>
  <?php if (isset($errores['lugar'])): ?><p class="error"><?= e($errores['lugar']) ?></p><?php endif ?>
</div>
