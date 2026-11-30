<?php
/** @var array $drafts @var int $total */
use App\Domain\TextTools;
?>
<header class="admin-head">
  <h1 class="title">Kontrola textov</h1>
  <p class="lead">Krok 2 z 3. Prečítajte každý text: pravopis, čiarky, vhodnosť pre ročník. Červenou sú slová s precvičovaným javom,
    zvislá čiarka ukazuje, kde sa veta pri diktovaní rozdelí. Schválené texty pôjdu na hlas.</p>
</header>

<?php if (!$drafts): ?>
  <div class="card">
    <p class="empty">Na kontrolu nič nečaká.</p>
    <p class="row"><a class="btn btn-primary" href="/admin/texty">Vymyslieť nové texty</a><a class="btn btn-quiet" href="/admin/hlas">Pokračovať na hlas</a></p>
  </div>
<?php else: ?>
  <form method="post" action="/admin/hromadne" data-bulk>
    <?= csrf_field() ?>
    <input type="hidden" name="back" value="kontrola">
    <div class="toolbar">
      <label class="check check-inline"><input type="checkbox" data-select-all><span>Vybrať všetky</span></label>
      <span class="toolbar-count" data-selected-count>Vybraté: 0</span>
      <button type="submit" name="action" value="approve" class="btn btn-primary btn-small" data-needs-selection>Schváliť vybrané</button>
      <button type="submit" name="action" value="delete" class="btn btn-quiet btn-small" data-needs-selection data-confirm="Zahodiť vybrané texty?">Zahodiť vybrané</button>
      <span class="meta">Zobrazených <?= count($drafts) ?> z <?= $total ?></span>
    </div>

    <?php foreach ($drafts as $draft): ?>
      <?php $focus = array_map([TextTools::class, 'bare'], $draft['focus_words']); ?>
      <article class="draft">
        <header class="draft-head">
          <label class="check check-inline">
            <input type="checkbox" name="ids[]" value="<?= $draft['id'] ?>" aria-label="Vybrať <?= e($draft['title']) ?>">
            <span class="draft-title"><?= e($draft['title']) ?></span>
          </label>
          <span class="meta"><?= $draft['grade'] ?>. ročník · <?= words_text($draft['words']) ?> · <?= e($draft['topic']) ?> · <?= e(mb_strtolower($draft['focus_label'])) ?></span>
        </header>
        <p class="draft-text" lang="sk">
          <?php foreach ($draft['sentences'] as $sentence): ?>
            <?php foreach ($sentence['chunks'] as $ci => $chunk): ?><?php
              if ($ci > 0) echo '<span class="cut" aria-hidden="true"></span>';
              foreach (preg_split('/(\s+)/u', $chunk, -1, PREG_SPLIT_DELIM_CAPTURE) as $token) {
                  echo in_array(TextTools::bare($token), $focus, true) && TextTools::bare($token) !== '' ? '<span class="fw">' . e($token) . '</span>' : e($token);
              }
            ?><?php endforeach ?>
          <?php endforeach ?>
        </p>
        <footer class="draft-actions">
          <button type="submit" name="single" value="approve:<?= $draft['id'] ?>" class="btn btn-primary btn-small">Schváliť</button>
          <a class="btn btn-quiet btn-small" href="/admin/diktat/<?= $draft['id'] ?>">Upraviť</a>
          <button type="submit" name="single" value="delete:<?= $draft['id'] ?>" class="btn btn-quiet btn-small" data-confirm="Zahodiť tento text?">Zahodiť</button>
        </footer>
      </article>
    <?php endforeach ?>
  </form>
<?php endif ?>
