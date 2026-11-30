<?php /** @var array $c @var array $app @var array $limits @var array $plans */ ?>
<h1>Obchodné podmienky</h1>
<p class="meta">Účinné od <?= e(date('j. n. Y', strtotime($app['terms_version']))) ?></p>

<p>Tieto podmienky upravujú používanie webovej aplikácie <?= e($app['name']) ?> a vzťah medzi vami a jej prevádzkovateľom.</p>

<h2 id="prevadzkovatel">1. Prevádzkovateľ a kontakt</h2>
<p>Službu <?= e($app['name']) ?> na adrese <?= fill($app['url'], 'adresa stránky') ?> prevádzkuje:</p>
<ul>
    <li>obchodné meno: <?= fill($c['name'], 'obchodné meno') ?></li>
    <li>sídlo: <?= fill($c['address'], 'sídlo') ?></li>
    <li>IČO: <?= fill($c['ico'], 'IČO') ?></li>
    <li>DIČ: <?= fill($c['dic'], 'DIČ') ?></li>
    <li>IČ DPH: <?= fill($c['ic_dph'], 'IČ DPH') ?></li>
    <li>zápis: <?= fill($c['register'], 'zápis v obchodnom registri') ?></li>
    <li>e-mail: <?= fill($c['email'], 'e-mail spoločnosti') ?></li>
    <li>telefón: <?= fill($c['phone'], 'telefón') ?></li>
</ul>
<p>V týchto podmienkach sa označujeme ako „prevádzkovateľ“ alebo „my“. Otázky, podnety a reklamácie k službe posielajte na <a href="mailto:<?= e($app['support_email']) ?>"><?= fill($app['support_email'], 'e-mail podpory') ?></a>.</p>

<h2 id="pojmy">2. Pojmy</h2>
<ul>
    <li><strong>Služba</strong> – webová aplikácia <?= e($app['name']) ?> vrátane katalógu diktátov, prehrávača a ostatných funkcií.</li>
    <li><strong>Používateľ</strong> (ďalej aj „vy“) – plnoletá fyzická osoba, ktorá si v službe vytvorila účet.</li>
    <li><strong>Spotrebiteľ</strong> – používateľ, ktorý službu nepoužíva v rámci svojho podnikania alebo povolania.</li>
    <li><strong>Diktát z katalógu</strong> – diktát, ktorý sme vopred pripravili a skontrolovali.</li>
    <li><strong>Diktát na mieru</strong> – diktát vytvorený automaticky podľa vášho zadania (ročník, téma, pravopisný jav, dĺžka).</li>
    <li><strong>Vlastný text</strong> – text, ktorý vložíte vy a služba ho prečíta ako diktát.</li>
    <li><strong>Predplatné</strong> – platený plán na mesiac alebo na rok.</li>
    <li><strong>Kredity</strong> – jednorazovo zakúpený balíček ďalších diktátov na mieru.</li>
</ul>

<h2 id="sluzba">3. Čo služba ponúka</h2>
<ol>
    <li>Služba pomáha rodičom precvičovať s deťmi školské diktáty zo slovenského jazyka. Diktát číta syntetický hlas po vetách a po krátkych častiach, dieťa píše rukou na papier a po dopísaní sa zobrazí text diktátu na vlastnú kontrolu.</li>
    <li>Okrem katalógu vopred pripravených diktátov si môžete nechať vytvoriť diktát na mieru alebo si dať prečítať vlastný text; rozsah závisí od vášho plánu (článok 7).</li>
    <li>Služba je pomôcka na domáce precvičovanie. Nenahrádza vyučovanie ani hodnotenie učiteľa a nezaručuje konkrétne školské výsledky. To, čo dieťa napísalo, služba nekontroluje; počet chýb zapisujete sami.</li>
    <li>Na používanie potrebujete zariadenie s aktuálnou verziou bežného internetového prehliadača, pripojenie na internet a zapnutý zvuk.</li>
</ol>

