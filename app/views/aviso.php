<?php
$activo = $a['estado'] === 'activo'; $p = $a['tipo'] === 'perdido'; $casa = $a['estado'] === 'reunido';
$ruta = url_abs(aviso_ruta($a)); $frase = aviso_frase($a);
$datos = array_filter(['Animal' => ESPECIES[$a['especie']], 'Raza' => $a['raza'], 'Sexo' => $a['sexo'] && $a['sexo'] !== 'nose' ? SEXOS[$a['sexo']] : null, 'Tamaño' => TAMANOS[$a['tamano']] ?? null, 'Colores' => ucfirst(nombres_colores($a['colores'])), 'Collar' => $a['collar'],
    'Microchip' => $p ? (['si' => 'Sí', 'no' => 'No'][$a['chip']] ?? null) : (['si' => 'Leído, tiene', 'no' => 'Leído, no tiene', 'nose' => 'Sin leer'][$a['chip']] ?? null)]);
$propio = fn(string $f) => ($errores['form'] ?? '') === $f ? $_POST : [];
?>
<article class="ficha t-<?= e($a['tipo']) ?><?= $casa ? ' en-casa' : '' ?>">
  <div class="ancho ficha-cuerpo">
    <div class="galeria" data-galeria-fotos>
      <?php foreach ($fotos ?: [null] as $i => $f): ?><img src="<?= e(foto_url($f['archivo'] ?? null)) ?>" alt="<?= e($i ? "Otra foto de " . aviso_titulo($a) : 'Foto de ' . aviso_titulo($a)) ?>"<?= $f ? " width=\"$f[ancho]\" height=\"$f[alto]\"" : ' width="400" height="400"' ?><?= $i ? ' loading="lazy"' : '' ?>><?php endforeach ?>
    </div>
    <div class="ficha-datos">
      <p class="sello-grande"><?= $casa ? 'Ya está en casa' : (!$activo ? 'Aviso cerrado' : TIPOS[$a['tipo']]['uno']) ?></p>
      <h1><?= e(aviso_titulo($a)) ?></h1>
      <p class="donde"><?= icono('mapa') ?><span><?= e($a['direccion']) ?></span></p>
      <p class="donde"><?= icono('reloj') ?><span><?= e(ucfirst(hace($a['fecha']))) ?>, <?= date('H:i', strtotime($a['fecha'])) ?></span></p>
      <?php if ($a['herido'] && $activo): ?><p class="urgencia"><?= icono('alerta') ?><span>Parece herido. Si lo ves, llama al <a href="tel:112">112</a>.</span></p><?php endif ?>
      <?php if ($a['recompensa'] && $activo): ?><p class="recompensa">Se ofrece recompensa</p><?php endif ?>
      <?php if ($activo): ?><p class="acciones">
        <?php if ($p): ?><a class="boton grande" href="#pista"><?= icono('ojo') ?>Lo he visto</a><?php endif ?>
        <?php if ($a['ver_tel'] && $a['tel']): ?><a class="boton<?= $p ? ' claro' : ' grande' ?>" href="tel:+<?= e(tel_internacional($a['tel'])) ?>"><?= icono('tel') ?>Llamar</a><a class="boton claro" href="https://wa.me/<?= e(tel_internacional($a['tel'])) ?>?text=<?= rawurlencode("Hola, te escribo por tu aviso en Patitas a Casa: $ruta") ?>" rel="noopener nofollow"><?= icono('chat') ?>WhatsApp</a><?php endif ?>
        <?php if ($a['email']): ?><a class="boton claro" href="#contacto"><?= icono('correo') ?><?= $a['tipo'] === 'encontrado' ? 'Creo que es mío' : 'Escribir' ?></a><?php endif ?>
      </p><?php endif ?>
      <?php if ($a['descripcion']): ?><p class="descripcion"><?= parrafos($a['descripcion']) ?></p><?php endif ?>
      <dl><?php foreach ($datos as $k => $t): ?><div><dt><?= $k ?></dt><dd><?= e($t) ?></dd></div><?php endforeach ?></dl>
      <?php if ($activo): ?><p class="acciones compartir"><button type="button" class="boton chico claro" data-compartir="<?= e($frase) ?>" data-url="<?= e($ruta) ?>"><?= icono('compartir') ?>Compartir</button><a class="boton chico claro" href="https://wa.me/?text=<?= rawurlencode("$frase. Ayúdanos a difundirlo: $ruta") ?>" rel="noopener"><?= icono('chat') ?>Enviar por WhatsApp</a><a class="boton chico claro" href="<?= url(aviso_ruta($a) . '/cartel') ?>" target="_blank"><?= icono('imprimir') ?>Cartel</a></p><?php endif ?>
    </div>
  </div>
