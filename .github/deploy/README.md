# Automatisch live zetten

Na een merge naar `main` zet GitHub het thema op de website. Dit staat **uit** tot de variabele `DEPLOY_LIVE` op `on` staat. Alleen het thema gaat mee: pagina's, teksten, menu's en foto's uit WordPress niet.

## Eenmalig instellen

1. **Maak een sleutelpaar**, alleen voor dit doel en zonder wachtwoord:

   ```powershell
   ssh-keygen -t rsa -b 4096 -f "$HOME\.ssh\sportgala-deploy"
   ```

   Het bestand met `.pub` mag je delen. Het andere bestand is geheim en komt nooit in de code.
2. **Mijn Hostnet → Diensten → het pakket → SSH- en (S)FTP-toegang**: kies "SSH en (S)FTP", laat alle IP-adressen toe (GitHub gebruikt wisselende adressen) en voeg de inhoud van het `.pub`-bestand toe bij "Public keys". Hier staan ook de gebruikersnaam en de hostname.
3. **GitHub → Settings → Secrets and variables → Actions → Secrets**:

   | Naam | Inhoud |
   |---|---|
   | `DEPLOY_HOST` | hostname van Hostnet |
   | `DEPLOY_USER` | gebruikersnaam van Hostnet |
   | `DEPLOY_PATH` | volledig pad, eindigend op `/wp-content/themes/tilburgs-sportgala-theme` |
   | `DEPLOY_SSH_KEY` | inhoud van het geheime sleutelbestand |
   | `DEPLOY_HOST_KEY` | uitvoer van `ssh-keyscan <hostname>` |

4. **Proefdraaien**: Actions → Check and deploy → Run workflow → `test`. Dit verandert niets op de website en laat zien welke bestanden anders zijn. Staat er een bestand bij dat alleen op de website bestaat, zet het dan eerst in GitHub.
5. **Aanzetten**: maak onder Variables de variabele `DEPLOY_LIVE` met de waarde `on`. Uitzetten: verwijder de variabele.

## Goed om te weten

- Pas het thema niet meer rechtstreeks op de website aan: dat wordt bij de volgende merge vervangen.
- De vorige versie blijft op de server staan als `.tilburgs-sportgala-theme-previous`. Antwoordt de website na het wisselen niet goed, dan komt die versie vanzelf terug.
- Zelf terugdraaien: klik bij de pull request op **Revert** en merge die.

## Voor een andere website

Kopieer `.github/workflows/deploy.yml` en `.github/deploy/`, pas in `deploy.yml` de themamap, `SITE_URL` en `SITE_PAGES` aan en stel de secrets in voor die repository. De hosting moet SSH ondersteunen.