<h2 id="umela-inteligencia">4. Obsah vytvorený umelou inteligenciou</h2>
<ol>
    <li>Texty diktátov vytvára umelá inteligencia (model Claude spoločnosti Anthropic). Zvuk vzniká syntézou reči (syntetické hlasy ElevenLabs); nejde o nahrávky živého človeka.</li>
    <li>Diktáty z katalógu pred zverejnením kontrolujeme.</li>
    <li>Diktáty na mieru vznikajú automaticky podľa vášho zadania a pred tým, ako ich dostanete, ich <strong>nekontroluje človek</strong>. Môžu preto obsahovať chyby – napríklad pravopisnú alebo vecnú chybu, nevhodné slovo či nesprávnu výslovnosť. To isté platí pre zvuk k vlastnému textu. Odporúčame, aby ste si text pred diktovaním prečítali.</li>
    <li>Ak nájdete chybu, nahláste nám ju formulárom „Našiel som chybu“ priamo v aplikácii. Vaše práva z vád služby podľa článku 14 tým nie sú dotknuté.</li>
</ol>

<h2 id="ucet">5. Účet a detské profily</h2>
<ol>
    <li>Účet si môže vytvoriť len plnoletá osoba – rodič alebo iný zákonný zástupca dieťaťa. Deti si účty nevytvárajú; službu používajú vo vašom účte a pod vaším dohľadom.</li>
    <li>Registrujete a prihlasujete sa len e-mailom: na vašu adresu pošleme jednorazový kód. Heslo sa nepoužíva. Chráňte si preto prístup k svojej e-mailovej schránke a kód nikomu neposkytujte.</li>
    <li>Jeden účet je určený pre jednu domácnosť. Súčasne môže byť prihlásený najviac na <?= (int) $limits['devices'] ?> zariadeniach (napríklad mama, otec a tablet dieťaťa). Zariadenie, ktoré ste nepoužili <?= (int) $limits['device_idle_days'] ?> dní, odhlásime automaticky. Zdieľať účet mimo domácnosti nie je dovolené.</li>
    <li>Detské profily sú dobrovoľné. Obsahujú len krstné meno alebo prezývku dieťaťa a ročník a slúžia na to, aby malo každé dieťa vlastnú históriu – ktoré diktáty písalo a koľko chýb ste pri nich zapísali. Odporúčame použiť prezývku.</li>
    <li>Za používanie účtu zodpovedáte vy. Ak máte podozrenie, že ho používa niekto cudzí, napíšte nám.</li>
</ol>

<h2 id="uzavretie-zmluvy">6. Uzavretie zmluvy</h2>
<ol>
    <li>Zmluva o používaní služby v bezplatnom pláne vzniká dokončením registrácie, teda potvrdením e-mailovej adresy jednorazovým kódom a súhlasom s týmito podmienkami.</li>
    <li>Predplatné alebo kredity objednávate v aplikácii: vyberiete si plán alebo balíček, objednávku pred odoslaním skontrolujete, prípadne opravíte, a potvrdíte ju tlačidlom s vyznačenou povinnosťou platby. Zmluva je uzavretá úspešným dokončením platby; zaplatené plnenie sprístupníme ihneď.</li>
    <li>Pred zaplatením zaškrtnutím políčka potvrdzujete, že súhlasíte s týmito podmienkami, a výslovne žiadate, aby sme službu začali poskytovať ihneď, teda ešte pred uplynutím 14-dňovej lehoty na odstúpenie od zmluvy. Čo to znamená pri odstúpení, vysvetľuje článok 10.</li>
    <li>Zmluva sa uzatvára na diaľku v slovenskom jazyku. Potvrdenie o jej uzavretí vám zašleme e-mailom. Znenie podmienok účinné v čase objednávky uchovávame a na požiadanie vám ho pošleme.</li>
</ol>

<h2 id="plany-a-ceny">7. Plány, ceny a kredity</h2>
<ol>
    <li>Bezplatný plán „Na skúšku“ umožňuje použiť v každom kalendárnom mesiaci obmedzený počet diktátov z katalógu.</li>
    <li>Predplatné (mesačné alebo ročné) zahŕňa neobmedzený prístup ku katalógu a podľa zvoleného plánu aj určitý počet diktátov na mieru na každý kalendárny mesiac. Nevyužité diktáty na mieru sa do ďalšieho kalendárneho mesiaca neprenášajú.</li>
    <li>Kredity sú jednorazovo zakúpené balíčky ďalších diktátov na mieru. Platia, kým existuje váš účet; vymazaním účtu nevyužité kredity zanikajú.</li>
    <li>Rozsah plánov, limity a ceny uvádza aktuálny cenník na stránke <a href="/cennik">Cenník</a>. Ceny sú v eurách, sú konečné a zahŕňajú DPH. Platí cena uvedená v cenníku v čase objednávky.</li>
