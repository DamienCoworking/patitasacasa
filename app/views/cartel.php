<?php $p = $a['tipo'] === 'perdido'; $r = url_abs(aviso_ruta($a)); ?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Cartel · <?= e(aviso_titulo($a)) ?></title>
<link rel="stylesheet" href="<?= recurso('css/cartel.css') ?>"></head>
<body class="t-<?= e($a['tipo']) ?>">
<p class="controles"><button type="button" data-imprimir>Imprimir el cartel</button> <a href="<?= url(aviso_ruta($a)) ?>">Volver al aviso</a></p>
<main class="cartel">
  <h1><?= $p ? 'SE BUSCA' : ($a['tipo'] === 'visto' ? '¿ES TUYO?' : 'ENCONTRADO') ?></h1>
  <div class="foto"><img src="<?= e(foto_url($foto['archivo'] ?? null)) ?>" alt=""></div>
  <h2><?= e(aviso_titulo($a)) ?></h2>
  <p class="rasgos"><?= e(implode(' · ', array_filter([ESPECIES[$a['especie']], $a['raza'], $a['sexo'] && $a['sexo'] !== 'nose' ? SEXOS[$a['sexo']] : '', TAMANOS[$a['tamano']] ?? '', ucfirst(nombres_colores($a['colores']))]))) ?></p>
  <p class="lugar"><strong><?= e($a['direccion']) ?></strong><br><?= e(fecha($a['fecha'])) ?></p>
  <?php if ($a['descripcion']): ?><p class="texto"><?= e(mb_strimwidth(preg_replace('/\s+/', ' ', $a['descripcion']), 0, 210, '…')) ?></p><?php endif ?>
  <div class="pie-cartel">
    <div class="qr" data-qr="<?= e($r) ?>"></div>
    <div><?php if ($a['ver_tel'] && $a['tel']): ?><p class="tel"><?= e(tel_bonito($a['tel'])) ?></p><?php endif ?><p><?= $p ? '¿Lo has visto? Escanea el código y marca dónde.' : 'Escanea el código para ver más y contactar.' ?></p><?php if ($a['recompensa']): ?><p><strong>Se ofrece recompensa</strong></p><?php endif ?></div>
    <img class="marca" src="<?= recurso('img/logo.svg') ?>" alt="Patitas a Casa, Cáceres">
  </div>
</main>
<script src="<?= recurso('vendor/qrcode.js') ?>"></script><script src="<?= recurso('js/cartel.js') ?>"></script>
</body></html>
