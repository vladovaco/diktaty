# Diktáty

Webová aplikácia na domáce precvičovanie diktátov zo slovenčiny. Dieťa si vyberie ročník, tému,
pravopisný jav a počet slov, aplikácia vymyslí diktát a prečíta ho nahlas – najprv celú vetu, potom
po niekoľkých slovách. Dieťa píše rukou do zošita a na konci si text samo skontroluje.

Celé je to statická stránka (HTML, CSS, JavaScript bez zostavovania). Žiadny vlastný server:
prehliadač volá priamo dve služby.

| Čo | Služba | Kde v kóde |
| --- | --- | --- |
| Čítanie nahlas | [ElevenLabs](https://elevenlabs.io) Text to Speech | `js/tts.js` |
| Vymyslenie diktátu | [Claude API](https://platform.claude.com) (model `claude-opus-5-5`) | `js/generator.js` |

## Ovládanie pri diktovaní

- **Ďalej** – ďalšia časť vety (na konci **Hotovo**).
- **Ešte raz** – zopakuje práve diktovanú časť.
- **Celá veta** – prečíta celú aktuálnu vetu.
- **Šípka späť** – vráti sa o jednu časť.
- **Pomalšie** – spomalí čítanie.

Po dopísaní sa ukáže text diktátu na linajkách; slová s precvičovaným javom sú podčiarknuté
červenou a ťuknutím na vetu si ju dieťa nechá prečítať znova. Diktáty sa ukladajú do záložky
**Posledné**, dajú sa písať opakovane a dá sa k nim zapísať počet chýb.

Záložka **Vlastný text** nadiktuje ľubovoľný vložený text (napríklad diktát zo školy) – na to stačí
kľúč ElevenLabs.

## Nastavenie (raz, robí rodič)

V aplikácii otvor **Nastavenia** (ikona vpravo hore):

1. **API kľúč ElevenLabs** – vytvoríš v [ElevenLabs → API Keys](https://elevenlabs.io/app/settings/api-keys).
   Kľúču stačí povolenie *Text to Speech* a čítanie hlasov a modelov; odporúčam nastaviť mu limit kreditov.
2. **Hlas** – aplikácia načíta hlasy z účtu a slovenské ponúkne ako prvé. Slovenský hlas si treba
   vopred pridať do účtu z knižnice hlasov ElevenLabs.
3. **API kľúč Claude** – vytvoríš v [Claude Console](https://platform.claude.com/settings/keys).
   Je to samostatný účet s vlastným kreditom, nie predplatné claude.ai.
4. **Druhé zariadenie** – tlačidlo vytvorí odkaz, ktorým preneseš nastavenia do telefónu dieťaťa.

Kľúče sa ukladajú len v prehliadači daného zariadenia (`localStorage`) a posielajú sa iba službám
ElevenLabs a Claude. Kto má zariadenie v rukách, vie sa ku kľúčom dostať, preto používaj kľúče
s limitom a stránku s vlastnými kľúčmi nenechávaj na cudzom zariadení. Odkaz na prenos nastavení
obsahuje kľúče – posielaj ho len sebe.

### Koľko to stojí

- **ElevenLabs:** každá veta sa číta dvakrát (celá a po častiach), takže diktát s 50 slovami minie
  zhruba 700 kreditov pri modeli Multilingual v2. Opakované prehratie tej istej časti je zadarmo.
  Pri diktovaní po celých vetách je spotreba polovičná.
- **Claude:** jeden diktát vychádza rádovo na jednotky centov.

## Spustenie

Lokálne (ES moduly potrebujú HTTP server, zo súboru sa stránka nenačíta):

```bash
python3 -m http.server 8000
```

Potom otvor `http://localhost:8000`.

Zverejnenie cez GitHub Pages: v repozitári **Settings → Pages → Deploy from a branch**, vyber vetvu
a priečinok `/ (root)`. Na bezplatnom GitHube musí byť repozitár verejný. Stránka sa zostaví pri
najbližšom nahratí zmien do zvolenej vetvy (priebeh vidno v záložke **Actions**) a potom beží na
adrese `https://<meno>.github.io/diktaty/`. Používa len relatívne cesty, takže rovnako dobre poslúži
ľubovoľný statický hosting.

Na telefóne sa dá stránka pridať na plochu (*Pridať na plochu* / *Add to Home Screen*) a správa sa
potom ako aplikácia. Na iPhone má aplikácia na ploche vlastné úložisko, takže kľúče nastav až v nej.

## Štruktúra

```
index.html            všetky obrazovky
css/app.css           vzhľad
js/app.js             rozhranie: formulár, diktovanie, kontrola, nastavenia
js/generator.js       zadanie pre Claude a spracovanie odpovede
js/tts.js             ElevenLabs, zásobník nahrávok, prehrávač
js/text.js            delenie textu na vety a diktované časti
js/data.js            ročníky, témy, pravopisné javy
js/store.js           ukladanie do localStorage
fonts/                písmo Andika (SIL Open Font License, pozri fonts/OFL.txt)
```

Témy, pravopisné javy a bežné rozsahy podľa ročníka sa upravujú v `js/data.js`, zadanie pre model
v `js/generator.js`.

Oficiálne SDK pre Claude sa načítava ako ES modul z `cdn.jsdelivr.net` (pripnutá verzia), až keď
treba vymyslieť diktát. Pri odmietnutí požiadavky z bezpečnostných dôvodov API samo skúsi záložný
model (`fallbacks: "default"`).