</ol>

<h2 id="platba">8. Platba a automatické obnovovanie</h2>
<ol>
    <li>Platí sa platobnou kartou cez službu Stripe (Stripe Payments Europe, Ltd., Írsko). Údaje o karte zadávate priamo spoločnosti Stripe; číslo karty nevidíme ani neuchovávame.</li>
    <li><strong>Predplatné sa platí vopred a obnovuje sa automaticky.</strong> Po uplynutí zaplateného obdobia (mesiac alebo rok) sa predĺži o rovnako dlhé obdobie a z vašej karty stiahneme cenu za ďalšie obdobie. Opakuje sa to dovtedy, kým predplatné nezrušíte (článok 9).</li>
    <li>Ak sa platbu za ďalšie obdobie nepodarí uskutočniť ani opakovane, môžeme predplatné ukončiť a účet previesť na bezplatný plán. Vaša história aj kredity zostanú zachované.</li>
    <li>Doklad o platbe vystavujeme v elektronickej podobe; s takýmto vystavovaním dokladov súhlasíte.</li>
</ol>

<h2 id="zrusenie">9. Zrušenie predplatného a účtu</h2>
<ol>
    <li>Predplatné môžete kedykoľvek zrušiť v časti „Účet → Predplatné“, ktorá vás presmeruje na zákaznícky portál Stripe. Zrušenie je účinné ku koncu zaplateného obdobia: dovtedy plán používate ďalej a ďalšia platba sa už nestiahne.</li>
    <li>Za obdobie, ktoré sa už začalo, pomernú časť ceny nevraciame. Vaše zákonné práva tým nie sú dotknuté – najmä právo odstúpiť od zmluvy (článok 10) a práva z vád služby (článok 14).</li>
    <li>Účet môžete kedykoľvek vymazať v časti „Účet → Vymazať účet“. Vymazaním účtu sa zmluva končí; zaniká tým aj prebiehajúce predplatné a nevyužité kredity.</li>
    <li>Účet môžeme pozastaviť alebo zrušiť, ak tieto podmienky porušíte závažne alebo opakovane (najmä článok 11). Ak to povaha porušenia dovoľuje, vopred vás upozorníme a dáme vám možnosť nápravy.</li>
</ol>

<h2 id="odstupenie">10. Právo odstúpiť od zmluvy do 14 dní</h2>
<ol>
    <li>Ak ste spotrebiteľ, môžete podľa zákona č. 108/2024 Z. z. o ochrane spotrebiteľa odstúpiť od zmluvy o predplatnom alebo o kúpe kreditov do 14 dní odo dňa jej uzavretia, a to bez uvedenia dôvodu. Lehota je dodržaná, ak oznámenie o odstúpení odošlete najneskôr v jej posledný deň.</li>
    <li>Stačí nám poslať jednoznačné vyhlásenie, že od zmluvy odstupujete – najjednoduchšie e-mailom na <a href="mailto:<?= e($app['support_email']) ?>"><?= fill($app['support_email'], 'e-mail podpory') ?></a>, ideálne z adresy, na ktorú je účet registrovaný. Môžete použiť vzorový formulár v prílohe týchto podmienok, nie je to však povinné. Doručenie odstúpenia vám potvrdíme e-mailom.</li>
    <li>Službu na vašu výslovnú žiadosť začíname poskytovať hneď po zaplatení. O právo odstúpiť tým neprichádzate, pri odstúpení však zaplatíte pomernú časť ceny za plnenie, ktoré sme vám skutočne poskytli do dňa doručenia odstúpenia:
        <ul>
            <li>pri predplatnom časť ceny zodpovedajúcu počtu dní od začiatku predplatného do dňa doručenia odstúpenia;</li>
            <li>pri kreditoch časť ceny zodpovedajúcu kreditom, ktoré ste dovtedy využili.</li>
        </ul>
    </li>
    <li>Zvyšok zaplatenej sumy vám vrátime bez zbytočného odkladu, najneskôr do 14 dní odo dňa doručenia odstúpenia, a to rovnakým spôsobom, akým ste platili, ak sa nedohodneme inak. Za vrátenie peňazí nič neplatíte.</li>
    <li>Odstúpením sa platený plán končí a účet prejde na bezplatný plán; pri odstúpení od kúpy kreditov zanikajú nevyužité kredity z daného balíčka.</li>
    <li>Lehota plynie od uzavretia zmluvy, teda od objednania predplatného alebo kreditov. Automatické obnovenie predplatného na ďalšie obdobie nie je uzavretím novej zmluvy a nová lehota na odstúpenie ním nezačína plynúť.</li>
