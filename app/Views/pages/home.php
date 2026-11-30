<?php /** @var int $catalogCount @var array $plans */ ?>
<section class="hero">
  <div class="hero-text">
    <h1 class="hero-title">Diktát doma, aj keď nemáte čas diktovať</h1>
    <p class="hero-lead">Aplikácia prečíta dieťaťu diktát nahlas, vetu po vete a po častiach, presne ako pani učiteľka.
      Dieťa píše do zošita a na konci si text samo skontroluje.</p>
    <p class="hero-actions">
      <a class="btn btn-primary btn-lg" href="/prihlasenie">Vyskúšať zadarmo</a>
      <a class="btn btn-quiet btn-lg" href="/cennik">Pozrieť cenník</a>
    </p>
    <p class="hint">Na skúšku <?= (int) $plans['free']['catalog_per_month'] ?> diktáty z katalógu mesačne, bez platobnej karty.</p>
  </div>

  <div class="hero-demo" aria-hidden="true">
    <ol class="notebook-lines">
      <li class="nb-line"><span class="nb-no">1</span><span class="nb-strokes w70"><i class="nb-stroke is-done f3"></i><i class="nb-stroke is-done f4"></i></span></li>
      <li class="nb-line is-current"><span class="nb-no">2</span><span class="nb-strokes w95"><i class="nb-stroke is-done f4"></i><i class="nb-stroke is-now f5"></i><i class="nb-stroke f2"></i></span></li>
      <li class="nb-line"><span class="nb-no">3</span><span class="nb-strokes w50"><i class="nb-stroke f1"></i></span></li>
      <li class="nb-line"><span class="nb-no">4</span><span class="nb-strokes w85"><i class="nb-stroke f2"></i><i class="nb-stroke f4"></i><i class="nb-stroke f3"></i></span></li>
    </ol>
    <p class="hero-demo-status"><?= icon('pencil') ?><strong>Píš</strong><span>Keď máš napísané, ťukni na Ďalej.</span></p>
  </div>
</section>

<section class="band">
  <h2 class="band-title">Ako to prebieha</h2>
  <ol class="steps">
    <li>
      <h3>Vyberiete diktát</h3>
      <p>Z katalógu podľa ročníka a toho, čo treba precvičiť – vybrané slová, čiarky, spodobovanie.
        Alebo si necháte vymyslieť diktát na mieru na ľubovoľnú tému.</p>
    </li>
    <li>
      <h3>Dieťa počúva a píše</h3>
      <p>Najprv zaznie celá veta, potom po niekoľkých slovách. Tlačidlom si časť alebo celú vetu zopakuje,
        tempo si určuje samo.</p>
    </li>
    <li>
      <h3>Spolu si to skontrolujete</h3>
      <p>Po dopísaní sa ukáže správny text. Slová, v ktorých sa najľahšie urobí chyba, sú podčiarknuté červenou.</p>
    </li>
  </ol>
</section>

<section class="band band-plain">
  <h2 class="band-title">Čo dostanete</h2>
  <dl class="facts">
    <div><dt>Katalóg diktátov</dt><dd><?= $catalogCount > 0 ? 'Aktuálne ' . plural($catalogCount, ['diktát', 'diktáty', 'diktátov']) . ' pre 1. až 9. ročník,' : 'Diktáty pre 1. až 9. ročník,' ?>
      každý skontrolovaný človekom a zoradený podľa učiva.</dd></div>
    <div><dt>Diktáty na mieru</dt><dd>Zadáte ročník, tému, pravopisný jav a dĺžku. Diktát je hotový do pol minúty.</dd></div>
    <div><dt>Vlastný text</dt><dd>Vložíte text zo školy a aplikácia ho nadiktuje.</dd></div>
    <div><dt>Až <?= (int) config('limits.devices') ?> zariadenia</dt><dd>Jeden účet pre maminho telefón, otcov počítač aj detský tablet.</dd></div>
    <div><dt>Prehľad pre každé dieťa</dt><dd>Čo už písalo a koľko chýb si našlo.</dd></div>
  </dl>
  <p class="hero-actions"><a class="btn btn-primary btn-lg" href="/prihlasenie">Založiť účet e-mailom</a></p>
</section>
