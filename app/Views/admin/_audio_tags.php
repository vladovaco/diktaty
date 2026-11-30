<?php /** Stav hlasov pri jednom diktáte. @var array $item @var array $voices */ ?>
<?php foreach ($voices as $voice): ?>
  <?php $a = $item['audio'][(int) $voice['id']] ?? null; ?>
  <?php if (!$a) continue; ?>
  <?php if ($a['status'] === 'ready'): ?>
    <span class="tag tag-marker"><?= e($voice['name']) ?> · hotový</span>
  <?php elseif ($a['status'] === 'error'): ?>
    <span class="tag tag-red" title="<?= e($a['error']) ?>"><?= e($voice['name']) ?> · chyba</span>
  <?php else: ?>
    <span class="tag"><?= e($voice['name']) ?> · <?= (int) $a['clips_done'] ?>/<?= (int) $a['clips_total'] ?></span>
  <?php endif ?>
<?php endforeach ?>
