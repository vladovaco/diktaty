<?php /** @var array $data */ ?>
<script type="application/json" id="dictation-data"><?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

<!-- Diktovanie -->
<section class="screen screen-player" id="screen-player">
  <header class="playerbar">
    <a class="iconbtn" href="<?= e($data['backUrl']) ?>" id="player-close" aria-label="Ukončiť diktát"><?= icon('close') ?></a>
    <h1 class="playerbar-title" id="player-position" tabindex="-1"></h1>
    <button type="button" class="iconbtn" data-report aria-label="Našiel som chybu"><?= icon('flag') ?></button>
  </header>

  <div class="notebook" id="notebook" aria-hidden="true">
    <ol class="notebook-lines" id="notebook-lines"></ol>
  </div>

  <div class="status" id="player-status" data-state="intro" role="status" aria-live="polite">
    <span class="status-mark" aria-hidden="true">
      <span class="eq"><i></i><i></i><i></i><i></i></span>
      <span class="spinner"></span>
      <?= icon('pencil', 'icon-pencil') ?>
    </span>
    <p class="status-title" id="status-title"></p>
    <p class="status-sub" id="status-sub"></p>
  </div>

  <footer class="controls" id="controls-intro">
    <div class="controls-options">
      <fieldset class="field">
        <legend class="visually-hidden">Ako diktovať</legend>
        <div class="chips">
          <?= chip('radio', 'mode', 'chunks', 'Po častiach viet', true) ?>
          <?= chip('radio', 'mode', 'sentences', 'Po celých vetách') ?>
        </div>
      </fieldset>
    </div>
    <button type="button" class="btn btn-quiet" id="intro-listen">
      <?= icon('speaker') ?>
      <span id="intro-listen-label">Najprv si vypočuť celý diktát</span>
    </button>
    <button type="button" class="btn btn-primary btn-xl" id="intro-start">
      <span>Začať písať</span>
      <?= icon('next') ?>
    </button>
  </footer>

  <footer class="controls" id="controls-run" hidden>
    <div class="controls-row controls-row-3">
      <button type="button" class="btn btn-tool" id="ctl-repeat"><?= icon('repeat') ?><span>Ešte raz</span></button>
      <button type="button" class="btn btn-tool" id="ctl-sentence"><?= icon('sentence') ?><span>Celá veta</span></button>
      <label class="btn btn-tool btn-toggle">
        <input type="checkbox" id="player-slow">
        <span>Pomalšie</span>
      </label>
    </div>
    <div class="controls-row">
      <button type="button" class="btn btn-tool btn-back" id="ctl-back" aria-label="Späť o jednu časť"><?= icon('back') ?></button>
      <button type="button" class="btn btn-primary btn-xl" id="ctl-next">
        <span id="ctl-next-label">Ďalej</span>
        <svg class="icon" aria-hidden="true"><use id="ctl-next-icon" href="#i-next"/></svg>
      </button>
    </div>
  </footer>
</section>

<!-- Kontrola -->
<section class="screen" id="screen-check" hidden>
  <header class="appbar appbar-plain">
    <a class="iconbtn" href="<?= e($data['homeUrl']) ?>" aria-label="Späť"><?= icon('back') ?></a>
    <p class="appbar-title">Kontrola</p>
  </header>

  <div class="panel">
    <h1 class="title" id="check-title" tabindex="-1"></h1>
    <p class="meta" id="check-meta"></p>

    <div class="sheet" id="check-text" lang="sk"></div>
    <p class="hint" id="check-hint"></p>

    <button type="button" class="btn btn-quiet" id="check-listen">
      <svg class="icon" aria-hidden="true"><use id="check-listen-icon" href="#i-speaker"/></svg>
      <span id="check-listen-label">Prečítať celý diktát</span>
    </button>
    <p class="error" id="check-error" role="alert" hidden></p>

    <div class="field field-row" role="group" aria-labelledby="errors-legend">
      <p class="legend" id="errors-legend">Počet chýb</p>
      <div class="stepper stepper-small">
        <button type="button" class="stepbtn" id="errors-less" aria-label="Menej chýb"><?= icon('minus') ?></button>
        <output class="stepvalue" id="errors-value" aria-live="polite">–</output>
        <button type="button" class="stepbtn" id="errors-more" aria-label="Viac chýb"><?= icon('plus') ?></button>
      </div>
    </div>

    <p><button type="button" class="linkbtn" data-report>Našiel som chybu v diktáte</button></p>

    <div class="actionbar actionbar-split">
      <button type="button" class="btn btn-quiet btn-lg" id="check-again">Písať znova</button>
      <a class="btn btn-primary btn-lg" href="<?= e($data['homeUrl']) ?>">Ďalší diktát</a>
    </div>
  </div>
</section>

<?= \App\Core\View::render('player/_report') ?>
