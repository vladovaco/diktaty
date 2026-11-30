<?php /** @var array $c @var array $app @var array $limits @var array $plans */ ?>
<h1>Zásady ochrany osobných údajov</h1>
<p class="meta">Účinné od <?= e(date('j. n. Y', strtotime($app['terms_version']))) ?></p>

<p>V tomto dokumente vysvetľujeme, aké osobné údaje pri používaní služby <?= e($app['name']) ?> spracúvame, prečo, ako dlho a aké máte práva. Riadime sa nariadením Európskeho parlamentu a Rady (EÚ) 2016/679 (ďalej „GDPR“) a zákonom č. 18/2018 Z. z. o ochrane osobných údajov. Súčasťou dokumentu sú aj informácie o cookies.</p>

<h2 id="prevadzkovatel">1. Kto je prevádzkovateľ</h2>
<p>Prevádzkovateľom vašich osobných údajov je <?= fill($c['name'], 'obchodné meno') ?>, sídlo: <?= fill($c['address'], 'sídlo') ?>, IČO: <?= fill($c['ico'], 'IČO') ?>, zápis: <?= fill($c['register'], 'zápis v obchodnom registri') ?> (ďalej „my“).</p>
<p>V otázkach ochrany osobných údajov nám napíšte na <a href="mailto:<?= e($app['support_email']) ?>"><?= fill($app['support_email'], 'e-mail podpory') ?></a>. Môžete použiť aj e-mail <?= fill($c['email'], 'e-mail spoločnosti') ?> alebo telefón <?= fill($c['phone'], 'telefón') ?>. Zodpovednú osobu sme neurčili.</p>

<h2 id="ake-udaje">2. Aké údaje spracúvame</h2>
<ul>
    <li><strong>Účet:</strong> e-mailová adresa, dátum registrácie a záznam o tom, že ste súhlasili s obchodnými podmienkami.</li>
    <li><strong>Prihlasovacie kódy:</strong> jednorazové kódy, ktoré vám posielame e-mailom. Uchovávame ich len krátko a v podobe odtlačku (hash), z ktorého sa kód nedá spätne prečítať.</li>
    <li><strong>Zariadenia a prihlásenia:</strong> názov zariadenia odvodený z prehliadača, označenie prehliadača (tzv. user-agent), IP adresa a čas posledného použitia.</li>
    <li><strong>Detské profily:</strong> krstné meno alebo prezývka dieťaťa a ročník. Profil je dobrovoľný a odporúčame použiť prezývku.</li>
    <li><strong>História používania:</strong> ktoré diktáty sa písali a kedy, počet chýb, ktorý ste sami zapísali, diktáty vytvorené na mieru a ich parametre (ročník, téma, pravopisný jav, dĺžka), vlastná téma a vlastný text.</li>
    <li><strong>Platby:</strong> identifikátor zákazníka v službe Stripe, stav predplatného, plán a zaplatené obdobie. Číslo karty ani iné údaje o karte nedostávame.</li>
    <li><strong>Hlásenia chýb a komunikácia:</strong> obsah hlásení z formulára „Našiel som chybu“ a e-mailov, ktoré si s vami vymeníme.</li>
    <li><strong>Technické záznamy (logy):</strong> údaje o prevádzke služby, napríklad čas požiadavky, IP adresa a chybové hlásenia.</li>
</ul>
<p>Údaje získavame od vás a z toho, ako službu používate; informáciu o stave platby dostávame od spoločnosti Stripe. E-mailová adresa je potrebná na vytvorenie účtu – bez nej službu poskytnúť nevieme. Ostatné údaje sú dobrovoľné. Osobitné kategórie údajov (napríklad o zdraví) nespracúvame a prosíme, aby ste ich nevkladali ani do vlastného textu.</p>

