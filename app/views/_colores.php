<?php $sel = is_array($v['colores'] ?? null) ? $v['colores'] : explode(',', (string) ($v['colores'] ?? '')); ?>
<fieldset class="campo colores">
  <legend>Colores</legend>
  <div><?php foreach (COLORES as $k => [$t, $c]): ?><label><input type="checkbox" name="colores[]" value="<?= $k ?>"<?= in_array($k, $sel, true) ? ' checked' : '' ?>><span><i style="background:<?= e($c) ?>"></i><?= e($t) ?></span></label><?php endforeach ?></div>
</fieldset>
