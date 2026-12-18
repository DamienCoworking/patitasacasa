<?php $t = $tienda ? TIENDAS[$tienda] : null; $lista = app_publicada(); ?>
<section class="app-bloque app-pagina"><div class="ancho"><div>
  <h1><?= $t ? 'La app llega muy pronto a ' . $t[0] : 'Que te avise el móvil' ?></h1>
  <p><?= $t ? 'Estamos terminando la versión para ' . $t[2] . '. Hasta entonces puedes usar Patitas a Casa desde aquí, con todo lo que ya funciona.' : ($lista ? 'Descarga la app y recibe una notificación en cuanto alguien vea a tu mascota o se pierda un animal cerca de ti.' : 'Con la app recibirás una notificación en cuanto alguien vea a tu mascota o se pierda un animal cerca de ti. Está casi lista.') ?></p>
  <?php if (!$t) echo vista('_tiendas', ['claro' => true]) ?>
</div><?= vista('_movil') ?></div></section>
<?php if (!$lista || $t): ?><section class="ancho bloque"><h2>Lo que puedes hacer ya</h2><div class="dos">
  <div><h3>Ponla en tu pantalla de inicio</h3><p>Se abre como una app, sin descargar nada. En iPhone, toca Compartir y elige «Añadir a pantalla de inicio». En Android, abre el menú del navegador y elige «Instalar» o «Añadir a pantalla de inicio».</p><p><button type="button" class="boton" data-instalar hidden><?= icono('mas') ?>Poner en la pantalla de inicio</button></p></div>
  <div><h3>Recibe los avisos por correo</h3><p>Elige tu calle y la distancia. Te escribimos cuando se pierda o se vea un animal en esa zona.</p><p><a class="boton<?= $t ? '' : ' claro' ?>" href="<?= url('/alertas') ?>"><?= icono('campana') ?>Crear una alerta</a></p></div>
</div></section><?php endif ?>
