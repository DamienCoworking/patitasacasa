<a class="tarjeta t-adopcion" href="<?= url("/adoptar/$a[codigo]") ?>">
  <span class="foto"><img src="<?= e(foto_url($a['foto'] ?? null, true)) ?>" alt="" loading="lazy" width="300" height="300"><?php if ($a['estado'] === 'reservado'): ?><span class="sello gris">Reservado</span><?php elseif ($a['urgente']): ?><span class="sello">Urgente</span><?php endif ?></span>
  <span class="datos"><strong><?= e($a['nombre']) ?></strong>
  <span><?= e(implode(', ', array_filter([ESPECIES[$a['especie']], mb_strtolower(EDADES[$a['edad']] ?? ''), $a['sexo'] && $a['sexo'] !== 'nose' ? mb_strtolower(SEXOS[$a['sexo']]) : '']))) ?></span>
  <span class="tenue"><?= e($a['refugio'] ?? '') ?></span></span>
</a>