</ol>

<h2 id="licencia">11. Licencia a pravidlá používania</h2>
<ol>
    <li>Texty diktátov, zvukové nahrávky, softvér, grafika a ostatný obsah služby patria nám alebo našim poskytovateľom licencií a sú chránené autorským právom.</li>
    <li>Počas trvania zmluvy vám udeľujeme nevýhradnú a neprevoditeľnú licenciu používať službu a jej obsah na osobné, nekomerčné použitie v rámci vašej domácnosti.</li>
    <li>Nie je dovolené:
        <ul>
            <li>sťahovať alebo nahrávať zvuk diktátov a hromadne kopírovať ich texty (napríklad automatizovaným zberom);</li>
            <li>obsah služby ďalej šíriť, zverejňovať, predávať alebo inak sprístupňovať iným osobám;</li>
            <li>pristupovať k službe automatizovane (roboty, skripty a podobne) alebo obchádzať jej technické obmedzenia a limity plánov;</li>
            <li>používať službu protiprávne alebo spôsobom, ktorý ohrozuje jej bezpečnosť či prevádzku.</li>
        </ul>
    </li>
    <li>Školy, školské kluby, doučovacie centrá a iné organizácie môžu službu používať len na základe osobitnej dohody s nami. Napíšte nám na <a href="mailto:<?= e($app['support_email']) ?>"><?= fill($app['support_email'], 'e-mail podpory') ?></a>.</li>
</ol>

<h2 id="vlastny-text">12. Vlastný text a zadania</h2>
<ol>
    <li>Za text, ktorý do služby vložíte – vlastný text alebo vlastnú tému diktátu na mieru –, zodpovedáte vy. Vkladajte len text, ktorý smiete použiť.</li>
    <li>Nevkladajte osobné údaje (napríklad celé mená skutočných osôb, adresy, kontakty či údaje o zdraví) ani obsah, ktorý je protiprávny, hrubý, nenávistný alebo porušuje práva iných.</li>
    <li>Vaše zadanie vrátane vlastnej témy odosielame poskytovateľovi umelej inteligencie (Anthropic) a text diktátu vrátane vlastného textu poskytovateľovi syntézy reči (ElevenLabs); inak diktát nevieme vytvoriť. Podrobnosti nájdete v <a href="/ochrana-osobnych-udajov">Zásadách ochrany osobných údajov</a>.</li>
    <li>Zadanie alebo text, ktoré tieto pravidlá porušujú, môžeme odmietnuť spracovať alebo ich odstrániť.</li>
</ol>

<h2 id="dostupnost">13. Dostupnosť a zmeny služby</h2>
<ol>
    <li>Snažíme sa, aby služba fungovala nepretržite, jej nepretržitú dostupnosť však nezaručujeme. Službu môžeme na nevyhnutný čas obmedziť alebo prerušiť z dôvodu údržby, aktualizácie alebo výpadku u našich dodávateľov.</li>
    <li>Službu priebežne vyvíjame. Jej funkcie, obsah katalógu a vzhľad môžeme meniť, ak to vyžaduje technický vývoj, bezpečnosť, zmena právnych predpisov, zmena u našich dodávateľov alebo zlepšenie služby. Takéto zmeny vás nestoja nič navyše.</li>
    <li>Ak by zmena podstatne zhoršila používanie plateného plánu, oznámime vám ju e-mailom v primeranom predstihu. Zmluvu potom môžete bezplatne ukončiť do 30 dní od doručenia oznámenia alebo od vykonania zmeny, podľa toho, čo nastane neskôr. Vrátime vám pomernú časť ceny za nevyužité obdobie predplatného a cenu nevyužitých kreditov.</li>
    <li>Rovnako vás vopred informujeme a peniaze vrátime, ak by sme poskytovanie služby ukončili úplne.</li>
