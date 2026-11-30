<?php /** Dialóg „Našiel som chybu“. Otvára ho akýkoľvek prvok s atribútom data-report. */ ?>
<dialog class="sheet-dialog" id="report-dialog" aria-labelledby="report-title">
  <form class="stack" id="report-form" method="dialog">
    <h2 class="dialog-title" id="report-title">Našiel som chybu</h2>
    <fieldset class="field">
      <legend>Čoho sa týka</legend>
      <div class="chips">
        <?= chip('radio', 'category', 'text', 'Chyba v texte', true) ?>
        <?= chip('radio', 'category', 'voice', 'Zlá výslovnosť') ?>
        <?= chip('radio', 'category', 'tech', 'Niečo nefunguje') ?>
        <?= chip('radio', 'category', 'other', 'Iné') ?>
      </div>
    </fieldset>
    <div class="field">
      <label class="legend" for="report-message">Čo je zle</label>
      <textarea class="input textarea textarea-small" id="report-message" name="message" rows="4" maxlength="2000" required
                placeholder="Napríklad: v druhej vete má byť „rybník“ s mäkkým i."></textarea>
      <p class="hint" id="report-context"></p>
    </div>
    <p class="error" id="report-error" role="alert" hidden></p>
    <div class="actionbar-split row">
      <button type="button" class="btn btn-quiet" id="report-cancel">Zrušiť</button>
      <button type="submit" class="btn btn-primary" id="report-send">Odoslať</button>
    </div>
  </form>
  <div class="stack" id="report-thanks" hidden>
    <h2 class="dialog-title">Ďakujeme</h2>
    <p>Hlásenie sme dostali a pozrieme sa naň.</p>
    <button type="button" class="btn btn-primary" id="report-close">Zavrieť</button>
  </div>
</dialog>