<h2 id="ucely">3. Na čo údaje používame a na akom právnom základe</h2>
<table>
    <thead>
        <tr>
            <th>Účel</th>
            <th>Údaje</th>
            <th>Právny základ</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Poskytovanie služby: účet a prihlasovanie, prehrávanie diktátov, diktáty na mieru, história, podpora</td>
            <td>účet, prihlasovacie kódy, zariadenia, história používania, komunikácia</td>
            <td>plnenie zmluvy – čl. 6 ods. 1 písm. b) GDPR</td>
        </tr>
        <tr>
            <td>Detské profily a história dieťaťa</td>
            <td>meno alebo prezývka, ročník, história diktátov</td>
            <td>plnenie zmluvy s rodičom – čl. 6 ods. 1 písm. b) GDPR; vo vzťahu k dieťaťu náš oprávnený záujem poskytnúť službu, o ktorú rodič požiadal – písm. f)</td>
        </tr>
        <tr>
            <td>Platby, predplatné a kredity</td>
            <td>platobné údaje podľa bodu 2</td>
            <td>plnenie zmluvy – čl. 6 ods. 1 písm. b) GDPR</td>
        </tr>
        <tr>
            <td>Účtovníctvo a dane</td>
            <td>údaje na účtovných dokladoch</td>
            <td>zákonná povinnosť – čl. 6 ods. 1 písm. c) GDPR, najmä zákon č. 431/2002 Z. z. o účtovníctve</td>
        </tr>
        <tr>
            <td>Servisné e-maily: prihlasovacie kódy, potvrdenia objednávok, oznámenia o zmene podmienok</td>
            <td>e-mailová adresa</td>
            <td>plnenie zmluvy – čl. 6 ods. 1 písm. b) GDPR</td>
        </tr>
        <tr>
            <td>Bezpečnosť služby, predchádzanie zneužitiu a dodržiavanie limitu zariadení</td>
            <td>zariadenia a prihlásenia, IP adresa, technické záznamy</td>
            <td>oprávnený záujem – čl. 6 ods. 1 písm. f) GDPR: bezpečná prevádzka a ochrana pred zneužitím</td>
        </tr>
        <tr>
            <td>Zlepšovanie katalógu podľa hlásení chýb</td>
            <td>hlásenia chýb</td>
            <td>oprávnený záujem – čl. 6 ods. 1 písm. f) GDPR: správny a kvalitný obsah</td>
        </tr>
    </tbody>
</table>
<p>Neposielame marketingové e-maily. Vaše údaje nepredávame. Nevykonávame profilovanie ani automatizované rozhodovanie, ktoré by malo pre vás právne alebo podobne významné účinky.</p>

<h2 id="prijemcovia">4. Komu údaje sprístupňujeme</h2>
<p>Službu prevádzkujeme s pomocou overených poskytovateľov. Tí, ktorí pre nás údaje spracúvajú ako sprostredkovatelia, tak robia na základe zmluvy a len podľa našich pokynov.</p>
<table>
    <thead>
        <tr>
            <th>Príjemca</th>
            <th>Sídlo</th>
            <th>Čo pre nás robí</th>
            <th>Aké údaje dostáva</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><?= fill('', 'názov poskytovateľa hostingu') ?></td>
            <td><?= fill('', 'sídlo poskytovateľa hostingu a krajina uloženia údajov') ?></td>
            <td>prevádzka serverov, databázy a záloh</td>
            <td>všetky údaje uložené v službe</td>
        </tr>
        <tr>
            <td><?= fill('', 'názov poskytovateľa e-mailových služieb') ?></td>
            <td><?= fill('', 'sídlo poskytovateľa e-mailových služieb') ?></td>
            <td>doručovanie e-mailov (prihlasovacie kódy, oznámenia)</td>
            <td>e-mailová adresa a obsah správy</td>
        </tr>
        <tr>
            <td>Stripe Payments Europe, Ltd.</td>
            <td>Írsko</td>
            <td>platby kartou, správa predplatného, zákaznícky portál</td>
            <td>e-mailová adresa, údaje o objednávke a predplatnom; údaje o karte zadávate priamo Stripe</td>
        </tr>
        <tr>
            <td>Anthropic, PBC</td>
            <td>USA</td>
            <td>vytvorenie textu diktátu na mieru (model Claude)</td>
            <td>ročník, téma, pravopisný jav, dĺžka a prípadná vlastná téma; žiadne identifikátory používateľa ani dieťaťa</td>
        </tr>
        <tr>
            <td>ElevenLabs (Eleven Labs Inc.)</td>
            <td>USA</td>
            <td>prevod textu diktátu na reč</td>
            <td>iba text diktátu (vrátane vlastného textu, ak ste ho vložili)</td>
        </tr>
    </tbody>
