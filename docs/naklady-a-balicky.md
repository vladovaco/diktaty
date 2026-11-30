# Náklady na diktáty a návrh balíčkov

Stav k 30. 11. 2026. Ceny služieb sú z ich verejných cenníkov; počty tokenov pri texte sú **odhad**, kým
aplikácia nenazbiera vlastné merania. Skutočné čísla ukazuje administrácia v časti **Náklady** – po prvej
dávke textov podľa nich prepíšte tento dokument aj ceny balíčkov.

## 1. Jednotkové ceny

| Služba | Cena | Zdroj |
| --- | --- | --- |
| Claude Opus 5.5 – vstup | 4 USD / milión tokenov | cenník Claude API |
| Claude Opus 5.5 – výstup (vrátane premýšľania) | 20 USD / milión tokenov | cenník Claude API |
| ElevenLabs – Multilingual v2, v3, v4 | 0,08 USD / 1 000 znakov | elevenlabs.io/pricing/api |
| ElevenLabs – Flash / Turbo | 0,04 USD / 1 000 znakov | elevenlabs.io/pricing/api |
| Stripe – karta z EHP | 1,5 % + 0,25 € | stripe.com/en-sk/pricing |
| Stripe Billing (predplatné) | 0,7 % z obratu | stripe.com/en-sk/pricing |

Kurz v prepočtoch: 1 USD = 0,95 € (nastaviteľné v `config/config.php`, kľúč `costs.usd_to_eur`).

ElevenLabs sa platí predplatným, ktoré je vlastne predplatený objem: cena za znak je na každom pláne
rovnaká. Na komerčné použitie treba aspoň Starter.

| Plán ElevenLabs | Mesačne | Znakov (Multilingual v2) | Diktátov s 55 slovami |
| --- | --- | --- | --- |
| Starter | 6 USD | 75 000 | asi 105 |
| Creator | 22 USD | 275 000 | asi 390 |
| Pro | 99 USD | 1 238 000 | asi 1 750 |

## 2. Koľko stojí jeden diktát

**Text.** Jedno volanie modelu: zadanie má asi 1 500 tokenov, odpoveď (premýšľanie + text s delením na
časti) odhadom 1 800 tokenov + 22 tokenov na slovo diktátu.

**Hlas.** Každá veta sa nahráva celá a ešte raz po častiach, takže sa platí približne dvojnásobok znakov
textu. Slovenské slovo má s medzerou a interpunkciou v priemere 6,4 znaku. Rovnaký text sa nikdy nenahráva
dvakrát a opakované prehratie nestojí nič.

| Diktát | Text | Hlas (1 hlas) | Spolu USD | Spolu € |
| --- | --- | --- | --- | --- |
| 15 slov (1. ročník) | 0,049 | 0,015 | 0,064 | 0,06 |
| 35 slov (3. ročník) | 0,057 | 0,036 | 0,093 | 0,09 |
| 55 slov (5. ročník) | 0,066 | 0,056 | 0,122 | 0,12 |
| 75 slov (7. ročník) | 0,075 | 0,077 | 0,152 | 0,14 |
| 95 slov (9. ročník) | 0,084 | 0,097 | 0,181 | 0,17 |

Na plánovanie rátajte **0,12 € za bežný diktát** a **0,17 € za najdlhší**. Diktát z vlastného textu
používateľa stojí len hlas (asi polovicu).

Kde sa dá ušetriť, keby bolo treba:

- model reči Flash v2.5 znižuje cenu hlasu na polovicu (v administrácii sa pridáva ako ďalší hlas),
- diktovanie len po celých vetách by hlas zlacnilo tiež na polovicu, ale stratí sa hlavná funkcia,
- lacnejší model na text (Sonnet, Haiku) ušetrí centy, no zvyšuje riziko pravopisnej chyby – neodporúčam.

## 3. Jednorazová výroba katalógu

Katalóg sa platí raz a potom slúži všetkým. Pri priemere 55 slov:

| Veľkosť katalógu | Texty | Hlas (1 hlas) | Spolu | S druhým hlasom |
| --- | --- | --- | --- | --- |
| 100 diktátov | 6,6 USD | 5,6 USD | 12 USD | 18 USD |
| 300 diktátov | 20 USD | 17 USD | 37 USD | 54 USD |
| 1 000 diktátov | 66 USD | 56 USD | 122 USD | 178 USD |

Rátajte s tým, že časť textov pri kontrole zahodíte (text sa platí aj tak, hlas už nie – preto sa hlas
vyrába až po schválení). Katalóg s 300 diktátmi sa zmestí do jedného mesiaca plánu Creator.

