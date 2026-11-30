<?php /** @var array $voices @var array $items @var string $batch @var int $openJobs @var array $rates */ ?>
<header class="admin-head">
  <h1 class="title">Hlas a zverejnenie</h1>
  <p class="lead">Krok 3 z 3. Vyberte schválené texty a hlas. Každá veta sa nahrá celá aj po častiach.
    Hotové diktáty si vypočujte a zverejnite – až potom ich uvidia používatelia.</p>
</header>

<?php if ($batch !== '' || $openJobs > 0): ?>
  <section class="card" data-jobs data-batch="<?= e($batch) ?>" data-next="/admin/hlas" data-next-label="Obnoviť zoznam">
    <h2 class="group-title">Priebeh nahrávania</h2>
    <p class="hint">Nechajte túto stránku otvorenú, kým nahrávanie nedobehne.</p>
    <div class="progress" role="progressbar" aria-label="Priebeh nahrávania" aria-valuemin="0" aria-valuemax="100"><i></i></div>
    <p class="jobs-summary" role="status"></p>
    <ol class="jobs-list"></ol>
    <p class="jobs-done" hidden></p>
  </section>
<?php endif ?>

<?php if (!$voices): ?>
  <div class="card"><p class="empty">Najprv treba pridať aspoň jeden hlas.</p><p><a class="btn btn-primary" href="/admin/hlasy">Pridať hlas</a></p></div>
<?php elseif (!$items): ?>
  <div class="card">
    <p class="empty">Žiadne schválené texty nečakajú na hlas.</p>
    <p class="row"><a class="btn btn-primary" href="/admin/kontrola">Kontrola textov</a><a class="btn btn-quiet" href="/admin/katalog">Zverejnený katalóg</a></p>
  </div>
<?php else: ?>
  <form method="post" action="/admin/hlas" data-bulk id="audio-form">
    <?= csrf_field() ?>
    <input type="hidden" name="back" value="hlas">
    <div class="toolbar">
      <label class="toolbar-field">
        <span class="legend legend-small">Hlas</span>
        <select class="input" name="voice_id" id="audio-voice">
          <?php foreach ($voices as $voice): ?>
            <option value="<?= (int) $voice['id'] ?>" data-rate="<?= e((string) ($rates[$voice['model']] ?? $rates['default'])) ?>"><?= e($voice['name']) ?> (<?= e($voice['model']) ?>)</option>
          <?php endforeach ?>
        </select>
      </label>
      <button type="submit" class="btn btn-primary btn-small" data-needs-selection>Vygenerovať hlas pre vybrané</button>
      <button type="submit" formaction="/admin/hromadne" name="action" value="publish" class="btn btn-quiet btn-small" data-needs-selection>Zverejniť vybrané</button>
      <button type="submit" formaction="/admin/hromadne" name="action" value="to_draft" class="btn btn-quiet btn-small" data-needs-selection>Vrátiť na kontrolu</button>
    </div>
    <p class="estimate" id="audio-estimate" role="status" data-eur="<?= e((string) config('costs.usd_to_eur')) ?>"></p>

    <table class="table">
      <thead>
        <tr>
          <th class="col-check"><input type="checkbox" data-select-all aria-label="Vybrať všetky"></th>
          <th>Názov</th><th>Ročník</th><th>Slov</th><th>Zameranie</th><th>Hlas</th><th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <?php $ready = array_keys(array_filter($item['audio'], fn ($a) => $a['status'] === 'ready')); ?>
          <tr>
            <td class="col-check"><input type="checkbox" name="ids[]" value="<?= $item['id'] ?>" data-chars="<?= $item['clip_chars'] ?>" data-ready="<?= e(implode(',', $ready)) ?>" aria-label="Vybrať <?= e($item['title']) ?>"></td>
            <td><a href="/admin/diktat/<?= $item['id'] ?>"><?= e($item['title']) ?></a></td>
            <td><?= $item['grade'] ?>.</td>
            <td><?= $item['words'] ?></td>
            <td class="meta"><?= e($item['focus_label']) ?></td>
            <td><?= \App\Core\View::render('admin/_audio_tags', ['item' => $item, 'voices' => $voices]) ?: '<span class="meta">ešte bez hlasu</span>' ?></td>
            <td><?php if ($ready): ?><a class="btn btn-quiet btn-small" href="/admin/diktat/<?= $item['id'] ?>#hlas">Vypočuť</a><?php endif ?></td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </form>
<?php endif ?>
