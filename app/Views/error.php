<?php /** @var int $status @var string $message */ ?>
<section class="page page-narrow">
  <h1 class="title"><?= $status === 404 ? 'Stránka sa nenašla' : 'Toto sa nepodarilo' ?></h1>
  <p class="lead"><?= e($message) ?></p>
  <p><a class="btn btn-quiet" href="/">Na úvod</a></p>
</section>
