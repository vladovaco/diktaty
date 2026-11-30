<?php
/** @var array $dictation @var array $focusIds @var array $voices @var array $audio @var array $clips @var array $reports @var ?string $owner */
$id = $dictation['id'];
$statusLabels = ['draft' => 'návrh na kontrolu', 'approved' => 'schválený, čaká na hlas alebo zverejnenie', 'published' => 'zverejnený', 'archived' => 'stiahnutý z katalógu',
    'private' => 'diktát na mieru používateľa', 'generating' => 'práve sa vymýšľa', 'failed' => 'nepodarilo sa vymyslieť'];
$isCatalog = $dictation['source'] === 'catalog';
$back = ['draft' => 'kontrola', 'approved' => 'hlas', 'published' => 'katalog', 'archived' => 'katalog'][$dictation['status']] ?? 'kontrola';
?>
<header class="admin-head">
  <p><a href="/admin/<?= $isCatalog ? $back : 'pouzivatelia' ?>">← Späť na zoznam</a></p>
  <h1 class="title"><?= e($dictation['title'] ?: 'Bez názvu') ?></h1>
  <p class="meta"><?= $dictation['grade'] ?>. ročník · <?= words_text($dictation['words']) ?> · <?= e($dictation['topic']) ?> · <?= e(mb_strtolower($dictation['focus_label'])) ?>
    · stav: <strong><?= e($statusLabels[$dictation['status']] ?? $dictation['status']) ?></strong><?= $owner ? ' · ' . e($owner) : '' ?></p>
</header>

<form class="card stack" method="post" action="/admin/hromadne">
  <?= csrf_field() ?>
  <input type="hidden" name="back" value="<?= $back ?>">
  <div class="row">
    <?php if ($dictation['status'] === 'draft'): ?>
      <button type="submit" name="single" value="approve:<?= $id ?>" class="btn btn-primary btn-small">Schváliť text</button>
      <button type="submit" name="single" value="delete:<?= $id ?>" class="btn btn-quiet btn-small" data-confirm="Zahodiť tento text?">Zahodiť</button>
    <?php elseif ($dictation['status'] === 'approved'): ?>
      <button type="submit" name="single" value="publish:<?= $id ?>" class="btn btn-primary btn-small">Zverejniť</button>
      <button type="submit" name="single" value="to_draft:<?= $id ?>" class="btn btn-quiet btn-small">Vrátiť na kontrolu</button>
    <?php elseif ($dictation['status'] === 'published'): ?>
      <button type="submit" name="single" value="archive:<?= $id ?>" class="btn btn-quiet btn-small">Stiahnuť z katalógu</button>
    <?php elseif ($dictation['status'] === 'archived'): ?>
      <button type="submit" name="single" value="publish:<?= $id ?>" class="btn btn-primary btn-small">Zverejniť znova</button>
      <button type="submit" name="single" value="delete:<?= $id ?>" class="btn btn-quiet btn-small" data-confirm="Natrvalo zmazať?">Zmazať</button>
    <?php elseif ($dictation['status'] === 'private'): ?>
      <button type="submit" name="single" value="promote:<?= $id ?>" class="btn btn-primary btn-small">Skopírovať do návrhov katalógu</button>
    <?php endif ?>
  </div>
</form>

