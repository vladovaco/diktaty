<?php /** @var string $email @var string $error */ ?>
<section class="page page-narrow">
  <h1 class="title">Prihlásenie</h1>
  <p class="lead">Zadajte e-mail a pošleme vám jednorazový kód. Heslo netreba – ak účet ešte nemáte, vytvorí sa.</p>

  <form class="stack" method="post" action="/prihlasenie" novalidate>
    <?= csrf_field() ?>
    <div class="field">
      <label class="legend" for="email">E-mail</label>
      <input class="input" type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email"
             inputmode="email" autocapitalize="off" spellcheck="false" required autofocus
             <?= $error ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>>
      <?php if ($error): ?><p class="error" id="email-error" role="alert"><?= e($error) ?></p><?php endif ?>
    </div>
    <button type="submit" class="btn btn-primary btn-lg">Poslať kód</button>
  </form>
</section>
