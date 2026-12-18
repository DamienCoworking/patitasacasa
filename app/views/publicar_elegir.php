<div class="ancho estrecho bloque">
  <h1>¿Qué ha pasado?</h1>
  <div class="elegir">
    <a class="t-perdido" href="<?= url('/publicar/perdido') ?>"><strong>Busco a mi mascota</strong><span>Se ha perdido y quiero que todos la busquen.</span></a>
    <a class="t-visto" href="<?= url('/publicar/visto') ?>"><strong>He visto un animal suelto</strong><span>Está o estaba en la calle. No lo tengo yo.</span></a>
    <a class="t-encontrado" href="<?= url('/publicar/encontrado') ?>"><strong>Tengo un animal conmigo</strong><span>Lo he recogido y busco a su familia.</span></a>
  </div>
  <p class="urgencia"><?= icono('alerta') ?><span>Si está herido o hay peligro en la carretera, llama primero al <a href="tel:112">112</a>.</span></p>
</div>
