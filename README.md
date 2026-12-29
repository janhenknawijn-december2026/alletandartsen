# alletandartsen.nl

Publieke site: alle tandartspraktijken in Nederland op afstand, met beoordelingen via Zorgscore.

## Mappen

- `www/` gaat 1 op 1 naar de map `www` op de TransIP-hosting (Webhosting Core, PHP 8).
  - `index.html` de zoekpagina. Die laadt `data.php`, dat de gegevens van Zorgscore met de aanpassingen uit de backoffice samenvoegt.
  - `beheer-data/zorgscore.json` en `beheer-data/rapport.json` komen uit de wekelijkse update (niet direct op te vragen).
  - `beheer-data/kernwoorden.json`: kernwoorden per praktijk (op uuid), overgenomen van deslaaptandartsen.nl en, voor Lieve Tandartsen, van hun specialismes op Zorgscore. De wekelijkse update raakt dit bestand niet. Een keuze in de backoffice gaat voor.
  - `beheer-data/profielen.json`: foto, voorstelling, telefoon en paginanaam per Lieve Tandarts (op uuid). De wekelijkse update raakt dit bestand niet; een keuze in de backoffice gaat voor.
  - `tandarts/`: eigen, vindbare pagina per Lieve Tandarts (`pagina.php`) en het overzicht (`index.php`). `plaats.php` maakt een pagina per plaats (`/tandarts/<plaats>/`) en `plaatsen.php` het overzicht (`/tandarts/plaatsen/`), rechtstreeks uit de gegevens van de zoekpagina; na de wekelijkse update kloppen ze vanzelf. `praktijk.php` maakt een pagina voor de andere praktijken; alleen die met een website en minstens 50 reviews (`MIN_REVIEWS`), of met kernwoorden, krijgen er links naartoe en staan in de sitemap. Namen als Den Haag en Den Bosch staan in `plaatsen-gedeeld.php`. `sitemap.php` levert `sitemap.xml`. De foto's staan in `media/praktijken/`.
  - `beheer/` de backoffice (PHP 8.1+, MySQL). Eerste keer: `beheer/setup.php` voor wachtwoord en tweestapscode.
  - `aanmelden.php` het aanmeldformulier voor praktijken.
  - `uploads/` foto's van praktijken (staan alleen op de server, niet in git).
  - `over.html`, `privacy.html`, `404.html`, `.htaccess` (https, geen www, cache, beveiligingsheaders).
  - `fonts/` Nunito, zelf gehost zodat er niets naar Google gaat.
- `.github/workflows/deploy.yml` zet `www/` na elke push naar `main` online via SFTP.

## Online zetten instellen

In GitHub onder Settings > Secrets and variables > Actions:

- `SSH_HOST` en `SSH_USER`: uit het TransIP-controlepaneel, Website > SFTP/SSH.
- `SSH_PRIVATE_KEY`: de privésleutel van een ED25519-sleutelpaar. De publieke sleutel staat in TransIP bij SFTP/SSH > Sleutel toevoegen.

Voor de backoffice komen daar nog bij: `DB_NAME`, `DB_USER`, `DB_PASS` (en zo nodig `DB_HOST`, standaard localhost), `SETUP_KEY` (eenmalige code voor setup.php) en eventueel `NOTIFY_EMAIL` voor een mail bij nieuwe aanmeldingen. De workflow maakt daarmee `private/config.php` naast de map `www`.

## Wekelijkse update

Het updatescript schrijft `www/beheer-data/zorgscore.json` en `www/beheer-data/rapport.json`, en commit die naar `main`. De workflow zet ze online; de site bouwt `data.json` daarna vanzelf opnieuw op.

## Lokaal testen

```
echo "<?php return ['dsn'=>'sqlite:/tmp/atb.sqlite','setup_key'=>'test','force_secure_cookie'=>false];" > /tmp/atb-config.php
ATB_CONFIG=/tmp/atb-config.php php -S 127.0.0.1:8000 -t www
```

De rest van `www/` op de server worden overschreven; bestanden die niet in `www/` staan, worden verwijderd.
