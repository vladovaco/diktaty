<?php /** @var string $email @var bool $isNew @var string $error @var int $minutes */ ?>
<section class="page page-narrow">
  <h1 class="title">Zadajte kód z e-mailu</h1>
  <p class="lead">Na adresu <strong><?= e($email) ?></strong> sme poslali šesťmiestny kód. Platí <?= $minutes ?> minút.</p>

  <form class="stack" method="post" action="/prihlasenie/kod" novalidate>
    <?= csrf_field() ?>
    <div class="field">
      <label class="legend" for="code">Kód</label>
      <input class="input input-code" type="text" id="code" name="code" inputmode="numeric" pattern="[0-9 ]*"
             autocomplete="one-time-code" maxlength="7" required autofocus
             <?= $error ? 'aria-invalid="true" aria-describedby="code-error"' : '' ?>>
      <?php if ($error): ?><p class="error" id="code-error" role="alert"><?= e($error) ?></p><?php endif ?>
    </div>

    <?php if ($isNew): ?>
      <label class="check">
        <input type="checkbox" name="terms" value="1" required>
        <span>Vytváram si účet a súhlasím s <a href="/obchodne-podmienky" target="_blank" rel="noopener">obchodnými podmienkami</a>.
          Prečítal(a) som si, <a href="/ochrana-osobnych-udajov" target="_blank" rel="noopener">ako sa spracúvajú osobné údaje</a>.</span>
      </label>
    <?php endif ?>

    <button type="submit" class="btn btn-primary btn-lg"><?= $isNew ? 'Vytvoriť účet' : 'Prihlásiť sa' ?></button>
  </form>

  <p class="hint">Kód neprišiel? Pozrite priečinok so spamom, alebo si <a href="/prihlasenie">nechajte poslať nový</a>.</p>
</section>