</table>
<p>Meno ani prezývku dieťaťa, váš e-mail ani iný identifikátor spoločnostiam Anthropic a ElevenLabs nikdy neposielame. Aj preto vás prosíme, aby ste do vlastnej témy a vlastného textu nepísali osobné údaje.</p>
<p>Spoločnosť Stripe je pri niektorých činnostiach – napríklad pri predchádzaní podvodom a plnení vlastných zákonných povinností – samostatným prevádzkovateľom. Podrobnosti nájdete v jej zásadách na <a href="https://stripe.com/privacy">stripe.com/privacy</a>.</p>
<p>Údaje môžeme v nevyhnutnom rozsahu poskytnúť aj poskytovateľom účtovných a právnych služieb a orgánom verejnej moci, ak nám to ukladá zákon.</p>

<h2 id="prenos-mimo-ehp">5. Prenos údajov mimo EHP</h2>
<p>Spoločnosti Anthropic a ElevenLabs sídlia v USA a k prenosu do USA môže dochádzať aj pri službách Stripe. Prenos sa opiera o rozhodnutie Európskej komisie o primeranosti pre Rámec ochrany osobných údajov medzi EÚ a USA (EU–U.S. Data Privacy Framework), ak je príjemca v tomto rámci certifikovaný. V ostatných prípadoch sa opiera o štandardné zmluvné doložky schválené Európskou komisiou.</p>
<p>Ak chcete vedieť, ktorá záruka sa vzťahuje na konkrétneho príjemcu, alebo chcete kópiu štandardných zmluvných doložiek, napíšte nám na <a href="mailto:<?= e($app['support_email']) ?>"><?= fill($app['support_email'], 'e-mail podpory') ?></a>.</p>

<h2 id="uchovavanie">6. Ako dlho údaje uchovávame</h2>
<table>
    <thead>
        <tr>
            <th>Údaje</th>
            <th>Doba uchovávania</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Údaje účtu</td>
            <td>do vymazania účtu</td>
        </tr>
        <tr>
            <td>Zariadenia a prihlásenia</td>
            <td>do odhlásenia zariadenia alebo <?= (int) $limits['device_idle_days'] ?> dní od jeho posledného použitia</td>
        </tr>
        <tr>
            <td>Prihlasovacie kódy</td>
            <td>najviac 24 hodín</td>
        </tr>
        <tr>
            <td>História používania a detské profily</td>
            <td>kým ich nevymažete, najdlhšie do vymazania účtu</td>
        </tr>
        <tr>
            <td>Hlásenia chýb a súvisiaca komunikácia</td>
            <td>2 roky</td>
        </tr>
        <tr>
            <td>Účtovné doklady</td>
            <td>10 rokov nasledujúcich po roku, ktorého sa týkajú</td>
        </tr>
        <tr>
            <td>Technické záznamy (logy)</td>
            <td><?= fill('', 'doba uchovávania technických logov') ?></td>
        </tr>
        <tr>
            <td>Zálohy</td>
            <td>najviac 30 dní po vymazaní údajov zo služby</td>
        </tr>
    </tbody>
</table>
<p>Po uplynutí uvedenej doby údaje vymažeme alebo anonymizujeme.</p>

<h2 id="vase-prava">7. Vaše práva</h2>
<p>Podľa GDPR máte právo:</p>
<ul>
    <li>na <strong>prístup</strong> – dozvedieť sa, či a aké údaje o vás spracúvame, a získať ich kópiu;</li>
    <li>na <strong>opravu</strong> nesprávnych alebo neúplných údajov;</li>
    <li>na <strong>vymazanie</strong> údajov, ak na ich ďalšie spracúvanie nie je dôvod;</li>
    <li>na <strong>obmedzenie spracúvania</strong>;</li>
    <li>na <strong>prenosnosť</strong> – dostať údaje, ktoré ste nám poskytli, v bežne používanom, strojovo čitateľnom formáte;</li>
    <li><strong>namietať</strong> proti spracúvaniu, ktoré opierame o oprávnený záujem;</li>
    <li>podať <strong>sťažnosť</strong> dozornému orgánu.</li>
