<?php
/** @var array $state @var int $grade @var array $children @var array $limits */
use App\Domain\Taxonomy;

$left = $state['generated_left'];
?>
<section class="page" id="generate-page">
  <h1 class="title">Diktát na mieru</h1>

  <p class="quota">
    <?php if ($state['generated_limit'] > 0): ?>
      Tento mesiac zostáva <strong><?= $left ?> z <?= $state['generated_limit'] ?></strong> diktátov na mieru<?= $state['credits'] > 0 ? ' a <strong>' . plural($state['credits'], ['kredit', 'kredity', 'kreditov']) . '</strong> navyše' : '' ?>.
    <?php elseif ($state['credits'] > 0): ?>
      Máte <strong><?= plural($state['credits'], ['kredit', 'kredity', 'kreditov']) ?></strong> na diktáty na mieru.
    <?php else: ?>
      Diktáty na mieru nie sú vo vašom balíčku.
    <?php endif ?>
    <?php if (!$state['can_generate'] || $state['generated_limit'] === 0): ?><a href="/cennik">Pozrieť balíčky</a><?php endif ?>
  </p>

  <div class="tabs tabs-inline" role="tablist" aria-label="Spôsob">
    <button type="button" role="tab" id="tab-ai" aria-controls="panel-ai" aria-selected="true">Vymyslieť</button>
    <button type="button" role="tab" id="tab-own" aria-controls="panel-own" aria-selected="false" tabindex="-1">Vlastný text</button>
  </div>

  <form class="stack" id="panel-ai" role="tabpanel" aria-labelledby="tab-ai" novalidate>
    <fieldset class="field">
      <legend>Ročník</legend>
      <div class="grades">
        <?php foreach (Taxonomy::GRADES as $g): ?>
          <?= chip('radio', 'grade', (string) $g, $g . '.', $g === $grade, ['aria-label' => $g . '. ročník']) ?>
        <?php endforeach ?>
      </div>
    </fieldset>

    <fieldset class="field">
      <legend>Téma</legend>
      <div class="chips">
        <?= chip('radio', 'topic', '?', 'Prekvap ma') ?>
        <?php foreach (Taxonomy::TOPICS as $i => $topic): ?>
          <?= chip('radio', 'topic', $topic, $topic, $i === 0) ?>
        <?php endforeach ?>
        <?= chip('radio', 'topic', '', 'Vlastná téma') ?>
      </div>
      <input class="input" type="text" id="custom-topic" maxlength="80" autocomplete="off"
             aria-label="Vlastná téma" placeholder="Napríklad: výlet na hrad" hidden>
    </fieldset>

    <fieldset class="field">
      <legend>Čo precvičiť</legend>
      <div class="chips" id="focus">
        <?php foreach (Taxonomy::mainFocus() as $id => $focus): ?>
          <?= chip('checkbox', 'focus', $id, $focus['label'], $id === 'mix', ['data-grades' => implode(',', $focus['grades'])]) ?>
        <?php endforeach ?>
      </div>
      <div class="subfield" id="letters-field" hidden>
        <p class="sublegend" id="letters-legend">Vybrané slová po</p>
        <div class="chips chips-tight" id="letters" role="group" aria-labelledby="letters-legend">
          <?php foreach (Taxonomy::LETTERS as $letter): ?>
            <?= chip('checkbox', 'letters', $letter, mb_strtoupper($letter), true) ?>
          <?php endforeach ?>
        </div>
      </div>
    </fieldset>

    <div class="field" role="group" aria-labelledby="words-legend">
      <p class="legend" id="words-legend">Počet slov</p>
      <div class="stepper">
        <button type="button" class="stepbtn" id="words-less" aria-label="Menej slov"><?= icon('minus') ?></button>
        <output class="stepvalue" id="words-value" aria-live="polite"></output>
        <button type="button" class="stepbtn" id="words-more" aria-label="Viac slov"><?= icon('plus') ?></button>
      </div>
      <p class="hint" id="words-hint"></p>
    </div>

    <p class="hint">Diktát na mieru vymyslí umelá inteligencia a pred vami ho nikto nečítal. Ak v ňom nájdete chybu, dajte nám vedieť.</p>

    <div class="actionbar">
      <p class="error" id="ai-error" role="alert" hidden></p>
      <button type="submit" class="btn btn-primary btn-lg"<?= $state['can_generate'] ? '' : ' disabled' ?>>Vytvoriť diktát</button>
    </div>
  </form>

  <form class="stack" id="panel-own" role="tabpanel" aria-labelledby="tab-own" novalidate hidden>
    <fieldset class="field">
      <legend>Ročník</legend>
      <div class="grades">
        <?php foreach (Taxonomy::GRADES as $g): ?>
          <?= chip('radio', 'own-grade', (string) $g, $g . '.', $g === $grade, ['aria-label' => $g . '. ročník']) ?>
        <?php endforeach ?>
      </div>
      <p class="hint">Mladším ročníkom sa diktuje po kratších častiach.</p>
    </fieldset>
    <div class="field">
      <label class="legend" for="own-text">Text diktátu</label>
      <textarea class="input textarea" id="own-text" rows="9" spellcheck="true" lang="sk" maxlength="<?= (int) $limits['own_text_chars_max'] ?>"
                placeholder="Sem vložte alebo napíšte text, ktorý treba nadiktovať."></textarea>
      <p class="hint" id="own-count"></p>
    </div>
    <div class="actionbar">
      <p class="error" id="own-error" role="alert" hidden></p>
      <button type="submit" class="btn btn-primary btn-lg"<?= $state['can_generate'] ? '' : ' disabled' ?>>Nadiktovať tento text</button>
    </div>
  </form>
</section>

<section class="screen screen-center" id="making" hidden>
  <div class="making" aria-hidden="true">
    <span class="making-line"></span><span class="making-line"></span><span class="making-line"></span><span class="making-line"></span>
  </div>
  <h1 class="title" id="making-title" tabindex="-1">Vymýšľam diktát</h1>
  <p class="lead">Zvyčajne to trvá do pol minúty. Zatiaľ si pripravte zošit a pero.</p>
</section>

<script type="application/json" id="generate-data"><?= json_encode([
    'defaultWords' => Taxonomy::DEFAULT_WORDS,
    'wordsMin' => Taxonomy::WORDS_MIN,
    'wordsMax' => (int) $limits['generate_words_max'],
    'wordsStep' => Taxonomy::WORDS_STEP,
    'topics' => Taxonomy::TOPICS,
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
