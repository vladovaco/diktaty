<?php /** @var string $status @var array $reports */ ?>
<header class="admin-head">
  <h1 class="title">Hlásenia chýb</h1>
  <p class="lead">Čo používatelia nahlásili cez „Našiel som chybu“. Pri hlásení k diktátu vidno aj vetu, pri ktorej dieťa práve bolo.</p>
</header>

<nav class="chips" aria-label="Stav hlásení">
  <?php foreach (['new' => 'Nové', 'resolved' => 'Vyriešené', 'rejected' => 'Zamietnuté'] as $key => $label): ?>
    <a class="chip" href="/admin/hlasenia<?= $key === 'new' ? '' : '?stav=' . $key ?>"><span class="chip-face<?= $status === $key ? ' is-on' : '' ?>"><?= $label ?></span></a>
  <?php endforeach ?>
</nav>

<?php if (!$reports): ?>
  <div class="card"><p class="empty"><?= $status === 'new' ? 'Žiadne nové hlásenia.' : 'Nič tu nie je.' ?></p></div>
<?php endif ?>

<?php foreach ($reports as $report): ?>
  <?php
  $sentences = json_decode((string) $report['sentences'], true) ?: [];
  $sentence = $report['sentence_index'] !== null ? ($sentences[(int) $report['sentence_index']]['text'] ?? null) : null;
  $context = json_decode((string) $report['context'], true) ?: [];
  ?>
  <article class="card stack">
    <header class="row row-between">
      <span class="row"><span class="tag tag-accent"><?= e(\App\Controllers\ReportController::categoryLabel($report['category'])) ?></span>
        <span class="meta"><?= e(sk_date($report['created_at'], true)) ?> · <?= e($report['email'] ?? 'vymazaný účet') ?></span></span>
      <?php if ($report['dictation_id']): ?><a class="btn btn-quiet btn-small" href="/admin/diktat/<?= (int) $report['dictation_id'] ?>">Otvoriť diktát</a><?php endif ?>
    </header>
    <p class="report-message"><?= nl2br(e($report['message'])) ?></p>
    <?php if ($report['dictation_title']): ?>
      <p class="meta">Diktát: <?= e($report['dictation_title']) ?><?= $report['voice_name'] ? ' · hlas ' . e($report['voice_name']) : '' ?></p>
    <?php endif ?>
    <?php if ($sentence): ?><p class="quote" lang="sk">Veta <?= (int) $report['sentence_index'] + 1 ?>: <?= e($sentence) ?></p><?php endif ?>
    <p class="meta"><?= e(implode(' · ', array_filter([$context['page'] ?? '', $context['step'] ?? '', $context['screen'] ?? '']))) ?></p>
    <form class="stack" method="post" action="/admin/hlasenia/<?= (int) $report['id'] ?>">
      <?= csrf_field() ?>
      <div class="field">
        <label class="legend legend-small" for="note-<?= (int) $report['id'] ?>">Poznámka</label>
        <input class="input" type="text" id="note-<?= (int) $report['id'] ?>" name="admin_note" value="<?= e((string) $report['admin_note']) ?>" maxlength="2000">
      </div>
      <div class="row">
        <?php if ($status === 'new'): ?>
          <button type="submit" name="status" value="resolved" class="btn btn-primary btn-small">Vyriešené</button>
          <button type="submit" name="status" value="rejected" class="btn btn-quiet btn-small">Nie je to chyba</button>
        <?php else: ?>
          <button type="submit" name="status" value="new" class="btn btn-quiet btn-small">Vrátiť medzi nové</button>
        <?php endif ?>
      </div>
    </form>
  </article>
<?php endforeach ?>
