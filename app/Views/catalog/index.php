<?php
/** @var array $filters @var array $result @var array $topics @var array $state */
use App\Domain\Taxonomy;

$query = fn (array $change) => '/katalog?' . http_build_query(array_filter([
    'q' => $filters['q'], 'rocnik' => $filters['grade'] ?: null, 'jav' => $filters['focus'],
    'tema' => $filters['topic'], 'dlzka' => $filters['length'],
] + $change));
$filtered = (bool) array_filter($filters);
?>
<section class="page">
  <h1 class="title">Katalóg diktátov</h1>

  <form class="stack" method="get" action="/katalog" role="search">
    <div class="searchbar">
      <input class="input" type="search" name="q" value="<?= e($filters['q']) ?>" aria-label="Hľadať v katalógu"
             placeholder="Hľadať: téma, názov, slovo…" autocomplete="off">
      <button type="submit" class="btn btn-primary" aria-label="Hľadať"><?= icon('search') ?></button>
    </div>
    <div class="filters">
      <select class="input" name="rocnik" aria-label="Ročník" data-autosubmit>
        <option value="">Všetky ročníky</option>
        <?php foreach (Taxonomy::GRADES as $grade): ?>
          <option value="<?= $grade ?>"<?= $filters['grade'] === $grade ? ' selected' : '' ?>><?= $grade ?>. ročník</option>
        <?php endforeach ?>
      </select>
      <select class="input" name="jav" aria-label="Čo precvičiť" data-autosubmit>
        <option value="">Všetky javy</option>
        <?php foreach (Taxonomy::FOCUS as $id => $focus): ?>
          <?php if ($filters['grade'] && !in_array($filters['grade'], $focus['grades'], true)) continue; ?>
          <option value="<?= e($id) ?>"<?= $filters['focus'] === $id ? ' selected' : '' ?>><?= e($focus['label']) ?></option>
        <?php endforeach ?>
      </select>
      <select class="input" name="tema" aria-label="Téma" data-autosubmit>
        <option value="">Všetky témy</option>
        <?php foreach ($topics as $topic): ?>
          <option value="<?= e($topic) ?>"<?= $filters['topic'] === $topic ? ' selected' : '' ?>><?= e($topic) ?></option>
        <?php endforeach ?>
      </select>
      <select class="input" name="dlzka" aria-label="Dĺžka" data-autosubmit>
        <option value="">Ľubovoľná dĺžka</option>
        <option value="short"<?= $filters['length'] === 'short' ? ' selected' : '' ?>>Krátke (do 30 slov)</option>
        <option value="medium"<?= $filters['length'] === 'medium' ? ' selected' : '' ?>>Stredné (31 – 60 slov)</option>
        <option value="long"<?= $filters['length'] === 'long' ? ' selected' : '' ?>>Dlhé (nad 60 slov)</option>
      </select>
    </div>
  </form>

  <?php if ($state['catalog_limit'] !== null): ?>
    <p class="quota">Na skúšku máte tento mesiac <strong><?= max(0, $state['catalog_limit'] - $state['catalog_used']) ?> z <?= (int) $state['catalog_limit'] ?></strong>
      diktátov z katalógu. <a href="/cennik">Odomknúť celý katalóg</a></p>
  <?php endif ?>

  <?php if (!$result['items']): ?>
    <p class="empty">
      <?= $filtered ? 'Týmto podmienkam nič nezodpovedá. Skúste ubrať niektorý filter, alebo si dajte diktát vymyslieť na mieru.' : 'Katalóg sa práve pripravuje. Zatiaľ si môžete dať vymyslieť diktát na mieru.' ?>
    </p>
    <p class="row">
      <?php if ($filtered): ?><a class="btn btn-quiet" href="/katalog">Zrušiť filtre</a><?php endif ?>
      <a class="btn btn-quiet" href="/na-mieru">Diktát na mieru</a>
    </p>
  <?php else: ?>
    <p class="meta"><?= plural($result['total'], ['diktát', 'diktáty', 'diktátov']) ?></p>
    <ul class="dlist">
      <?php foreach ($result['items'] as $item): ?>
        <li class="drow">
          <a href="/diktat/<?= (int) $item['id'] ?>">
            <span class="drow-title"><?= e($item['title']) ?></span>
            <span class="drow-meta"><?= (int) $item['grade'] ?>. ročník · <?= words_text((int) $item['words']) ?><?= $item['focus_label'] ? ' · ' . e(mb_strtolower($item['focus_label'])) : '' ?></span>
            <span class="drow-side">
              <?php if ($item['times_written'] > 0): ?><span class="tag">písané <?= (int) $item['times_written'] ?>×</span><?php endif ?>
              <?php if ($item['is_free']): ?><span class="tag tag-marker">zadarmo</span><?php endif ?>
              <?= icon('next') ?>
            </span>
          </a>
        </li>
      <?php endforeach ?>
    </ul>
    <?php if ($result['pages'] > 1): ?>
      <nav class="pager" aria-label="Stránkovanie">
        <?php if ($result['page'] > 1): ?><a class="btn btn-quiet btn-small" href="<?= e($query(['strana' => $result['page'] - 1])) ?>">Predošlé</a><?php else: ?><span></span><?php endif ?>
        <span class="meta">Strana <?= $result['page'] ?> z <?= $result['pages'] ?></span>
        <?php if ($result['page'] < $result['pages']): ?><a class="btn btn-quiet btn-small" href="<?= e($query(['strana' => $result['page'] + 1])) ?>">Ďalšie</a><?php else: ?><span></span><?php endif ?>
      </nav>
    <?php endif ?>
  <?php endif ?>
</section>