</ol>

<h2 id="reklamacie">14. Vady služby a reklamácie</h2>
<ol>
    <li>Zodpovedáme za to, že služba počas celého trvania zmluvy zodpovedá tomu, čo sme dohodli a čo o nej uvádzame. Ak ste spotrebiteľ, vaše práva sa riadia ustanoveniami Občianskeho zákonníka o spotrebiteľských zmluvách s digitálnym plnením v znení zákona č. 108/2024 Z. z.</li>
    <li>Vadou je napríklad, ak nemáte prístup k zaplatenému plánu, diktát sa nedá prehrať alebo je v texte či zvuku diktátu chyba.</li>
    <li>Vadu nám vytknite (reklamujte) e-mailom na <a href="mailto:<?= e($app['support_email']) ?>"><?= fill($app['support_email'], 'e-mail podpory') ?></a>. Uveďte e-mail účtu, o ktorý diktát alebo funkciu ide a v čom vada spočíva. Formulár „Našiel som chybu“ slúži na rýchle nahlásenie chyby v diktáte; ak žiadate zľavu alebo vrátenie peňazí, napíšte nám e-mailom.</li>
    <li>Prijatie reklamácie vám bez zbytočného odkladu potvrdíme e-mailom a oznámime, dokedy vadu odstránime. Urobíme to v primeranej lehote, najneskôr do 30 dní od vytknutia vady, ak dlhšiu lehotu neodôvodňuje objektívna prekážka, ktorú nevieme ovplyvniť.</li>
    <li>Máte právo na bezplatné odstránenie vady – napríklad na opravu diktátu, jeho nové vytvorenie alebo vrátenie použitého kreditu. Ak vadu v primeranej lehote neodstránime, ak sa opakuje, ak je závažná alebo ak ju odstrániť nemožno, máte právo na primeranú zľavu z ceny, a ak vada nie je zanedbateľná, aj na odstúpenie od zmluvy. Peniaze vám vrátime bez zbytočného odkladu, najneskôr do 14 dní, rovnakým spôsobom, akým ste platili.</li>
    <li>Ak reklamáciu neuznáme, dôvody vám oznámime písomne e-mailom.</li>
    <li>Za vadu nezodpovedáme, ak ju spôsobilo vaše zariadenie, prehliadač alebo pripojenie, ktoré nespĺňajú požiadavky podľa článku 3. Pri zisťovaní príčiny vás môžeme požiadať o primeranú súčinnosť.</li>
</ol>

<h2 id="zodpovednost">15. Zodpovednosť za škodu</h2>
<ol>
    <li>Zodpovedáme za škodu, ktorú vám spôsobíme porušením svojich povinností, v rozsahu podľa právnych predpisov.</li>
    <li>Nezodpovedáme za následky toho, že ste službu používali v rozpore s týmito podmienkami alebo že sa k vášmu e-mailu či zariadeniu dostala iná osoba, ani za okolnosti, ktoré nemôžeme ovplyvniť (napríklad výpadok vášho internetového pripojenia alebo zariadenia).</li>
    <li>Žiadne ustanovenie týchto podmienok neobmedzuje práva, ktoré vám ako spotrebiteľovi priznávajú právne predpisy.</li>
</ol>

<h2 id="riesenie-sporov">16. Riešenie sporov a orgán dohľadu</h2>
<ol>
    <li>Ak nesúhlasíte s tým, ako sme vybavili vašu reklamáciu, alebo si myslíte, že sme porušili vaše práva, môžete nás e-mailom na <a href="mailto:<?= e($app['support_email']) ?>"><?= fill($app['support_email'], 'e-mail podpory') ?></a> požiadať o nápravu.</li>
    <li>Ak vašu žiadosť zamietneme alebo na ňu neodpovieme do 30 dní od jej odoslania, máte ako spotrebiteľ právo podať návrh na začatie alternatívneho riešenia sporu podľa zákona č. 391/2015 Z. z. o alternatívnom riešení spotrebiteľských sporov. Návrh môžete podať Slovenskej obchodnej inšpekcii (<a href="https://www.soi.sk">www.soi.sk</a>) alebo inému subjektu zo zoznamu, ktorý vedie Ministerstvo hospodárstva Slovenskej republiky (<a href="https://www.mhsr.sk">www.mhsr.sk</a>); výber je na vás. Alternatívne riešenie sporu pred Slovenskou obchodnou inšpekciou je bezplatné.</li>
    <li>Vaše právo obrátiť sa na súd tým nie je dotknuté.</li>
    <li>Orgánom dohľadu nad ochranou spotrebiteľa je Slovenská obchodná inšpekcia, Inšpektorát SOI pre Bratislavský kraj, Bajkalská 21/A, P. O. BOX č. 5, 820 07 Bratislava.</li>
