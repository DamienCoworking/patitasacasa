<?php /** Grupo de opciones como botones. $nombre, $rotulo, $lista, $v, $errores */ ?>
<fieldset class="campo opciones<?= isset($errores[$nombre]) ? ' con-error' : '' ?>">
  <legend><?= e($rotulo) ?></legend>
  <div><?php foreach ($lista as $k => $t): ?><label><input type="radio" name="<?= e($nombre) ?>" value="<?= e($k) ?>"<?= (string) ($v[$nombre] ?? '') === (string) $k ? ' checked' : '' ?>><span><?= e(is_array($t) ? $t[0] : $t) ?></span></label><?php endforeach ?></div>
  <?php if (isset($errores[$nombre])): ?><p class="error"><?= e($errores[$nombre]) ?></p><?php endif ?>
</fieldset>
