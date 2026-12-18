<section class="portada">
  <div class="portada-texto ancho">
    <h1>Se ha perdido.<br>Vamos a encontrarlo.</h1>
    <p>Una foto, una calle y toda la provincia de Cáceres avisada.</p>
  </div>
  <div class="portada-ciudad" aria-hidden="true"><img class="ciudad" src="<?= recurso('img/ciudad.svg') ?>" alt=""><img class="trio" src="<?= recurso('img/trio.svg') ?>" alt=""></div>
  <div class="portada-muro"><div class="ancho">
    <a class="puerta" href="<?= url('/publicar/perdido') ?>"><?= icono('buscar') ?><strong>Busco a mi mascota</strong><span>Publica el aviso de búsqueda</span></a>
    <a class="puerta" href="<?= url('/publicar/visto') ?>"><?= icono('camara') ?><strong>He visto un animal suelto</strong><span>Haz la foto donde está</span></a>
    <a class="puerta menor" href="<?= url('/publicar/encontrado') ?>"><?= icono('refugio') ?><strong>Tengo un animal conmigo</strong><span>Busca a su familia o el refugio más cercano</span></a>
  </div></div>
</section>
<section class="ancho bloque">
  <div class="titular"><h2>Últimos avisos</h2><?php if ($ultimos): ?><p><a href="<?= url('/avisos') ?>">Ver todos</a> o <a href="<?= url('/avisos?ver=mapa') ?>">abrir el mapa</a></p><?php endif ?></div>
  <?php if ($ultimos): ?>
    <p><button type="button" class="boton claro" data-cerca="<?= e(url('/avisos')) ?>"><?= icono('punto') ?>Ver los que están cerca de mí</button></p>
    <div class="rejilla"><?php foreach ($ultimos as $a) echo vista('_tarjeta', ['a' => $a]) ?></div>
  <?php else: ?>
    <div class="vacio"><img src="<?= recurso('img/trio.svg') ?>" alt="" width="220" height="105"><p><strong>Ahora mismo no hay ningún aviso.</strong></p><p>Si se pierde un animal en tu zona, te lo contamos por correo.</p><p><a class="boton" href="<?= url('/alertas') ?>"><?= icono('campana') ?>Avisadme a mí</a></p></div>
  <?php endif ?>
</section>
<?php if ($adopciones): ?>
<section class="franja"><div class="ancho bloque">
  <div class="titular"><h2>Buscan casa</h2><p><a href="<?= url('/adoptar') ?>">Ver todos los animales en adopción</a></p></div>
  <div class="rejilla"><?php foreach ($adopciones as $a) echo vista('_tarjeta_adopcion', ['a' => $a]) ?></div>
</div></section>
<?php endif ?>
<section class="app-bloque"><div class="ancho"><div><h2>Que te avise el móvil</h2><p><?= app_publicada() ? 'Descarga la app y recibe una notificación' : 'Con la app recibirás una notificación' ?> en cuanto alguien vea a tu mascota o se pierda un animal cerca de ti.</p><?= vista('_tiendas', ['claro' => true]) ?></div><?= vista('_movil') ?></div></section>
<section class="ancho bloque dos">
  <div><h2>¿Has encontrado uno?</h2><p>Cualquier clínica veterinaria puede leerle el microchip. Si no puedes quedártelo, aquí tienes los refugios ordenados por distancia.</p><p class="acciones"><a class="boton" href="<?= url('/refugios') ?>"><?= icono('refugio') ?>Refugios más cercanos</a><a class="boton claro" href="<?= url('/que-hacer') ?>">Qué hacer, paso a paso</a></p></div>
  <div><h2>¿Lleváis un refugio?</h2><p>Publicad vuestros animales en adopción, registrad los que entran y recibid los mensajes en un solo sitio. Es gratis.</p><p class="acciones"><a class="boton claro" href="<?= url('/colaborar') ?>">Pedir acceso</a></p></div>
</section>
<?php if ($reunidos > 0): ?><p class="ancho casa-ya"><?= icono('bien') ?><?= plural($reunidos, 'animal ya ha vuelto', 'animales ya han vuelto') ?> a casa.</p><?php endif ?>
