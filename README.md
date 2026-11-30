# Diktáty

Webová aplikácia na domáce precvičovanie diktátov zo slovenčiny. Rodič si založí účet, vyberie diktát
z katalógu alebo si dá vymyslieť diktát na mieru, a aplikácia ho dieťaťu prečíta nahlas – vetu po vete
a po častiach. Dieťa píše rukou do zošita a na konci si text skontroluje.

**Stack:** PHP 8.1+ bez frameworku, MySQL 8 / MariaDB 10.5+, obyčajný JavaScript bez zostavovania.
Navrhnuté pre zdieľaný hosting: žiadne procesy na pozadí, cron je voliteľný.

| Čo | Služba | Kde v kóde |
| --- | --- | --- |
| Vymýšľanie textov | Claude API (`claude-opus-5-5`, oficiálne PHP SDK) | `app/Services/Generator.php` |
| Hlas | ElevenLabs Text to Speech | `app/Services/Tts.php`, `app/Services/Audio.php` |
| Platby | Stripe Checkout, Billing a zákaznícky portál | `app/Services/Billing.php` |
| E-maily | SMTP cez PHPMailer | `app/Core/Mailer.php` |

## Čo aplikácia vie

**Používateľ**

- Registrácia a prihlásenie e-mailom: príde jednorazový kód, heslo neexistuje.
- Účet môže byť prihlásený najviac na 3 zariadeniach; pri štvrtom si používateľ vyberie, ktoré odhlásiť.
- Katalóg s vyhľadávaním (text bez ohľadu na diakritiku, ročník, pravopisný jav, téma, dĺžka).
- Diktát na mieru: ročník, téma, jav, počet slov – alebo vlastný vložený text.
- Prehrávač: celá veta, potom po častiach; zopakovať časť, celú vetu, krok späť, pomalšie čítanie.
- Kontrola: text na linajkách, slová s precvičovaným javom podčiarknuté červenou, počet chýb do histórie.
- Profily detí a história pre každé dieťa.
- „Našiel som chybu“ v prehrávači, pri kontrole aj v účte.
- Účet: balíček, zariadenia, hlas, stiahnutie vlastných údajov, vymazanie účtu.

**Správca** (`/admin`, pre e-maily uvedené v `app.admin_emails`)

1. **Nové texty** – dávka podľa zadania (ročníky × javy × počet, témy sa striedajú) s odhadom ceny.
2. **Kontrola textov** – čítanie, úprava, schválenie alebo zahodenie.
3. **Hlas a zverejnenie** – pre vybrané schválené texty sa vybraným hlasom nahrá zvuk; po vypočutí sa zverejnia.
4. **Zverejnený katalóg** – stiahnutie, ukážky zadarmo, dohranie ďalšieho hlasu.

Ďalej hlasy, hlásenia chýb, používatelia (kredity, diktáty na mieru vhodné do katalógu) a náklady
(skutočná spotreba Claude a ElevenLabs, marža balíčkov).

Kalkulácia nákladov a návrh balíčkov: [`docs/naklady-a-balicky.md`](docs/naklady-a-balicky.md).

## Nasadenie na zdieľaný hosting

1. **Závislosti.** Na počítači (alebo cez SSH na hostingu) spusti v priečinku projektu:

   ```bash
   composer install --no-dev --optimize-autoloader
   ```

   Vznikne priečinok `vendor/`. Bez SSH ho nahraj na hosting spolu s ostatnými súbormi.

2. **Súbory.** Nahraj celý projekt. Koreň webu nasmeruj na priečinok `public/`. Ak to hosting nedovolí,
   nahraj projekt priamo do koreňa webu – súbor `.htaccess` v koreni presmeruje všetko do `public/`
   a zvyšok projektu zneprístupní (vyžaduje Apache s `mod_rewrite`).

3. **Databáza.** Vytvor databázu s kódovaním `utf8mb4` a importuj `database/schema.sql` (napr. cez phpMyAdmin).

4. **Konfigurácia.** Skopíruj `config/config.local.example.php` ako `config/config.local.php` a vyplň:
   adresu webu, `app.secret` (dlhý náhodný reťazec), `app.admin_emails`, prístup k databáze, SMTP,
   kľúče Claude, ElevenLabs a Stripe, údaje prevádzkovateľa (`company`).

5. **Práva na zápis.** Priečinky `storage/audio` a `storage/logs` musia byť zapisovateľné pre PHP.

6. **HTTPS.** Zapni certifikát; aplikácia potom posiela cookies len cez šifrované spojenie.

