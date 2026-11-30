<?php /** @var array $state */ ?>
<section class="page page-narrow">
  <h1 class="title">Ďakujeme za platbu</h1>
  <p class="lead">Váš balíček: <strong><?= e($state['plan']['name']) ?></strong>.
    <?php if ($state['credits'] > 0): ?>Kredity na diktáty na mieru: <strong><?= (int) $state['credits'] ?></strong>.<?php endif ?></p>
  <p class="hint">Ak sa zmena ešte neprejavila, obnovte stránku o chvíľu – potvrdenie platby môže trvať pár sekúnd. Potvrdenie objednávky príde aj e-mailom.</p>
  <p class="row"><a class="btn btn-primary btn-lg" href="/katalog">Otvoriť katalóg</a><a class="btn btn-quiet btn-lg" href="/ucet">Účet</a></p>
</section>
