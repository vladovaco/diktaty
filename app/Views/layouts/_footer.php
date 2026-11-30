<?php $c = config('company'); ?>
<footer class="sitefoot">
  <nav class="sitefoot-links" aria-label="Informácie">
    <a href="/cennik">Cenník</a>
    <a href="/obchodne-podmienky">Obchodné podmienky</a>
    <a href="/ochrana-osobnych-udajov">Ochrana osobných údajov</a>
    <a href="mailto:<?= e(config('app.support_email')) ?>">Kontakt</a>
  </nav>
  <p>Prevádzkuje <?= fill($c['name'], 'obchodné meno') ?>, <?= fill($c['address'], 'sídlo') ?>, IČO <?= fill($c['ico'], 'IČO') ?>.</p>
</footer>
