<?php /** @var array $devices @var int $limit */ ?>
<section class="page page-narrow">
  <h1 class="title">Účet je už prihlásený na <?= $limit ?> zariadeniach</h1>
  <p class="lead">Viac ich naraz byť nemôže. Vyberte zariadenie, ktoré sa má odhlásiť, a toto sa prihlási namiesto neho.</p>

  <form class="stack" method="post" action="/prihlasenie/zariadenia">
    <?= csrf_field() ?>
    <fieldset class="field">
      <legend>Ktoré zariadenie odhlásiť?</legend>
      <div class="choices">
        <?php foreach ($devices as $i => $device): ?>
          <label class="choice">
            <input type="radio" name="device" value="<?= (int) $device['id'] ?>" <?= $i === count($devices) - 1 ? 'checked' : '' ?>>
            <span class="choice-body">
              <strong><?= e($device['name']) ?></strong>
              <span class="meta">naposledy použité <?= e(sk_date($device['last_seen_at'], true)) ?></span>
            </span>
          </label>
        <?php endforeach ?>
      </div>
    </fieldset>
    <button type="submit" class="btn btn-primary btn-lg">Odhlásiť vybrané a pokračovať</button>
  </form>
</section>
