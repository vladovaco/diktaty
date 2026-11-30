<?php
/** @var string $batch @var int $openJobs @var array $costPerText @var bool $measured @var int $maxBatch */
use App\Domain\Taxonomy;
?>
<header class="admin-head">
  <h1 class="title">Nové texty</h1>
  <p class="lead">Krok 1 z 3. Zadajte, pre koho a čo treba. Pre každý vybraný ročník a jav vznikne zadaný počet diktátov,
    témy sa medzi nimi striedajú. Hlas sa vyrába až pre texty, ktoré prejdú kontrolou.</p>
</header>

<?php if ($batch !== '' || $openJobs > 0): ?>
  <section class="card" data-jobs data-batch="<?= e($batch) ?>" data-next="/admin/kontrola" data-next-label="Prejsť na kontrolu textov">
    <h2 class="group-title">Priebeh vymýšľania</h2>
    <p class="hint">Nechajte túto stránku otvorenú, kým dávka nedobehne. Po zatvorení sa pokračuje pri ďalšom otvorení administrácie.</p>
    <div class="progress" role="progressbar" aria-label="Priebeh dávky" aria-valuemin="0" aria-valuemax="100"><i></i></div>
    <p class="jobs-summary" role="status"></p>
    <ol class="jobs-list"></ol>
    <p class="jobs-done" hidden></p>
  </section>
<?php endif ?>

<form class="card stack" id="texts-form" method="post" action="/admin/texty">
  <?= csrf_field() ?>
  <fieldset class="field">
    <legend>Ročníky</legend>
    <div class="grades grades-wide">
      <?php foreach (Taxonomy::GRADES as $grade): ?>
        <?= chip('checkbox', 'grades[]', (string) $grade, $grade . '.', $grade === 3, ['aria-label' => $grade . '. ročník', 'data-cost' => $costPerText[$grade]]) ?>
      <?php endforeach ?>
    </div>
  </fieldset>

  <fieldset class="field">
    <legend>Čo precvičiť</legend>
    <div class="chips" id="focus">
      <?php foreach (Taxonomy::FOCUS as $id => $focus): ?>
        <?= chip('checkbox', 'focus[]', $id, $focus['label'], $id === 'mix', ['data-grades' => implode(',', $focus['grades'])]) ?>
      <?php endforeach ?>
    </div>
    <p class="hint">Jav, ktorý sa v niektorom z vybraných ročníkov nepreberá, sa pre ten ročník vynechá.</p>
  </fieldset>

  <fieldset class="field">
    <legend>Témy</legend>
    <div class="chips">
      <?php foreach (Taxonomy::TOPICS as $topic): ?>
        <?= chip('checkbox', 'topics[]', $topic, $topic, true) ?>
      <?php endforeach ?>
    </div>
    <label class="legend legend-small" for="custom-topics">Ďalšie témy (oddelené čiarkou)</label>
    <input class="input" type="text" id="custom-topics" name="custom_topics" placeholder="Napríklad: Vianoce, hasiči, výlet na hrad">
  </fieldset>

  <div class="form-row">
    <fieldset class="field">
      <legend>Dĺžka</legend>
      <div class="chips">
        <?= chip('radio', 'length', 'normal', 'Bežná podľa ročníka', true) ?>
        <?= chip('radio', 'length', 'short', 'Kratšia') ?>
        <?= chip('radio', 'length', 'long', 'Dlhšia') ?>
        <?= chip('radio', 'length', 'custom', 'Vlastný počet slov') ?>
      </div>
      <input class="input input-narrow" type="number" name="words" min="<?= Taxonomy::WORDS_MIN ?>" max="<?= (int) config('limits.generate_words_max') ?>" step="5"
             aria-label="Počet slov" placeholder="Počet slov" hidden>
    </fieldset>
    <div class="field">
      <label class="legend" for="count">Počet na každý ročník a jav</label>
      <input class="input input-narrow" type="number" id="count" name="count" value="2" min="1" max="10">
    </div>
  </div>

  <p class="estimate" id="texts-estimate" role="status" data-max="<?= $maxBatch ?>" data-eur="<?= e((string) config('costs.usd_to_eur')) ?>"></p>
  <p class="hint"><?= $measured ? 'Odhad vychádza zo skutočného priemeru doterajších textov.' : 'Odhad je výpočet podľa dĺžky; po prvých textoch ho nahradí skutočný priemer.' ?></p>
  <div><button type="submit" class="btn btn-primary btn-lg" id="texts-submit">Vymyslieť texty</button></div>
</form>
