<a class="tarjeta t-<?= e($a['tipo']) ?>" href="<?= url(aviso_ruta($a)) ?>">
  <span class="foto"><img src="<?= e(foto_url($a['foto'] ?? null, true)) ?>" alt="" loading="lazy" width="300" height="300"><span class="sello"><?= $a['estado'] === 'reunido' ? 'En casa' : TIPOS[$a['tipo']]['uno'] ?></span></span>
  <span class="datos"><strong><?= e(aviso_titulo($a)) ?></strong>
  <span><?= e($a['municipio'] ?: $a['direccion']) ?><?= isset($a['km']) ? ', a ' . km($a['km']) : '' ?></span>
  <span class="tenue"><?= e(ucfirst(hace($a['fecha']))) ?><?= !empty($a['pistas']) ? ' · ' . plural((int) $a['pistas'], 'pista', 'pistas') : '' ?></span></span>
</a>
