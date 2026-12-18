<?php $v = $v ?: datos_recordados('nombre') ?><form class="formulario" method="post" action="<?= url($accion) ?>" novalidate data-formulario>
  <?= vista('_errores', compact('errores')) ?><?= campos_ocultos() ?>
  <?php foreach ([['nombre', 'Tu nombre', 'text', 'maxlength="90" autocomplete="name"'], ['email', 'Tu correo', 'email', 'maxlength="160" autocomplete="email"'], ['tel', 'Tu teléfono', 'tel', 'maxlength="20" autocomplete="tel"']] as [$n, $r, $t, $at]) echo vista('_texto', ['pre' => 'm', 'n' => $n, 'rotulo' => $r, 'tipo' => $t, 'atrs' => $at, 'v' => $v, 'errores' => $errores]) ?>
  <?= vista('_texto', ['pre' => 'm', 'n' => 'texto', 'rotulo' => 'Mensaje', 'area' => 4, 'atrs' => 'maxlength="2000"', 'v' => $v, 'errores' => $errores]) ?>
  <?= vista('_recordar', compact('v')) ?>
  <p class="ayuda">Enviamos tu nombre, contacto y mensaje a quien publicó la ficha. <a href="<?= url('/privacidad') ?>">Privacidad</a></p>
  <div class="enviar"><button class="boton">Enviar mensaje</button></div>
</form>