Väčší náklad než peniaze je čas na kontrolu: každý text má pred zverejnením prečítať človek.

## 4. Pevné mesačné náklady

| Položka | Odhad |
| --- | --- |
| Hosting s PHP a MySQL | 5 – 10 € |
| Doména | 1 – 2 € |
| ElevenLabs Starter (minimum na komerčné použitie) | 5,70 € |
| Claude API | len spotreba, bez paušálu |
| Stripe | len poplatky z platieb |
| **Spolu** | **asi 12 – 18 €** |

## 5. Navrhované balíčky

Ceny sú konečné pre zákazníka. Balíčky sú v `config/config.php` (kľúč `plans`), dajú sa zmeniť bez
zásahu do kódu.

| Balíček | Katalóg | Na mieru | Mesačne | Ročne |
| --- | --- | --- | --- | --- |
| Na skúšku | 3 diktáty mesačne + ukážky zadarmo | 1 jednorazovo po registrácii | 0 € | – |
| Katalóg | neobmedzene | dokúpením | 2,99 € | 29,90 € |
| Katalóg + 5 na mieru | neobmedzene | 5 mesačne | 4,99 € | 49,90 € |
| Katalóg + 20 na mieru | neobmedzene | 20 mesačne | 8,99 € | 89,90 € |
| Dokúpenie | – | 10 diktátov, neprepadajú | 3,49 € jednorazovo | – |

Všetky platené balíčky: až 3 zariadenia, profily detí, história. Nevyčerpané mesačné diktáty na mieru sa
neprenášajú. Ročná platba je desaťnásobok mesačnej (2 mesiace zadarmo).

### Čo z ceny zostane

Výpočet pri mesačnej platbe, keď používateľ minie celý mesačný počet diktátov na mieru (0,12 € za kus).
Stripe: 2,2 % + 0,25 €.

| Balíček | Cena | Ak ste platiteľ DPH (23 %): bez DPH | Stripe | Diktáty na mieru | Zostane | Ak nie ste platiteľ: zostane |
| --- | --- | --- | --- | --- | --- | --- |
| Katalóg | 2,99 € | 2,43 € | 0,32 € | 0 € | **2,11 €** | 2,67 € |
| Katalóg + 5 | 4,99 € | 4,06 € | 0,36 € | 0,58 € | **3,12 €** | 4,05 € |
| Katalóg + 20 | 8,99 € | 7,31 € | 0,45 € | 2,32 € | **4,54 €** | 6,22 € |
| Dokúpenie 10 ks | 3,49 € | 2,84 € | 0,30 € | 1,16 € | **1,38 €** | 2,03 € |

Pri ročnej platbe (platiteľ DPH), prepočítané na mesiac: Katalóg 1,95 €, Katalóg + 5 2,69 €,
Katalóg + 20 3,58 €. Najhorší prípad pre Katalóg + 20 (samé najdlhšie diktáty): 3,42 € mesačne.

Čo z toho vyplýva:

- Poplatok Stripe je pri najlacnejšom mesačnom balíčku vyše 10 % ceny (0,32 € z 2,99 €), pri ročnej
  platbe asi 3 %. Ročnú platbu sa preto oplatí zvýrazniť.
- Bezplatný balíček stojí najviac 0,12 € na registráciu (uvítací diktát na mieru) plus prenos dát. Dá sa
  vypnúť nastavením `limits.welcome_credits` na 0.
- Na pokrytie pevných nákladov (asi 15 € mesačne) stačí 5 predplatiteľov Katalóg + 5 alebo 8 predplatiteľov
  Katalóg.

## 6. Čo treba rozhodnúť alebo overiť

1. **DPH.** Či je Lab.cafe s.r.o. platiteľ DPH. Pri predaji digitálnych služieb spotrebiteľom v iných
   štátoch EÚ platia osobitné pravidlá (režim OSS) – prejdite s účtovníkom.
2. **Faktúry.** Stripe posiela potvrdenie o platbe; pri predplatnom vie vystavovať aj faktúry (pri
   jednorazových platbách za 0,4 %). Či to účtovníctvu stačí, treba overiť.
3. **Skutočné počty tokenov.** Po prvej dávke textov porovnajte odhad s časťou Náklady v administrácii.
4. **Ceny.** Sú návrh podľa nákladov, nie podľa prieskumu trhu. Oplatí sa ich overiť na prvých používateľoch.
