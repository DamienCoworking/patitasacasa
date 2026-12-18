<div class="campo fotos<?= isset($errores['fotos']) ? ' con-error' : '' ?>" data-fotos data-max="<?= (int) ($max ?? 5) ?>" data-subir="<?= url('/api/foto') ?>" data-firma="<?= e(firma_form()) ?>"<?= admite_webp() ? ' data-webp' : '' ?>>
  <span class="rotulo"><?= e($etiqueta ?? 'Fotos') ?></span>
  <?php if (!empty($ayuda)): ?><p class="ayuda"><?= e($ayuda) ?></p><?php endif ?>
  <div class="fotos-botones">
    <label class="boton camara"><?= icono('camara') ?>Hacer foto<input type="file" accept="image/*" capture="environment" data-camara></label>
    <label class="boton claro"><?= icono('galeria') ?>Elegir foto<input type="file" name="fotos[]" accept="image/jpeg,image/png,image/webp,image/heic,image/*" multiple data-galeria></label>
  </div>
  <div class="miniaturas" data-miniaturas></div>
  <?= vista('_muralla') ?>
  <?php if (isset($errores['fotos'])): ?><p class="error"><?= e($errores['fotos']) ?></p><?php elseif (!empty($errores)): ?><p class="error">Vuelve a añadir las fotos: el navegador no las guarda.</p><?php endif ?>
</div>
