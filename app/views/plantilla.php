<?php
/** @var string $contenido @var string $vista */
$u = usuario();
$nombre_pag = !empty($titulo) ? "$titulo · Patitas a Casa" : 'Patitas a Casa · Mascotas perdidas y en adopción en Cáceres';
$desc = $og['desc'] ?? 'Avisa en un minuto de una mascota perdida o de un animal que has visto suelto en la provincia de Cáceres. Refugios cercanos y animales en adopción.';
$ruta = '/' . trim(substr(strtok($_SERVER['REQUEST_URI'] ?? '/', '?'), strlen(base())), '/');
$es = fn(string ...$p) => array_filter($p, fn($x) => $x === '/' ? $ruta === '/' : str_starts_with($ruta, $x)) ? ' aria-current="page"' : '';
$interior = str_starts_with($ruta, '/panel') || str_starts_with($ruta, '/admin');
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($nombre_pag) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<?php if (!empty($noindex)): ?><meta name="robots" content="noindex"><?php endif ?>
<meta name="theme-color" content="#633312">
<meta property="og:site_name" content="Patitas a Casa"><meta property="og:locale" content="es_ES"><meta property="og:type" content="website">
<meta property="og:title" content="<?= e($titulo ?? 'Patitas a Casa, Cáceres') ?>"><meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:image" content="<?= e($og['img'] ?? url_abs('assets/img/compartir.jpg')) ?>"><meta property="og:url" content="<?= e(url_abs($ruta)) ?>"><meta name="twitter:card" content="summary_large_image">
<?php if (empty($noindex)): ?><link rel="canonical" href="<?= e(url_abs($ruta)) ?>"><?php endif ?>
<link rel="icon" href="<?= recurso('img/favicon-32.png') ?>" type="image/png"><link rel="apple-touch-icon" href="<?= recurso('img/apple-touch-icon.png') ?>">
<link rel="manifest" href="<?= url('/manifest.webmanifest') ?>">
<link rel="preload" href="<?= url('assets/fonts/bubblegum.woff2') ?>" as="font" type="font/woff2" crossorigin>
<?php if (!empty($leaflet)): ?><link rel="stylesheet" href="<?= recurso('vendor/leaflet.css') ?>"><?php endif ?>
<link rel="stylesheet" href="<?= recurso('css/app.css') ?>">
</head>
<body data-base="<?= e(url('/')) ?>" class="v-<?= e(strtr($vista, '/_', '--')) ?>">
<a class="saltar" href="#contenido">Ir al contenido</a>
<header class="cabecera">
  <div class="ancho">
    <a class="marca" href="<?= url('/') ?>"><img src="<?= recurso('img/icono.svg') ?>" width="44" height="44" alt=""><span>Patitas a Casa<small>Cáceres</small></span></a>
    <nav class="menu" aria-label="Principal">
      <a href="<?= url('/avisos') ?>"<?= $es('/avisos', '/aviso/') ?>>Avisos</a>
      <a href="<?= url('/adoptar') ?>"<?= $es('/adoptar') ?>>Adoptar</a>
      <a href="<?= url('/refugios') ?>"<?= $es('/refugio') ?>>Refugios</a>
      <a href="<?= url('/que-hacer') ?>"<?= $es('/que-hacer') ?>>Qué hacer</a>
    </nav>
    <a class="boton chico solo-ancho" href="<?= url('/publicar') ?>"><?= icono('mas') ?>Publicar aviso</a>
    <details class="mas"><summary aria-label="Más opciones"><?= icono('menu') ?></summary>
      <div>
        <a href="<?= url('/que-hacer') ?>">Qué hacer si lo pierdes o lo encuentras</a>
        <a href="<?= url('/alertas') ?>">Avísame si pasa algo cerca</a>
        <a href="<?= url('/mis-avisos') ?>">Mis avisos</a>
        <a href="<?= url('/app') ?>">La app para el móvil</a>
        <?php if ($u): ?>
          <?php if ($u['rol'] === 'admin'): ?><a href="<?= url('/admin') ?>">Administración</a><?php endif ?>
          <?php if ($u['refugio_id']): ?><a href="<?= url('/panel') ?>">Panel del refugio</a><?php endif ?>
          <form method="post" action="<?= url('/salir') ?>"><?= campos_ocultos() ?><button>Cerrar sesión</button></form>
        <?php else: ?>
          <a href="<?= url('/entrar') ?>">Entrar (refugios)</a>
        <?php endif ?>
        <button type="button" data-instalar hidden>Poner en la pantalla de inicio</button>
      </div>
    </details>
  </div>
