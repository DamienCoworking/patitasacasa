<article class="refugio">
  <div class="refugio-cab"><h3><a href="<?= url("/refugio/$r[slug]") ?>"><?= e($r['nombre']) ?></a></h3><?php if ($r['km'] !== null): ?><span class="km">a <?= km($r['km']) ?></span><?php endif ?></div>
  <p><?= e(implode(', ', array_filter([$r['direccion'], $r['municipio']]))) ?><?php if (!$r['exacta']): ?> <span class="tenue">(ubicación aproximada)</span><?php endif ?></p>
  <?php if ($r['aviso']): ?><p class="ojo"><?= e($r['aviso']) ?></p><?php endif ?>
  <?php if (!$r['confirmado']): ?><p class="tenue">Datos sin confirmar por la asociación.</p><?php endif ?>
  <?= vista('_llamar', ['r' => $r]) ?>
</article>
