<?php /** @var array $voices @var array $account @var array $models @var string $defaultModel @var string $error */ ?>
<header class="admin-head">
  <h1 class="title">Hlasy</h1>
  <p class="lead">Hlasy z účtu ElevenLabs, ktorými sa diktáty nahrávajú. Predvolený hlas sa použije pri diktátoch na mieru
    a všade, kde si používateľ nevybral iný.</p>
</header>

<section class="card stack">
  <?php if (!$voices): ?>
    <p class="empty">Zatiaľ nie je pridaný žiadny hlas.</p>
  <?php else: ?>
    <table class="table">
      <thead><tr><th>Názov pre používateľov</th><th>Model</th><th>Diktátov</th><th>Stav</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($voices as $voice): ?>
          <tr>
            <td>
              <form class="row" method="post" action="/admin/hlasy/<?= (int) $voice['id'] ?>">
                <?= csrf_field() ?>
                <input class="input input-inline" type="text" name="name" value="<?= e($voice['name']) ?>" maxlength="60" aria-label="Názov hlasu">
                <button type="submit" name="action" value="rename" class="btn btn-quiet btn-small">Uložiť</button>
              </form>
              <span class="meta"><?= e($voice['eleven_voice_id']) ?></span>
            </td>
            <td class="meta"><?= e($voice['model']) ?></td>
            <td><?= (int) $voice['dictations'] ?></td>
            <td>
              <?php if ($voice['is_default']): ?><span class="tag tag-accent">predvolený</span><?php endif ?>
              <span class="tag<?= $voice['is_active'] ? ' tag-marker' : '' ?>"><?= $voice['is_active'] ? 'aktívny' : 'vypnutý' ?></span>
            </td>
            <td>
              <form class="row" method="post" action="/admin/hlasy/<?= (int) $voice['id'] ?>">
                <?= csrf_field() ?>
                <button type="button" class="btn btn-quiet btn-small" data-audio="/admin/hlasy/<?= (int) $voice['id'] ?>/ukazka"><?= icon('speaker') ?><span>Ukážka</span></button>
                <?php if (!$voice['is_default'] && $voice['is_active']): ?><button type="submit" name="action" value="default" class="btn btn-quiet btn-small">Nastaviť ako predvolený</button><?php endif ?>
                <button type="submit" name="action" value="toggle" class="btn btn-quiet btn-small"><?= $voice['is_active'] ? 'Vypnúť' : 'Zapnúť' ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
    <p class="error" id="audio-error" role="alert" hidden></p>
  <?php endif ?>
</section>

<form class="card stack" method="post" action="/admin/hlasy">
  <?= csrf_field() ?>
  <h2 class="group-title">Pridať hlas</h2>
  <?php if ($error): ?>
    <p class="error">Hlasy z účtu ElevenLabs sa nepodarilo načítať: <?= e($error) ?></p>
  <?php endif ?>
  <div class="form-row">
    <div class="field">
      <label class="legend" for="voice-eleven">Hlas v účte ElevenLabs</label>
      <?php if ($account): ?>
        <select class="input" id="voice-eleven" name="eleven_voice_id" data-fill-name="voice-name">
          <?php foreach ($account as $item): ?>
            <option value="<?= e($item['id']) ?>" data-name="<?= e($item['name']) ?>"><?= e($item['name']) ?><?= $item['slovak'] ? ' (slovenský)' : '' ?></option>
          <?php endforeach ?>
        </select>
      <?php else: ?>
        <input class="input" type="text" id="voice-eleven" name="eleven_voice_id" placeholder="ID hlasu z ElevenLabs" required>
      <?php endif ?>
    </div>
    <div class="field">
      <label class="legend" for="voice-name">Názov pre používateľov</label>
      <input class="input" type="text" id="voice-name" name="name" maxlength="60" value="<?= e($account[0]['name'] ?? '') ?>" required>
    </div>
    <div class="field">
      <label class="legend" for="voice-model">Model reči</label>
      <select class="input" id="voice-model" name="model">
        <?php foreach ($models as $model): ?>
          <option value="<?= e($model['id']) ?>"<?= $model['id'] === $defaultModel ? ' selected' : '' ?>><?= e($model['name']) ?></option>
        <?php endforeach ?>
      </select>
    </div>
  </div>
  <p class="hint">Slovenský hlas si najprv pridajte do účtu v knižnici hlasov ElevenLabs. Ten istý hlas s iným modelom sa pridáva ako ďalší hlas.</p>
  <div><button type="submit" class="btn btn-primary">Pridať hlas</button></div>
</form>
