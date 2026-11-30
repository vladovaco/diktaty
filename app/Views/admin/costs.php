<?php
/** @var array $months @var array $perDictation @var array $costs @var array $plans @var array $estimate */
use App\Services\Usage;

$measured = [];
foreach ($perDictation as $row) {
    $n = max(1, (int) $row['dictations']);
    $measured[$row['purpose']] = ['n' => (int) $row['dictations'], 'text' => $row['text_cost'] / $n, 'voice' => $row['voice_cost'] / $n];
}
// Cena jedného diktátu na mieru: skutočný priemer, ak už sú dáta, inak odhad.
$user = $measured['user'] ?? null;
$perGenerated = $user && $user['n'] >= 5 ? $user['text'] + $user['voice'] : $estimate['text'] + $estimate['voice'];
$perGeneratedEur = Usage::toEur($perGenerated);
?>
<header class="admin-head">
  <h1 class="title">Náklady</h1>
  <p class="lead">Každé volanie platenej služby sa eviduje. Odtiaľto vidno skutočnú cenu diktátu a maržu balíčkov.</p>
</header>

<section class="card stack">
  <h2 class="group-title">Cena jedného diktátu</h2>
  <table class="table">
    <thead><tr><th></th><th>Diktátov</th><th>Text (Claude)</th><th>Hlas (ElevenLabs)</th><th>Spolu</th></tr></thead>
    <tbody>
      <tr><td>Odhad (55 slov)</td><td class="meta">–</td><td><?= usd($estimate['text'], 3) ?></td><td><?= usd($estimate['voice'], 3) ?></td><td><strong><?= usd($estimate['text'] + $estimate['voice'], 3) ?></strong></td></tr>
      <?php foreach (['catalog' => 'Skutočnosť – katalóg', 'user' => 'Skutočnosť – na mieru'] as $key => $label): ?>
        <?php if (isset($measured[$key])): $m = $measured[$key]; ?>
          <tr><td><?= $label ?></td><td><?= $m['n'] ?></td><td><?= usd($m['text'], 3) ?></td><td><?= usd($m['voice'], 3) ?></td><td><strong><?= usd($m['text'] + $m['voice'], 3) ?></strong></td></tr>
        <?php endif ?>
      <?php endforeach ?>
    </tbody>
  </table>
  <p class="hint">Jednotkové ceny: Claude <?= usd($costs['claude_input_per_mtok']) ?> / <?= usd($costs['claude_output_per_mtok']) ?> za milión tokenov (vstup / výstup),
    ElevenLabs <?= usd($costs['tts_per_1k_chars']['default']) ?> za 1 000 znakov. Každá veta sa nahráva celá aj po častiach. Kurz: 1 USD = <?= e((string) $costs['usd_to_eur']) ?> €.</p>
</section>

<section class="card stack">
  <h2 class="group-title">Marža balíčkov</h2>
  <table class="table">
    <thead><tr><th>Balíček</th><th>Cena s DPH</th><th>Bez DPH</th><th>Poplatok Stripe</th><th>Diktáty na mieru</th><th>Zostane</th></tr></thead>
    <tbody>
      <?php foreach ($plans as $plan): ?>
        <?php if ($plan['price_month'] <= 0) continue; ?>
        <?php
        $price = (float) $plan['price_month'];
        $net = $price / (1 + $costs['vat_rate']);
        $stripe = $price * $costs['stripe_percent'] + $costs['stripe_fixed'];
        $variable = $plan['generated_per_month'] * $perGeneratedEur;
        $margin = $net - $stripe - $variable;
        ?>
        <tr>
          <td><?= e($plan['name']) ?></td><td><?= money($price) ?></td><td><?= money($net) ?></td><td><?= money($stripe) ?></td>
          <td><?= $plan['generated_per_month'] ?> × <?= money($perGeneratedEur) ?> = <?= money($variable) ?></td>
          <td><strong><?= money($margin) ?></strong> <span class="meta">(<?= round($margin / $price * 100) ?> % z ceny)</span></td>
        </tr>
      <?php endforeach ?>
    </tbody>
  </table>
  <p class="hint">Mesačná platba, používateľ minie celý mesačný počet diktátov na mieru. DPH <?= round($costs['vat_rate'] * 100) ?> % sa ráta len ak je prevádzkovateľ platiteľom.
    Nezahŕňa pevné náklady (hosting, predplatné ElevenLabs).</p>
</section>

<section class="card stack">
  <h2 class="group-title">Spotreba po mesiacoch</h2>
  <?php if (!$months): ?>
    <p class="empty">Zatiaľ žiadna spotreba.</p>
  <?php else: ?>
    <table class="table">
      <thead><tr><th>Mesiac</th><th>Služba</th><th>Účel</th><th>Volaní</th><th>Tokeny (vstup / výstup)</th><th>Znaky</th><th>Cena</th></tr></thead>
      <tbody>
        <?php foreach ($months as $row): ?>
          <tr>
            <td><?= e($row['month']) ?></td>
            <td><?= $row['service'] === 'claude' ? 'Claude' : 'ElevenLabs' ?></td>
            <td><?= $row['purpose'] === 'catalog' ? 'katalóg' : 'na mieru' ?></td>
            <td><?= (int) $row['calls'] ?></td>
            <td><?= $row['service'] === 'claude' ? number_format((int) $row['input_tokens'], 0, ',', ' ') . ' / ' . number_format((int) $row['output_tokens'], 0, ',', ' ') : '–' ?></td>
            <td><?= $row['service'] === 'tts' ? number_format((int) $row['chars'], 0, ',', ' ') : '–' ?></td>
            <td><strong><?= usd((float) $row['cost']) ?></strong></td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  <?php endif ?>
</section>
