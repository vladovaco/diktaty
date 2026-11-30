<?php
/** @var array $user @var array $state @var array $children @var array $devices @var array $voices @var array $limits */
use App\Domain\Taxonomy;

$subscription = $state['subscription'];
?>
<section class="page">
  <h1 class="title">Účet</h1>
  <p class="meta"><?= e($user['email']) ?></p>

  <section class="group" aria-labelledby="plan-title">
    <h2 class="group-title" id="plan-title">Balíček</h2>
    <p><strong><?= e($state['plan']['name']) ?></strong>
      <?php if ($subscription): ?>
        <span class="meta">· <?= $subscription['cancel_at_period_end'] ? 'končí' : 'obnoví sa' ?> <?= e(sk_date($subscription['current_period_end'])) ?></span>
        <?php if ($subscription['status'] === 'past_due'): ?><span class="tag tag-red">platba neprešla</span><?php endif ?>
      <?php endif ?>
    </p>
    <ul class="plan-list">
      <li><?= $state['catalog_limit'] === null ? 'Katalóg neobmedzene' : 'Katalóg: tento mesiac využité ' . $state['catalog_used'] . ' z ' . (int) $state['catalog_limit'] ?></li>
      <li>Diktáty na mieru: <?= $state['generated_limit'] > 0 ? 'tento mesiac zostáva ' . $state['generated_left'] . ' z ' . $state['generated_limit'] : 'nie sú v balíčku' ?><?= $state['credits'] > 0 ? ', kredity navyše: ' . $state['credits'] : '' ?></li>
    </ul>
    <div class="row">
      <?php if ($subscription): ?>
        <form method="post" action="/platba/portal"><?= csrf_field() ?><button type="submit" class="btn btn-quiet">Spravovať predplatné</button></form>
      <?php endif ?>
      <a class="btn btn-quiet" href="/cennik"><?= $subscription ? 'Cenník a kredity' : 'Vybrať balíček' ?></a>
    </div>
  </section>

  <section class="group" id="deti" aria-labelledby="children-title">
    <h2 class="group-title" id="children-title">Deti</h2>
    <p class="hint">Profil dieťaťa slúži na to, aby malo každé svoju históriu. Stačí krstné meno alebo prezývka.</p>
    <?php if ($children): ?>
      <ul class="rows">
        <?php foreach ($children as $child): ?>
          <li>
            <span><strong><?= e($child['name']) ?></strong><span class="meta"><?= (int) $child['grade'] ?>. ročník</span></span>
            <form method="post" action="/ucet/deti/<?= (int) $child['id'] ?>/zmazat" data-confirm="Zmazať profil <?= e($child['name']) ?>? História zostane, len bez mena.">
              <?= csrf_field() ?><button type="submit" class="btn btn-quiet btn-small">Zmazať</button>
            </form>
          </li>
        <?php endforeach ?>
      </ul>
    <?php endif ?>
    <?php if (count($children) < $limits['children']): ?>
      <form class="inline-form" method="post" action="/ucet/deti">
        <?= csrf_field() ?>
        <div class="field"><label class="legend" for="child-name">Meno</label><input class="input" type="text" id="child-name" name="name" maxlength="40" required autocomplete="off"></div>
        <div class="field"><label class="legend" for="child-grade">Ročník</label>
          <select class="input" id="child-grade" name="grade">
            <?php foreach (Taxonomy::GRADES as $grade): ?><option value="<?= $grade ?>"<?= $grade === 3 ? ' selected' : '' ?>><?= $grade ?>.</option><?php endforeach ?>
          </select>
        </div>
        <button type="submit" class="btn btn-quiet btn-small">Pridať</button>
      </form>
    <?php endif ?>
  </section>

  <?php if (count($voices) > 1): ?>
    <section class="group" id="hlas" aria-labelledby="voice-title">
      <h2 class="group-title" id="voice-title">Hlas, ktorý diktuje</h2>
      <form class="stack" method="post" action="/ucet/hlas">
        <?= csrf_field() ?>
        <div class="chips">
          <?php foreach ($voices as $i => $voice): ?>
            <?= chip('radio', 'voice', (string) $voice['id'], $voice['name'], $user['preferred_voice_id'] ? (int) $voice['id'] === (int) $user['preferred_voice_id'] : $i === 0) ?>
          <?php endforeach ?>
        </div>
        <p class="hint">Použije sa všade, kde je diktát týmto hlasom nahraný.</p>
        <div><button type="submit" class="btn btn-quiet">Uložiť hlas</button></div>
      </form>
    </section>
  <?php endif ?>

  <section class="group" id="zariadenia" aria-labelledby="devices-title">
    <h2 class="group-title" id="devices-title">Prihlásené zariadenia</h2>
    <p class="hint">Účet môže byť prihlásený najviac na <?= (int) $limits['devices'] ?> zariadeniach. Zariadenie nepoužívané <?= (int) $limits['device_idle_days'] ?> dní sa odhlási samo.</p>
    <ul class="rows">
      <?php foreach ($devices as $device): ?>
        <?php $current = (int) $device['id'] === (int) $user['device_id']; ?>
        <li>
          <span><strong><?= e($device['name']) ?></strong><?= $current ? ' <span class="tag tag-marker">toto zariadenie</span>' : '' ?>
            <span class="meta">naposledy <?= e(sk_date($device['last_seen_at'], true)) ?></span></span>
          <form method="post" action="/ucet/zariadenia/<?= (int) $device['id'] ?>/odhlasit">
            <?= csrf_field() ?><button type="submit" class="btn btn-quiet btn-small">Odhlásiť</button>
          </form>
        </li>
      <?php endforeach ?>
    </ul>
  </section>

  <section class="group" aria-labelledby="help-title">
    <h2 class="group-title" id="help-title">Pomoc a údaje</h2>
    <div class="row">
      <button type="button" class="btn btn-quiet" data-report>Našiel som chybu</button>
      <a class="btn btn-quiet" href="/ucet/export">Stiahnuť moje údaje</a>
    </div>
    <p class="hint"><a href="/obchodne-podmienky">Obchodné podmienky</a> · <a href="/ochrana-osobnych-udajov">Ochrana osobných údajov</a> · <a href="mailto:<?= e(config('app.support_email')) ?>"><?= e(config('app.support_email')) ?></a></p>
  </section>

  <section class="group" id="zmazat" aria-labelledby="delete-title">
    <h2 class="group-title" id="delete-title">Vymazať účet</h2>
    <p class="hint">Vymaže sa účet, deti, história aj diktáty na mieru a zruší sa predplatné. Nedá sa to vrátiť.</p>
    <details class="details">
      <summary>Chcem účet vymazať</summary>
      <form class="stack" method="post" action="/ucet/zmazat" data-confirm="Naozaj natrvalo vymazať účet a všetky údaje?">
        <?= csrf_field() ?>
        <div class="field">
          <label class="legend" for="delete-email">Na potvrdenie napíšte e-mail účtu</label>
          <input class="input" type="email" id="delete-email" name="email" autocomplete="off" required>
        </div>
        <div><button type="submit" class="btn btn-danger">Vymazať účet natrvalo</button></div>
      </form>
    </details>
  </section>

  <form method="post" action="/odhlasenie">
    <?= csrf_field() ?>
    <button type="submit" class="btn btn-quiet">Odhlásiť sa na tomto zariadení</button>
  </form>
</section>

<?= \App\Core\View::render('player/_report') ?>
