# alletandartsen.nl

Publieke site: alle tandartspraktijken in Nederland op afstand, met beoordelingen via Zorgscore.

## Mappen

- `www/` gaat 1 op 1 naar de map `www` op de TransIP-hosting (Webhosting Core, PHP 8).
  - `index.html` de zoekpagina, `data.json` alle praktijken (wekelijks bijgewerkt).
  - `over.html`, `privacy.html`, `404.html`, `.htaccess` (https, geen www, cache, beveiligingsheaders).
  - `fonts/` Nunito, zelf gehost zodat er niets naar Google gaat.
- `.github/workflows/deploy.yml` zet `www/` na elke push naar `main` online via SFTP.

## Online zetten instellen

In GitHub onder Settings > Secrets and variables > Actions:

- `SSH_HOST` en `SSH_USER`: uit het TransIP-controlepaneel, Website > SFTP/SSH.
- `SSH_PRIVATE_KEY`: de privésleutel van een ED25519-sleutelpaar. De publieke sleutel staat in TransIP bij SFTP/SSH > Sleutel toevoegen.

`data.json` en de rest van `www/` op de server worden overschreven; bestanden die niet in `www/` staan, worden verwijderd.