7. **Prvé prihlásenie.** Otvor web, prihlás sa e-mailom z `app.admin_emails` a choď na `/admin`.
   Začni časťou **Hlasy** (pridaj slovenský hlas z účtu ElevenLabs), potom **Nové texty**.

8. **Cron (voliteľné).** Dávky v administrácii poháňa otvorená stránka. Aby dobehli aj po jej zatvorení,
   nastav raz za minútu:

   ```bash
   php /cesta/k/projektu/bin/worker.php
   ```

### Stripe

1. V Stripe vytvor produkty a ceny (Price): pre každý platený balíček mesačnú a ročnú opakovanú cenu,
   pre dokúpenie kreditov jednorazovú. Sumy majú zodpovedať `config/config.php` (kľúče `plans`, `packs`).
2. ID cien (`price_…`) zapíš do `config/config.local.php`.
3. Pridaj webhook na adresu `https://tvoj-web/stripe/webhook` s udalosťami `checkout.session.completed`,
   `customer.subscription.created`, `customer.subscription.updated`, `customer.subscription.deleted`.
   Jeho podpisový kľúč (`whsec_…`) zapíš do `stripe.webhook_secret`.
4. Zapni zákaznícky portál (Settings → Billing → Customer portal), aby si používatelia vedeli zmeniť
   kartu a zrušiť predplatné.

Kým nie je vyplnený `stripe.secret_key`, tlačidlá na platbu hlásia, že platby nie sú zapnuté.

### ElevenLabs a Claude

- **ElevenLabs:** kľúč s povolením Text to Speech a čítaním hlasov a modelov. Slovenský hlas si najprv
  pridaj do účtu z knižnice hlasov. Na komerčné použitie treba platený plán.
- **Claude:** kľúč z Claude Console (platform.claude.com) s kreditom. Pri odmietnutí požiadavky
  z bezpečnostných dôvodov API samo skúsi záložný model (`fallbacks: "default"`).

## Lokálny vývoj

```bash
composer install
```

```bash
mysql -e "CREATE DATABASE diktaty CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
```

```bash
mysql diktaty < database/schema.sql
```

V `config/config.local.php` nastav `mail.driver` na `log` (kódy sa zapisujú do `storage/logs/mail.log`)
a `anthropic.driver` aj `elevenlabs.driver` na `fake` – texty a zvuk sa potom napodobnia bez kľúčov
a bez nákladov. Potom:

```bash
php -S 127.0.0.1:8080 -t public
```

## Štruktúra

```
public/              koreň webu: index.php (všetky adresy), assets/ (CSS, JS, písmo, ikony)
app/Core/            router, databáza, šablóny, cookies, ochrana formulárov, e-maily
app/Domain/          učivo (ročníky, témy, javy) a delenie textu na vety a časti
app/Services/        prihlasovanie, diktáty, hlas, generovanie, fronta úloh, platby, nároky, náklady
app/Controllers/     obsluha stránok; Admin/ je administrácia
app/Views/           šablóny; legal/ sú obchodné podmienky a ochrana osobných údajov
config/              config.php (predvolené hodnoty, balíčky, ceny), config.local.php (tajné údaje)
database/schema.sql  schéma databázy
storage/             nahrávky a logy (mimo webu)
bin/worker.php       voliteľný cron pre frontu úloh
docs/                kalkulácia nákladov a balíčkov
```

Balíčky a limity sa menia v `config/config.php`, učivo v `app/Domain/Taxonomy.php`, zadanie pre model
v `app/Services/Generator.php`.

## Bezpečnosť a údaje

- Kľúče služieb sú len na serveri; prehliadač ich nikdy nevidí.
- Prihlásenie drží cookie zariadenia (v databáze je len jej odtlačok). Aplikácia nepoužíva PHP sessions.
- Nahrávky sú mimo koreňa webu a podávajú sa len prihlásenému používateľovi s nárokom na daný diktát.
- Modelu a službe hlasu sa neposiela e-mail ani meno dieťaťa – len zadanie diktátu a jeho text.
- Používa sa len nevyhnutné cookies, bez analytiky a reklamy.

Právne texty v `app/Views/legal/` sú návrh. Pred spustením ich má prejsť právnik a treba v nich doplniť
údaje označené „doplniť“ (hosting, poskytovateľ e-mailov, údaje firmy v `config.local.php`).

Písmo Andika: SIL Open Font License (`public/assets/fonts/OFL.txt`).
