<?php
$p = $tipo === 'perdido'; $vi = $tipo === 'visto';
$intro = ['perdido' => 'Cuanto antes se publique, mejor. Tardas dos minutos.', 'visto' => 'Haz la foto sin asustarlo. Con el lugar y la hora ya ayudas mucho.', 'encontrado' => 'Gracias por cuidarlo. Vamos a buscar a su familia.'][$tipo];
?>
<form class="ancho estrecho bloque formulario" method="post" enctype="multipart/form-data" action="<?= url("/publicar/$tipo") ?>" data-formulario novalidate>
  <h1><?= TIPOS[$tipo]['accion'] ?></h1>
  <p class="entrada"><?= $intro ?></p>
  <?= vista('_errores', compact('errores')) ?>
  <?= campos_ocultos() ?>
  <section class="paso"><h2>La foto</h2>
    <?= vista('_fotos', ['errores' => $errores, 'max' => 5, 'etiqueta' => $p ? 'Fotos recientes, de cuerpo entero y de cara' : 'Foto del animal', 'ayuda' => $p ? 'Hasta cinco.' : 'Si la foto guarda el lugar, lo marcamos solo.']) ?>
  </section>
  <section class="paso"><h2><?= $p ? 'Dónde y cuándo se perdió' : ($vi ? 'Dónde y cuándo lo has visto' : 'Dónde y cuándo lo encontraste') ?></h2>
    <?= vista('_lugar', ['v' => $v, 'errores' => $errores, 'etiqueta' => 'Calle o pueblo', 'ayuda' => 'Escribe las primeras letras y elige en la lista.']) ?>
    <?= vista('_texto', ['n' => 'fecha', 'rotulo' => 'Día y hora', 'tipo' => 'datetime-local', 'v' => ['fecha' => $v['fecha'] ?? date('Y-m-d\TH:i')], 'errores' => $errores, 'atrs' => 'max="' . date('Y-m-d\TH:i', time() + 600) . '"']) ?>
  </section>
  <section class="paso"><h2>Cómo es</h2>
    <?= vista('_especie', compact('v', 'errores')) ?>
    <?php if ($p) echo vista('_texto', ['n' => 'nombre', 'rotulo' => 'Cómo se llama', 'v' => $v, 'errores' => $errores, 'atrs' => 'maxlength="60" autocomplete="off"']) ?>
    <?php if ($vi): ?><details class="plegado"<?= $errores ? ' open' : '' ?>><summary>Añadir colores, tamaño y otros datos</summary><?= vista('_aspecto', compact('v', 'errores')) ?></details>
    <?php else: echo vista('_aspecto', compact('v', 'errores')); echo vista('_opciones', ['nombre' => 'chip', 'rotulo' => 'Microchip', 'lista' => $p ? ['si' => 'Sí tiene', 'no' => 'No tiene', 'nose' => 'No lo sé'] : ['si' => 'Leído: sí tiene', 'no' => 'Leído: no tiene', 'nose' => 'Sin leer todavía'], 'v' => $v, 'errores' => $errores]); endif ?>
    <?= vista('_texto', ['n' => 'descripcion', 'rotulo' => $p ? 'Qué más hay que saber' : 'Qué has visto', 'area' => 4, 'v' => $v, 'errores' => $errores, 'ayuda' => $p ? 'Si es miedoso, a qué nombre responde, si toma medicación, marcas que lo distinguen.' : ($vi ? 'Hacia dónde iba, si se deja acercar, si parece asustado.' : 'Guárdate un detalle, como una cicatriz o el color del collar: servirá para comprobar quién es su familia.'), 'atrs' => 'maxlength="1500"']) ?>
    <div class="campo marca-campo"><?php if ($p): ?><label><input type="checkbox" name="recompensa" value="1"<?= !empty($v['recompensa']) ? ' checked' : '' ?>><span>Ofrezco recompensa</span></label><?php else: ?><label><input type="checkbox" name="herido" value="1"<?= !empty($v['herido']) ? ' checked' : '' ?>><span>Parece herido o enfermo</span></label><?php endif ?></div>
  </section>
  <section class="paso"><h2>Cómo contactar contigo</h2>
    <?php if ($vi): ?><p class="ayuda">Es opcional. Si lo dejas, la familia podrá preguntarte.</p><?php endif ?>
    <?= vista('_texto', ['n' => 'contacto', 'rotulo' => 'Tu nombre', 'v' => $v, 'errores' => $errores, 'atrs' => 'maxlength="90" autocomplete="name"']) ?>
    <?= vista('_texto', ['n' => 'email', 'rotulo' => 'Correo', 'tipo' => 'email', 'v' => $v, 'errores' => $errores, 'ayuda' => 'No se muestra a nadie. Te enviaremos el enlace para cambiar o cerrar el aviso.', 'atrs' => 'maxlength="160" autocomplete="email" inputmode="email"']) ?>
    <?= vista('_texto', ['n' => 'tel', 'rotulo' => 'Teléfono', 'tipo' => 'tel', 'v' => $v, 'errores' => $errores, 'atrs' => 'maxlength="20" autocomplete="tel" inputmode="tel"']) ?>
    <div class="campo marca-campo"><label><input type="checkbox" name="ver_tel" value="1"<?= !empty($v['ver_tel']) ? ' checked' : '' ?>><span>Mostrar mi teléfono en el aviso para que me llamen</span></label></div>
    <?= usuario() ? '' : vista('_recordar', compact('v')) ?>
    <?= vista('_acepto', compact('v', 'errores')) ?>
  </section>
  <div class="enviar"><button class="boton grande"><?= $p ? 'Publicar la búsqueda' : 'Publicar el aviso' ?></button></div>
</form>