</ol>

<h2 id="osobne-udaje">17. Osobné údaje</h2>
<p>Ako spracúvame osobné údaje a aké cookies používame, vysvetľujú <a href="/ochrana-osobnych-udajov">Zásady ochrany osobných údajov</a>.</p>

<h2 id="zmeny-podmienok">18. Zmeny podmienok</h2>
<ol>
    <li>Tieto podmienky a cenník môžeme zmeniť z primeraného dôvodu, najmä ak sa zmenia právne predpisy, funkcie alebo rozsah služby, naši dodávatelia či ich ceny, alebo ak to vyžaduje bezpečnosť a predchádzanie zneužívaniu služby.</li>
    <li>Zmenu vám oznámime e-mailom najmenej 15 dní pred tým, ako nadobudne účinnosť.</li>
    <li>Ak so zmenou nesúhlasíte, môžete zmluvu do dňa účinnosti zmeny ukončiť – zrušením predplatného alebo vymazaním účtu. Ak nás o to v tejto lehote požiadate e-mailom, vrátime vám pomernú časť ceny za nevyužité obdobie predplatného a cenu nevyužitých kreditov.</li>
    <li>Ak zmluvu neukončíte, od účinnosti zmeny platí nové znenie. Zmenu ceny oznamujeme rovnakým spôsobom a nikdy sa netýka obdobia, ktoré ste už zaplatili.</li>
</ol>

<h2 id="zaverecne-ustanovenia">19. Záverečné ustanovenia</h2>
<ol>
    <li>Zmluva a tieto podmienky sa riadia právom Slovenskej republiky, najmä Občianskym zákonníkom a zákonom č. 108/2024 Z. z. o ochrane spotrebiteľa. Ak ste spotrebiteľ s obvyklým pobytom v inom štáte, nestrácate tým ochranu, ktorú vám poskytujú ustanovenia práva tohto štátu, od ktorých sa nemožno odchýliť dohodou.</li>
    <li>Komunikujeme najmä e-mailom: my na adresu vášho účtu, vy na <a href="mailto:<?= e($app['support_email']) ?>"><?= fill($app['support_email'], 'e-mail podpory') ?></a>.</li>
    <li>Ak sa niektoré ustanovenie týchto podmienok ukáže ako neplatné, ostatné ustanovenia zostávajú v platnosti.</li>
</ol>

<h2 id="vzorovy-formular">Príloha: Vzorový formulár na odstúpenie od zmluvy</h2>
<p>Formulár vyplňte a pošlite len vtedy, ak chcete od zmluvy odstúpiť. Stačí ho skopírovať do e-mailu.</p>
<p>Komu: <?= fill($c['name'], 'obchodné meno') ?>, <?= fill($c['address'], 'sídlo') ?>, e-mail: <?= fill($app['support_email'], 'e-mail podpory') ?></p>
<p>Týmto oznamujem, že odstupujem od zmluvy o poskytovaní služby <?= e($app['name']) ?>:</p>
<ul>
    <li>Predmet zmluvy (predplatné alebo balíček kreditov): ……………</li>
    <li>Dátum objednania: ……………</li>
    <li>Meno a priezvisko spotrebiteľa: ……………</li>
    <li>Adresa spotrebiteľa: ……………</li>
    <li>E-mailová adresa, na ktorú je účet registrovaný: ……………</li>
    <li>Dátum: ……………</li>
    <li>Podpis spotrebiteľa (iba ak sa formulár posiela v listinnej podobe): ……………</li>
</ul>