</ul>
<p>Väčšinu práv uplatníte priamo v aplikácii: údaje si stiahnete v časti „Účet → Stiahnuť moje údaje“ a účet so všetkými údajmi vymažete v časti „Účet → Vymazať účet“. S ostatnými žiadosťami nám napíšte na <a href="mailto:<?= e($app['support_email']) ?>"><?= fill($app['support_email'], 'e-mail podpory') ?></a>.</p>
<p>Odpovieme bez zbytočného odkladu, najneskôr do jedného mesiaca; v zložitých prípadoch môžeme lehotu predĺžiť o ďalšie dva mesiace, o čom vás budeme informovať. Aby sme údaje nevydali nepovolanej osobe, môžeme vás požiadať, aby ste žiadosť potvrdili z e-mailovej adresy účtu.</p>
<p>Dozorným orgánom je Úrad na ochranu osobných údajov Slovenskej republiky, Hraničná 12, 820 07 Bratislava, <a href="https://www.dataprotection.gov.sk">www.dataprotection.gov.sk</a>. Budeme však radi, ak sa najprv obrátite na nás, aby sme mohli vec vyriešiť.</p>

<h2 id="deti">8. Deti</h2>
<p>Služba je určená dospelým – rodičom a zákonným zástupcom. Deti si účet nevytvárajú a samy nám žiadne údaje neposkytujú.</p>
<p>O dieťati spracúvame len to, čo do detského profilu zadá rodič – krstné meno alebo prezývku a ročník – a históriu diktátov, ktorá sa k profilu viaže. Odporúčame použiť prezývku. Tieto údaje používame len na vedenie histórie dieťaťa vo vašom účte.</p>

<h2 id="cookies">9. Cookies a lokálne úložisko</h2>
<p>Používame len cookies, ktoré sú nevyhnutné na fungovanie služby:</p>
<ul>
    <li><code>dk_device</code> – udržiava vaše zariadenie prihlásené; platí do odhlásenia, najdlhšie <?= (int) $limits['device_idle_days'] ?> dní od posledného použitia zariadenia;</li>
    <li><code>dk_csrf</code> – chráni formuláre pred zneužitím (podvrhnutými požiadavkami);</li>
    <li><code>dk_login</code> a <code>dk_pending</code> – krátkodobé cookies potrebné počas prihlasovania; platia niekoľko minút;</li>
    <li><code>dk_flash</code> – prenesie jednorazové oznámenie na ďalšiu stránku, napríklad potvrdenie, že sa zmena uložila.</li>
</ul>
<p>V lokálnom úložisku prehliadača sa ukladajú len nastavenia prehrávača – pomalšie čítanie a režim diktovania.</p>
<p>Nepoužívame analytické ani reklamné cookies a ani žiadne sledovacie nástroje tretích strán. Nevyhnutné cookies nevyžadujú váš súhlas (zákon č. 452/2021 Z. z. o elektronických komunikáciách), preto vám nezobrazujeme lištu so súhlasom.</p>
<p>Pri platbe a správe predplatného prechádzate na stránky spoločnosti Stripe, ktorá na nich používa vlastné cookies podľa svojich pravidiel.</p>
<p>Cookies môžete vymazať alebo zablokovať v nastaveniach prehliadača; bez nich však prihlásenie nebude fungovať.</p>

<h2 id="zabezpecenie">10. Ako údaje chránime</h2>
<p>Komunikácia so službou je šifrovaná (HTTPS). Prihlasujete sa bez hesla jednorazovým kódom, ktorý uchovávame len v podobe odtlačku. Prístup k údajom majú iba osoby, ktoré ho potrebujú na prevádzku služby, a sú viazané mlčanlivosťou. Údaje pravidelne zálohujeme. Údaje o platobnej karte cez naše servery neprechádzajú.</p>
<p>Ak by došlo k porušeniu ochrany údajov, ktoré by pre vás znamenalo vysoké riziko, budeme vás o tom bez zbytočného odkladu informovať.</p>

<h2 id="zmeny">11. Zmeny tohto dokumentu</h2>
<p>Tento dokument môžeme aktualizovať, napríklad keď zmeníme poskytovateľa alebo pridáme novú funkciu. Aktuálne znenie s dátumom účinnosti nájdete vždy na tejto stránke. O podstatných zmenách vás vopred informujeme e-mailom.</p>
<p>Zmluvné podmienky používania služby nájdete v <a href="/obchodne-podmienky">Obchodných podmienkach</a>.</p>
