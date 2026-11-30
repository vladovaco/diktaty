<?php /** @var string $q @var array $users @var int $total @var array $generatedByUsers */ ?>
<header class="admin-head">
  <h1 class="title">Používatelia</h1>
  <p class="meta">Spolu <?= $total ?></p>
</header>

<form class="toolbar" method="get" action="/admin/pouzivatelia">
  <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Hľadať podľa e-mailu" aria-label="Hľadať podľa e-mailu">
  <button type="submit" class="btn btn-quiet btn-small">Hľadať</button>
</form>

<table class="table">
  <thead><tr><th>E-mail</th><th>Balíček</th><th>Registrácia</th><th>Naposledy</th><th>Zariadenia</th><th>Deti</th><th>Písané</th><th>Na mieru</th><th>Kredity</th></tr></thead>
  <tbody>
    <?php foreach ($users as $user): ?>
      <tr>
        <td><?= e($user['email']) ?><?= $user['role'] === 'admin' ? ' <span class="tag tag-accent">správca</span>' : '' ?></td>
        <td><?= e(config('plans.' . ($user['plan'] ?? 'free') . '.name') ?? 'Na skúšku') ?></td>
        <td class="meta"><?= e(sk_date($user['created_at'])) ?></td>
        <td class="meta"><?= e(sk_date($user['last_login_at'])) ?></td>
        <td><?= (int) $user['devices'] ?></td>
        <td><?= (int) $user['children'] ?></td>
        <td><?= (int) $user['attempts'] ?></td>
        <td><?= (int) $user['generated'] ?></td>
        <td>
          <form class="row" method="post" action="/admin/pouzivatelia/<?= (int) $user['id'] ?>/kredity">
            <?= csrf_field() ?>
            <strong><?= (int) $user['credits'] ?></strong>
            <input class="input input-inline input-number" type="number" name="amount" value="5" min="-100" max="100" aria-label="Počet kreditov">
            <button type="submit" class="btn btn-quiet btn-small">Pridať</button>
          </form>
        </td>
      </tr>
    <?php endforeach ?>
  </tbody>
</table>

<?php if ($generatedByUsers): ?>
<section class="card stack">
  <h2 class="group-title">Posledné diktáty na mieru</h2>
  <p class="hint">Vydarený diktát môžete skopírovať do návrhov katalógu; prejde potom bežnou kontrolou a hlasom.</p>
  <ul class="rows">
    <?php foreach ($generatedByUsers as $item): ?>
      <li><span><a href="/admin/diktat/<?= (int) $item['id'] ?>"><?= e($item['title']) ?></a>
        <span class="meta"><?= (int) $item['grade'] ?>. ročník · <?= words_text((int) $item['words']) ?> · <?= e(sk_date($item['created_at'])) ?> · <?= e($item['email']) ?></span></span></li>
    <?php endforeach ?>
  </ul>
</section>
<?php endif ?>
