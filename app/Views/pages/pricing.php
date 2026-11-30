<?php
/** @var array $plans @var array $packs @var ?array $state */
$loggedIn = $state !== null;
$currentKey = $state['plan_key'] ?? null;
$hasSubscription = $loggedIn && $state['subscription'] !== null;
?>
<section class="page">
  <h1 class="title">Cenník</h1>
  <p class="lead">Ceny sú konečné, vrátane DPH. Predplatné sa obnovuje automaticky a zrušiť ho môžete kedykoľvek v účte.</p>

  <form class="stack" method="post" action="/platba/predplatne">
    <?= csrf_field() ?>
    <?php if ($loggedIn && !$hasSubscription): ?>
      <fieldset class="field">
        <legend>Ako chcete platiť</legend>
        <div class="chips">
          <?= chip('radio', 'interval', 'month', 'Mesačne', true) ?>
          <?= chip('radio', 'interval', 'year', 'Ročne (2 mesiace zadarmo)') ?>
        </div>
      </fieldset>
    <?php endif ?>

    <ul class="plans">
      <?php foreach ($plans as $key => $plan): ?>
        <?php $paid = $plan['price_month'] > 0; ?>
        <li class="plan<?= !empty($plan['featured']) ? ' is-featured' : '' ?><?= $key === $currentKey ? ' is-current' : '' ?>">
          <div class="plan-head">
            <h2 class="plan-name"><?= e($plan['name']) ?></h2>
            <?php if ($key === $currentKey): ?><span class="tag">Váš balíček</span>
            <?php elseif (!empty($plan['featured'])): ?><span class="tag tag-accent">Najčastejšia voľba</span><?php endif ?>
          </div>
          <p class="plan-price">
            <?php if ($paid): ?>
              <strong><?= money($plan['price_month']) ?></strong> mesačne
              <span class="meta">alebo <?= money($plan['price_year']) ?> ročne</span>
            <?php else: ?>
              <strong>Zadarmo</strong>
            <?php endif ?>
          </p>
          <ul class="plan-list">
            <li><?= $plan['catalog_per_month'] === null ? 'Neobmedzene diktátov z katalógu' : plural((int) $plan['catalog_per_month'], ['diktát', 'diktáty', 'diktátov']) . ' z katalógu mesačne' ?></li>
            <li><?= $plan['generated_per_month'] > 0 ? plural((int) $plan['generated_per_month'], ['diktát', 'diktáty', 'diktátov']) . ' na mieru mesačne' : ($paid ? 'Diktáty na mieru dokúpením' : '1 diktát na mieru na vyskúšanie') ?></li>
            <li>Až <?= (int) config('limits.devices') ?> zariadenia, história pre každé dieťa</li>
          </ul>
          <?php if (!$loggedIn): ?>
            <a class="btn <?= !empty($plan['featured']) ? 'btn-primary' : 'btn-quiet' ?>" href="/prihlasenie"><?= $paid ? 'Začať' : 'Vyskúšať zadarmo' ?></a>
          <?php elseif ($paid && !$hasSubscription): ?>
            <button type="submit" name="plan" value="<?= e($key) ?>" class="btn <?= !empty($plan['featured']) ? 'btn-primary' : 'btn-quiet' ?>">Vybrať <?= e($plan['name']) ?></button>
          <?php endif ?>
        </li>
      <?php endforeach ?>
    </ul>

    <?php if ($loggedIn && !$hasSubscription): ?>
      <label class="check">
        <input type="checkbox" name="consent" value="1" required>
        <span>Súhlasím s <a href="/obchodne-podmienky" target="_blank" rel="noopener">obchodnými podmienkami</a> a žiadam,
          aby sa služba začala poskytovať hneď po zaplatení, teda pred uplynutím 14-dňovej lehoty na odstúpenie od zmluvy.</span>
      </label>
    <?php endif ?>
  </form>

  <?php if ($hasSubscription): ?>
    <form method="post" action="/platba/portal">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-quiet">Zmeniť alebo zrušiť predplatné</button>
    </form>
  <?php endif ?>

  <?php foreach ($packs as $key => $pack): ?>
    <section class="group" aria-labelledby="pack-<?= e($key) ?>">
      <h2 class="group-title" id="pack-<?= e($key) ?>">Dokúpenie: <?= e($pack['name']) ?></h2>
      <p class="hint">Jednorazovo <?= money($pack['price']) ?>. Hodí sa, keď mesačný počet diktátov na mieru nestačí. Kredity neprepadajú.</p>
      <?php if ($loggedIn): ?>
        <form class="stack" method="post" action="/platba/kredity">
          <?= csrf_field() ?>
          <input type="hidden" name="pack" value="<?= e($key) ?>">
          <label class="check">
            <input type="checkbox" name="consent" value="1" required>
            <span>Súhlasím s <a href="/obchodne-podmienky" target="_blank" rel="noopener">obchodnými podmienkami</a> a žiadam o okamžité sprístupnenie kreditov.</span>
          </label>
          <button type="submit" class="btn btn-quiet">Kúpiť za <?= money($pack['price']) ?></button>
        </form>
      <?php endif ?>
    </section>
  <?php endforeach ?>
</section>