</header>
<?php if (!$interior && !in_array($vista, ['app', 'publicar', 'instalar', 'entrar', 'clave'], true)): ?><aside class="bajar" data-bajar hidden><img src="<?= recurso('img/icono.svg') ?>" alt="" width="40" height="40"><p><strong>La app de Patitas a Casa</strong><?= app_publicada() ? 'Con notificaciones al momento' : 'Muy pronto, con notificaciones' ?></p><a class="boton chico" href="<?= url('/app') ?>"><?= app_publicada() ? 'Descargar' : 'Ver' ?></a><button type="button" data-cerrar-bajar aria-label="Cerrar"><?= icono('cerrar') ?></button></aside><?php endif ?>
<?php if ($interior && $u) echo vista('_submenu', ['u' => $u, 'ruta' => $ruta]) ?>
<main id="contenido">
<?php foreach (avisos_pendientes() as [$c, $t]): ?><p class="aviso-flash <?= e($c) ?>" role="status"><?= e($t) ?></p><?php endforeach ?>
<?= $contenido ?>
</main>
<?php if (empty($sinpie)): ?>
<footer class="pie">
  <div class="ancho">
    <p><img src="<?= recurso('img/logo.svg') ?>" width="120" height="120" alt="Patitas a Casa, Cáceres" loading="lazy"></p>
    <nav aria-label="Pie de página">
      <a href="<?= url('/publicar/perdido') ?>">Busco a mi mascota</a><a href="<?= url('/publicar/visto') ?>">He visto un animal suelto</a><a href="<?= url('/publicar/encontrado') ?>">Tengo un animal conmigo</a><a href="<?= url('/alertas') ?>">Alertas por zona</a><a href="<?= url('/app') ?>">La app</a>
    </nav>
    <nav aria-label="Información">
      <a href="<?= url('/que-hacer') ?>">Qué hacer</a><a href="<?= url('/colaborar') ?>">¿Tienes un refugio?</a><a href="<?= url('/privacidad') ?>">Privacidad</a><a href="<?= url('/aviso-legal') ?>">Aviso legal</a>
    </nav>
    <p class="nota">Gratis y sin registro. Direcciones de <a href="https://www.cartociudad.es" rel="noopener">CartoCiudad</a> (CC BY 4.0, IGN) y mapas de <a href="https://www.openstreetmap.org/copyright" rel="noopener">OpenStreetMap</a>.</p>
  </div>
</footer>
<?php endif ?>
<nav class="barra" aria-label="Accesos rápidos">
  <a href="<?= url('/') ?>"<?= $es('/') ?>><?= icono('casa') ?>Inicio</a>
  <a href="<?= url('/avisos') ?>"<?= $es('/avisos', '/aviso/') ?>><?= icono('mapa') ?>Avisos</a>
  <a class="central" href="<?= url('/publicar') ?>"<?= $es('/publicar') ?>><?= icono('camara') ?>Avisar</a>
  <a href="<?= url('/adoptar') ?>"<?= $es('/adoptar') ?>><?= icono('corazon') ?>Adoptar</a>
  <a href="<?= url('/refugios') ?>"<?= $es('/refugio') ?>><?= icono('refugio') ?>Refugios</a>
</nav>
<?php if (!empty($leaflet)): ?><script src="<?= recurso('vendor/leaflet.js') ?>" defer></script><?php endif ?>
<script src="<?= recurso('js/app.js') ?>" defer></script>
</body>
</html>
