<p class="acciones">
  <?php if ($r['tel']): ?><a class="boton chico" href="tel:+<?= e(tel_internacional($r['tel'])) ?>"><?= icono('tel') ?><?= e(tel_bonito($r['tel'])) ?></a><?php endif ?>
  <?php if ($r['whatsapp']): ?><a class="boton chico claro" href="https://wa.me/<?= e(tel_internacional($r['whatsapp'])) ?>" rel="noopener"><?= icono('chat') ?>WhatsApp</a><?php endif ?>
  <?php if ($r['lat'] && $r['direccion']): ?><a class="boton chico claro" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= e($r['lat'] . ',' . $r['lng']) ?>" rel="noopener"><?= icono('ruta') ?>Cómo llegar</a><?php endif ?>
  <?php if (!$r['tel'] && !$r['whatsapp'] && $r['email']): ?><a class="boton chico" href="mailto:<?= e($r['email']) ?>"><?= icono('correo') ?>Escribir</a><?php endif ?>
</p>
