<?php /** @var array $counts @var int $users @var int $newUsers @var array $subscribers @var int $attempts @var int $generated @var float $costMonth @var int $voices @var array $configured */ ?>
<header class="admin-head">
  <h1 class="title">Prehľad</h1>
</header>

<section class="card stack">
  <h2 class="group-title">Výroba katalógu</h2>
  <ol class="pipeline">
    <li><a href="/admin/texty"><span class="pipeline-step">1</span><strong>Nové texty</strong><span class="meta">zadanie dávky</span></a></li>
    <li><a href="/admin/kontrola"><span class="pipeline-step">2</span><strong><?= $counts['draft'] ?></strong><span class="meta">čaká na kontrolu</span></a></li>
    <li><a href="/admin/hlas"><span class="pipeline-step">3</span><strong><?= $counts['approved'] ?></strong><span class="meta">čaká na hlas alebo zverejnenie</span></a></li>
    <li><a href="/admin/katalog"><span class="pipeline-step"><?= icon('check') ?></span><strong><?= $counts['published'] ?></strong><span class="meta">zverejnených</span></a></li>
  </ol>
  <?php if ($voices === 0): ?>
    <p class="flash">Začnite pridaním hlasu – bez neho sa diktáty nedajú ozvučiť. <a href="/admin/hlasy">Pridať hlas</a></p>
  <?php endif ?>
</section>

<section class="card stack">
  <h2 class="group-title">Tento mesiac</h2>
  <dl class="kv">
    <div><dt>Používatelia</dt><dd><?= $users ?> spolu, <?= $newUsers ?> nových</dd></div>
    <div><dt>Predplatné</dt><dd><?= $subscribers ? e(implode(', ', array_map(fn ($row) => (config('plans.' . $row['plan'] . '.name') ?? $row['plan']) . ': ' . $row['n'], $subscribers))) : 'zatiaľ žiadne' ?></dd></div>
    <div><dt>Písané diktáty</dt><dd><?= $attempts ?></dd></div>
    <div><dt>Diktáty na mieru</dt><dd><?= $generated ?></dd></div>
    <div><dt>Náklady na služby</dt><dd><?= usd($costMonth) ?> <a href="/admin/naklady">podrobnosti</a></dd></div>
    <div><dt>Nové hlásenia</dt><dd><?= $counts['reports'] ?> <?php if ($counts['reports']): ?><a href="/admin/hlasenia">otvoriť</a><?php endif ?></dd></div>
  </dl>
</section>

<section class="card stack">
  <h2 class="group-title">Nastavenie</h2>
  <dl class="kv">
    <?php foreach ($configured as $label => $state): ?>
      <div><dt><?= e($label) ?></dt><dd><span class="tag<?= $state === 'ok' ? ' tag-marker' : ' tag-red' ?>"><?= e($state) ?></span></dd></div>
    <?php endforeach ?>
  </dl>
  <p class="hint">Kľúče a heslá sa nastavujú v súbore <code>config/config.local.php</code> na serveri.</p>
</section>
