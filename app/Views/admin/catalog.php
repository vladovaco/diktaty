<?php
/** @var string $status @var string $q @var int $grade @var array $items @var array $voices @var array $byGrade */
use App\Domain\Taxonomy;
?>
<header class="admin-head">
  <h1 class="title">Zverejnený katalóg</h1>
  <p class="lead">Toto vidia používatelia. Diktát označený ako ukážka zadarmo sa nezapočítava do mesačného limitu bezplatného balíčka.</p>
  <?php if ($byGrade): ?>
    <p class="meta">Podľa ročníkov: <?= implode(' · ', array_map(fn ($row) => $row['grade'] . '. ročník – ' . $row['n'], $byGrade)) ?></p>
  <?php endif ?>
</header>

<form class="toolbar" method="get" action="/admin/katalog">
  <div class="chips">
    <a class="chip" href="/admin/katalog"><span class="chip-face<?= $status === 'published' ? ' is-on' : '' ?>">Zverejnené</span></a>
    <a class="chip" href="/admin/katalog?stav=archived"><span class="chip-face<?= $status === 'archived' ? ' is-on' : '' ?>">Stiahnuté</span></a>
  </div>
  <?php if ($status === 'archived'): ?><input type="hidden" name="stav" value="archived"><?php endif ?>
  <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Hľadať v názve a texte" aria-label="Hľadať">
  <select class="input" name="rocnik" aria-label="Ročník">
    <option value="">Všetky ročníky</option>
    <?php foreach (Taxonomy::GRADES as $g): ?><option value="<?= $g ?>"<?= $grade === $g ? ' selected' : '' ?>><?= $g ?>. ročník</option><?php endforeach ?>
  </select>
  <button type="submit" class="btn btn-quiet btn-small">Hľadať</button>
</form>

<?php if (!$items): ?>
  <div class="card">
    <p class="empty"><?= $status === 'published' ? 'V katalógu zatiaľ nič nie je. Diktát sa sem dostane po schválení textu, nahraní hlasu a zverejnení.' : 'Nič stiahnuté.' ?></p>
    <?php if ($status === 'published'): ?><p><a class="btn btn-primary" href="/admin/texty">Začať krokom 1 – nové texty</a></p><?php endif ?>
  </div>
<?php else: ?>
  <form method="post" action="/admin/hromadne" data-bulk>
    <?= csrf_field() ?>
    <input type="hidden" name="back" value="katalog">
    <div class="toolbar">
      <span class="toolbar-count" data-selected-count>Vybraté: 0</span>
      <?php if ($status === 'published'): ?>
        <button type="submit" name="action" value="archive" class="btn btn-quiet btn-small" data-needs-selection>Stiahnuť z katalógu</button>
        <button type="submit" name="action" value="free" class="btn btn-quiet btn-small" data-needs-selection>Ukážka zadarmo</button>
        <button type="submit" name="action" value="unfree" class="btn btn-quiet btn-small" data-needs-selection>Zrušiť ukážku</button>
        <?php if ($voices): ?>
          <label class="toolbar-field">
            <span class="legend legend-small">Ďalší hlas</span>
            <select class="input" name="voice_id">
              <?php foreach ($voices as $voice): ?><option value="<?= (int) $voice['id'] ?>"><?= e($voice['name']) ?></option><?php endforeach ?>
            </select>
          </label>
          <button type="submit" formaction="/admin/hlas" class="btn btn-quiet btn-small" data-needs-selection>Dohrať hlas</button>
        <?php endif ?>
      <?php else: ?>
        <button type="submit" name="action" value="publish" class="btn btn-primary btn-small" data-needs-selection>Zverejniť znova</button>
        <button type="submit" name="action" value="delete" class="btn btn-quiet btn-small" data-needs-selection data-confirm="Natrvalo zmazať vybrané diktáty?">Zmazať</button>
      <?php endif ?>
    </div>
    <table class="table">
      <thead>
        <tr>
          <th class="col-check"><input type="checkbox" data-select-all aria-label="Vybrať všetky"></th>
          <th>Názov</th><th>Ročník</th><th>Slov</th><th>Téma</th><th>Zameranie</th><th>Hlas</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <td class="col-check"><input type="checkbox" name="ids[]" value="<?= $item['id'] ?>" aria-label="Vybrať <?= e($item['title']) ?>"></td>
            <td><a href="/admin/diktat/<?= $item['id'] ?>"><?= e($item['title']) ?></a><?= $item['is_free'] ? ' <span class="tag tag-accent">zadarmo</span>' : '' ?></td>
            <td><?= $item['grade'] ?>.</td>
            <td><?= $item['words'] ?></td>
            <td class="meta"><?= e($item['topic']) ?></td>
            <td class="meta"><?= e($item['focus_label']) ?></td>
            <td><?= \App\Core\View::render('admin/_audio_tags', ['item' => $item, 'voices' => $voices]) ?></td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </form>
<?php endif ?>