<?php if ($isCatalog): ?>
<form class="card stack" method="post" action="/admin/diktat/<?= $id ?>">
  <?= csrf_field() ?>
  <h2 class="group-title">Text</h2>
  <div class="field">
    <label class="legend" for="edit-title">Názov</label>
    <input class="input" type="text" id="edit-title" name="title" value="<?= e($dictation['title']) ?>" maxlength="120" required>
  </div>
  <div class="field">
    <label class="legend" for="edit-text">Text (každá veta na samostatnom riadku)</label>
    <textarea class="input textarea" id="edit-text" name="text" rows="<?= max(6, count($dictation['sentences']) + 2) ?>" lang="sk" spellcheck="true" required><?= e(implode("\n", array_column($dictation['sentences'], 'text'))) ?></textarea>
    <p class="hint">Vety, ktoré zmeníte, sa rozdelia na časti nanovo a ich nahrávky treba dohrať.</p>
  </div>
  <div class="field">
    <label class="legend" for="edit-focus">Slová podčiarknuté pri kontrole (oddelené čiarkou)</label>
    <textarea class="input textarea textarea-small" id="edit-focus" name="focus_words" rows="2" lang="sk"><?= e(implode(', ', $dictation['focus_words'])) ?></textarea>
  </div>
  <label class="check"><input type="checkbox" name="is_free" value="1"<?= $dictation['is_free'] ? ' checked' : '' ?>><span>Ukážka zadarmo (nezapočítava sa do limitu bezplatného balíčka)</span></label>
  <div><button type="submit" class="btn btn-primary">Uložiť zmeny</button></div>
</form>
<?php endif ?>

<section class="card stack">
  <h2 class="group-title">Delenie na časti</h2>
  <ol class="chunklist" lang="sk">
    <?php foreach ($dictation['sentences'] as $sentence): ?>
      <li><?= implode('<span class="cut" aria-hidden="true"></span>', array_map('e', $sentence['chunks'])) ?></li>
    <?php endforeach ?>
  </ol>
</section>

<section class="card stack" id="hlas">
  <h2 class="group-title">Hlas</h2>
  <?php $any = false; ?>
  <?php foreach ($voices as $voice): ?>
    <?php $a = $audio[(int) $voice['id']] ?? null; if (!$a && $isCatalog) continue; $any = true; ?>
    <div class="voiceblock">
      <p><strong><?= e($voice['name']) ?></strong>
        <?php if ($a): ?><span class="meta">· <?= $a['status'] === 'ready' ? 'hotový' : ($a['status'] === 'error' ? 'chyba: ' . e($a['error']) : 'nahraných ' . (int) $a['clips_done'] . ' z ' . (int) $a['clips_total']) ?></span><?php endif ?></p>
      <?php if (!$isCatalog || ($a && (int) $a['clips_done'] > 0)): ?>
        <ul class="cliplist">
          <?php foreach ($clips as $key => $text): ?>
            <li class="<?= str_contains($key, 'c') ? 'is-chunk' : 'is-sentence' ?>">
              <button type="button" class="iconbtn iconbtn-small" data-audio="/audio/<?= $id ?>/<?= (int) $voice['id'] ?>/<?= e($key) ?>" aria-label="Prehrať"><?= icon('play') ?></button>
              <span lang="sk"><?= e($text) ?></span>
            </li>
          <?php endforeach ?>
        </ul>
      <?php endif ?>
    </div>
  <?php endforeach ?>
  <?php if (!$any): ?><p class="meta">Zatiaľ bez hlasu. Hlas sa vyrába v kroku 3 pre schválené texty.</p><?php endif ?>
  <p class="error" id="audio-error" role="alert" hidden></p>
</section>

<?php if ($reports): ?>
<section class="card stack">
  <h2 class="group-title">Hlásenia k tomuto diktátu</h2>
  <ul class="rows">
    <?php foreach ($reports as $report): ?>
      <li><span><?= e($report['message']) ?><span class="meta"><?= e(sk_date($report['created_at'], true)) ?> · <?= e(\App\Controllers\ReportController::categoryLabel($report['category'])) ?><?= $report['sentence_index'] !== null ? ' · veta ' . ((int) $report['sentence_index'] + 1) : '' ?></span></span>
        <span class="tag<?= $report['status'] === 'new' ? ' tag-red' : '' ?>"><?= $report['status'] === 'new' ? 'nové' : 'vybavené' ?></span></li>
    <?php endforeach ?>
  </ul>
</section>
<?php endif ?>
