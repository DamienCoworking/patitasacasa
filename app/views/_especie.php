<fieldset class="campo especies<?= isset($errores['especie']) ? ' con-error' : '' ?>">
  <legend>¿Qué animal es?</legend>
  <div><?php foreach (ESPECIES as $k => $t): ?><label><input type="radio" name="especie" value="<?= $k ?>"<?= ($v['especie'] ?? '') === $k ? ' checked' : '' ?> required><span><img src="<?= recurso("img/e-$k.svg") ?>" alt="" width="56" height="48"><?= e($t) ?></span></label><?php endforeach ?></div>
  <?php if (isset($errores['especie'])): ?><p class="error"><?= e($errores['especie']) ?></p><?php endif ?>
</fieldset>
