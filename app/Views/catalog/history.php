<?php /** @var array $children @var int $childId @var array $attempts @var array $own */ ?>
<section class="page">
  <h1 class="title">História</h1>

  <?php if (count($children) > 1): ?>
    <nav class="chips" aria-label="Dieťa">
      <a class="chip" href="/historia"><span class="chip-face<?= $childId === 0 ? ' is-on' : '' ?>">Všetky deti</span></a>
      <?php foreach ($children as $child): ?>
        <a class="chip" href="/historia?dieta=<?= (int) $child['id'] ?>"><span class="chip-face<?= $childId === (int) $child['id'] ? ' is-on' : '' ?>"><?= e($child['name']) ?></span></a>
      <?php endforeach ?>
    </nav>
  <?php endif ?>

  <?php if (!$attempts): ?>
    <p class="empty">Zatiaľ tu nič nie je. Každý diktát, ktorý sa začne písať, sa sem zapíše aj s počtom chýb.</p>
    <p><a class="btn btn-primary" href="/katalog">Vybrať diktát z katalógu</a></p>
  <?php else: ?>
    <ul class="dlist">
      <?php foreach ($attempts as $attempt): ?>
        <li class="drow">
          <a href="/diktat/<?= (int) $attempt['dictation_id'] ?>">
            <span class="drow-title"><?= e($attempt['title']) ?></span>
            <span class="drow-meta"><?= e(sk_date($attempt['started_at'])) ?><?= $attempt['child_name'] ? ' · ' . e($attempt['child_name']) : '' ?> · <?= words_text((int) $attempt['words']) ?><?= $attempt['finished_at'] ? '' : ' · nedopísaný' ?></span>
            <span class="drow-side">
              <?php if ($attempt['errors'] !== null): ?><span class="tag<?= (int) $attempt['errors'] === 0 ? ' tag-marker' : '' ?>"><?= plural((int) $attempt['errors'], ['chyba', 'chyby', 'chýb']) ?></span><?php endif ?>
              <?= icon('next') ?>
            </span>
          </a>
        </li>
      <?php endforeach ?>
    </ul>
  <?php endif ?>

  <?php if ($own): ?>
    <section class="group" aria-labelledby="own-title">
      <h2 class="group-title" id="own-title">Vaše diktáty na mieru</h2>
      <ul class="dlist">
        <?php foreach ($own as $item): ?>
          <li class="drow">
            <a href="/diktat/<?= (int) $item['id'] ?>">
              <span class="drow-title"><?= e($item['title']) ?></span>
              <span class="drow-meta"><?= e(sk_date($item['created_at'])) ?> · <?= $item['kind'] === 'own' ? 'vlastný text' : (int) $item['grade'] . '. ročník' ?> · <?= words_text((int) $item['words']) ?></span>
              <span class="drow-side"><?= icon('next') ?></span>
            </a>
          </li>
        <?php endforeach ?>
      </ul>
    </section>
  <?php endif ?>
</section>
