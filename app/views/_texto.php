<?php /** Campo de texto. $n, $rotulo, $tipo, $v, $errores, $ayuda, $atrs, $area */ $id = ($pre ?? '') . 'c-' . $n; ?>
<div class="campo<?= isset($errores[$n]) ? ' con-error' : '' ?>">
  <label for="<?= e($id) ?>"><?= e($rotulo) ?></label>
  <?php if (!empty($ayuda)): ?><p class="ayuda" id="<?= e($id) ?>-a"><?= e($ayuda) ?></p><?php endif ?>
  <?php if (!empty($area)): ?><textarea id="<?= e($id) ?>" name="<?= e($n) ?>" rows="<?= (int) $area ?>" <?= $atrs ?? '' ?>><?= e($v[$n] ?? '') ?></textarea>
  <?php else: ?><input type="<?= e($tipo ?? 'text') ?>" id="<?= e($id) ?>" name="<?= e($n) ?>" value="<?= e(($tipo ?? '') === 'password' ? '' : ($v[$n] ?? '')) ?>" <?= $atrs ?? '' ?>><?php endif ?>
  <?php if (isset($errores[$n])): ?><p class="error"><?= e($errores[$n]) ?></p><?php endif ?>
</div>