</article>
<section class="ancho bloque" id="pistas">
  <h2><?= $pistas ? plural(count($pistas), 'pista', 'pistas') . ' en el mapa' : 'En el mapa' ?></h2>
  <div class="mapa mapa-medio" data-mapa-aviso></div>
  <?= datos_js('aviso-mapa', ['tipo' => $a['tipo'], 'lat' => (float) $a['lat'], 'lng' => (float) $a['lng'], 't' => $p ? 'Se perdió aquí' : 'Aquí', 'pistas' => array_map(fn($x) => ['lat' => (float) $x['lat'], 'lng' => (float) $x['lng'], 't' => fecha($x['fecha'], true)], array_reverse($pistas))]) ?>
  <?php if ($pistas): ?><ol class="pistas"><?php foreach ($pistas as $x): ?><li><?php if ($x['foto']): ?><a href="<?= e(foto_url($x['foto'])) ?>"><img src="<?= e(foto_url($x['foto'], true)) ?>" alt="Foto de la pista" loading="lazy" width="96" height="96"></a><?php endif ?><div><strong><?= e($x['direccion']) ?></strong><span class="tenue"><?= e(fecha($x['fecha'], true)) ?></span><?php if ($x['comentario']): ?><p><?= parrafos($x['comentario']) ?></p><?php endif ?></div></li><?php endforeach ?></ol><?php endif ?>
</section>
<?php if ($activo && $p): ?>
<section class="franja" id="pista"><form class="ancho estrecho bloque formulario" method="post" enctype="multipart/form-data" action="<?= url(aviso_ruta($a) . '/pista') ?>" data-formulario novalidate>
  <h2>Lo he visto</h2><p class="entrada">Dinos dónde y cuándo. La familia lo recibe al momento.</p>
  <?php $ev = $propio('pista'); $er = $ev ? $errores : []; $ev = $ev ?: array_filter(['contacto' => yo()['t'] ?? yo()['e'] ?? null]); ?><?= vista('_errores', ['errores' => $er]) ?><?= campos_ocultos() ?>
  <?= vista('_fotos', ['errores' => $er, 'max' => 3, 'etiqueta' => 'Foto, si has podido']) ?>
  <?= vista('_lugar', ['v' => $ev, 'errores' => $er, 'etiqueta' => 'Dónde lo has visto']) ?>
  <?= vista('_texto', ['n' => 'fecha', 'rotulo' => 'Día y hora', 'tipo' => 'datetime-local', 'v' => ['fecha' => $ev['fecha'] ?? date('Y-m-d\TH:i')], 'errores' => $er]) ?>
  <?= vista('_texto', ['n' => 'comentario', 'rotulo' => 'Qué hacía y hacia dónde iba', 'area' => 3, 'v' => $ev, 'errores' => $er, 'atrs' => 'maxlength="800"']) ?>
  <?= vista('_texto', ['n' => 'contacto', 'rotulo' => 'Tu teléfono o correo (opcional)', 'ayuda' => 'Solo lo recibe la familia.', 'v' => $ev, 'errores' => $er, 'atrs' => 'maxlength="160"']) ?>
  <?= vista('_recordar', ['v' => $ev]) ?>
  <div class="enviar"><button class="boton grande">Enviar la pista</button></div>
</form></section>
<?php endif ?>
<?php if ($activo && $a['email']): ?>
<section class="ancho estrecho bloque" id="contacto"><?php $ev = $propio('contacto'); $er = $ev ? $errores : []; ?>
  <h2><?= $a['tipo'] === 'encontrado' ? '¿Es tu mascota?' : 'Escribir a ' . e($a['contacto'] ?: 'quien lo publicó') ?></h2>
  <p class="entrada"><?= $a['tipo'] === 'encontrado' ? 'Cuenta algo que solo tú sepas: una marca, el número de chip o cómo es el collar.' : 'Recibirá tu mensaje por correo y te responderá directamente.' ?></p>
  <?= vista('_contacto', ['accion' => aviso_ruta($a) . '/contacto', 'v' => $ev, 'errores' => $er]) ?>
</section>
<?php endif ?>
<?php if ($parecidos): ?><section class="ancho bloque"><h2><?= $p ? '¿Puede ser alguno de estos?' : 'Se buscan animales parecidos' ?></h2><div class="rejilla"><?php foreach ($parecidos as $x) echo vista('_tarjeta', ['a' => $x]) ?></div></section><?php endif ?>
<?php if ($activo && !$p): ?><section class="franja"><div class="ancho bloque"><h2>Refugios más cercanos a este lugar</h2><div class="refugios"><?php foreach ($cerca as $r) echo vista('_refugio', ['r' => $r]) ?></div></div></section><?php endif ?>
<div class="ancho bloque"><?= vista('_denunciar', ['de' => 'aviso', 'id' => $a['id']]) ?></div>
