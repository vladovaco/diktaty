<?php
/** @var array $dictation @var array $voices @var int $preferredVoice @var array $children @var array $attempts @var bool $access @var array $state */
$isOwn = $dictation['source'] === 'user';
$needsUnlock = !$access && !$isOwn && $state['catalog_limit'] !== null;
$canUnlock = $needsUnlock && $state['catalog_used'] < $state['catalog_limit'];
$minutes = max(2, (int) round($dictation['words'] / 9));
?>
<section class="page">
  <p><a href="<?= $isOwn ? '/historia' : '/katalog' ?>">← <?= $isOwn ? 'História' : 'Katalóg' ?></a></p>
  <h1 class="title"><?= e($dictation['title']) ?></h1>

  <dl class="kv">
    <?php if (!$isOwn || $dictation['kind'] === 'ai'): ?><div><dt>Ročník</dt><dd><?= $dictation['grade'] ?>. ročník</dd></div><?php endif ?>
    <?php if ($dictation['focus_label']): ?><div><dt>Precvičuje</dt><dd><?= e($dictation['focus_label']) ?></dd></div><?php endif ?>
    <?php if ($dictation['topic']): ?><div><dt>Téma</dt><dd><?= e($dictation['topic']) ?></dd></div><?php endif ?>
    <div><dt>Rozsah</dt><dd><?= words_text($dictation['words']) ?>, <?= plural(count($dictation['sentences']), ['veta', 'vety', 'viet']) ?>, asi <?= $minutes ?> minút písania</dd></div>
  </dl>

  <?php if (!$voices): ?>
    <p class="error">Tento diktát ešte nemá nahraný hlas.</p>
  <?php elseif ($needsUnlock && !$canUnlock): ?>
    <p class="quota">Tento mesiac ste už využili všetky <?= (int) $state['catalog_limit'] ?> diktáty z katalógu, ktoré sú na skúšku.
      S predplatným je katalóg neobmedzený.</p>
    <a class="btn btn-primary btn-lg" href="/cennik">Pozrieť balíčky</a>
  <?php else: ?>
    <form class="stack" method="post" action="/diktat/<?= $dictation['id'] ?>/pisat">
      <?= csrf_field() ?>
      <?php if (count($children) > 1): ?>
        <fieldset class="field">
          <legend>Kto píše</legend>
          <div class="chips">
            <?php foreach ($children as $i => $child): ?>
              <?= chip('radio', 'dieta', (string) $child['id'], $child['name'], $i === 0) ?>
            <?php endforeach ?>
          </div>
        </fieldset>
      <?php elseif ($children): ?>
        <input type="hidden" name="dieta" value="<?= (int) $children[0]['id'] ?>">
      <?php endif ?>

      <?php if (count($voices) > 1): ?>
        <fieldset class="field">
          <legend>Hlas</legend>
          <div class="chips">
            <?php foreach ($voices as $i => $voice): ?>
              <?= chip('radio', 'hlas', (string) $voice['id'], $voice['name'], $preferredVoice ? (int) $voice['id'] === $preferredVoice : $i === 0) ?>
            <?php endforeach ?>
          </div>
        </fieldset>
      <?php endif ?>

      <?php if ($canUnlock): ?>
        <p class="quota">Otvorením sa započíta jeden z <?= (int) $state['catalog_limit'] ?> diktátov na skúšku na tento mesiac
          (zostáva <?= $state['catalog_limit'] - $state['catalog_used'] ?>). Potom ho môžete do konca mesiaca písať opakovane.</p>
      <?php endif ?>
      <button type="submit" class="btn btn-primary btn-xl"><span>Začať diktát</span><?= icon('next') ?></button>
    </form>
  <?php endif ?>

  <?php if ($attempts): ?>
    <section class="group" aria-labelledby="attempts-title">
      <h2 class="group-title" id="attempts-title">Už písané</h2>
      <ul class="rows">
        <?php foreach ($attempts as $attempt): ?>
          <li>
            <span><?= e(sk_date($attempt['started_at'])) ?><?= $attempt['child_name'] ? ' · ' . e($attempt['child_name']) : '' ?></span>
            <span><?= $attempt['errors'] === null ? '' : plural((int) $attempt['errors'], ['chyba', 'chyby', 'chýb']) ?></span>
          </li>
        <?php endforeach ?>
      </ul>
    </section>
  <?php endif ?>
</section>
