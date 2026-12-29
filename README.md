# Badges
![Doc site](https://img.shields.io/website?down_color=red&down_message=offline&style=badge&up_color=green&up_message=online&url=https%3A%2F%2Fdoc.Altherneum.fr)
![MC site](https://img.shields.io/website?down_color=red&down_message=offline&style=badge&up_color=green&up_message=online&url=https%3A%2F%2Fmc.Altherneum.fr)  
![View](https://komarev.com/ghpvc/?username=Altherneum&color=red&label=%F0%9F%91%80)
![Discord](https://discordapp.com/api/guilds/1081921426333909072/widget.png)

![Commit week](https://img.shields.io/github/commit-activity/w/Altherneum/website?color=red)
![Commit month](https://img.shields.io/github/commit-activity/m/Altherneum/website?color=red)
![Commit year](https://img.shields.io/github/commit-activity/y/Altherneum/website?color=red)

![Creation date](https://img.shields.io/github/created-at/Altherneum/website?color=red)
![Commits](https://img.shields.io/github/commit-activity/t/Altherneum/website?color=red)

![Code size](https://img.shields.io/github/languages/code-size/Altherneum/website?color=red)
![Repo size](https://img.shields.io/github/repo-size/Altherneum/website?color=red)
![Files](https://img.shields.io/github/directory-file-count/Altherneum/website?color=red)

![Last commit](https://img.shields.io/github/last-commit/Altherneum/website?color=red)

![Action workflow](https://img.shields.io/github/actions/workflow/status/Altherneum/website/deploy.yml?color=red&label=deploy.yml)
![Action workflow](https://img.shields.io/github/actions/workflow/status/Altherneum/website/ci.yml?color=red&label=ci.yml)

![Repo stars](https://img.shields.io/github/stars/Altherneum/website?color=red&style=badge)
![Contributors](https://img.shields.io/github/contributors/Altherneum/website?color=red)
![Forks](https://img.shields.io/github/forks/Altherneum/website?color=red&style=badge)
![Watchers](https://img.shields.io/github/watchers/Altherneum/website?color=red&style=badge)

![Languages counter](https://img.shields.io/github/languages/count/Altherneum/website?color=red)
![Top language](https://img.shields.io/github/languages/top/Altherneum/website?color=red)

![Issues](https://img.shields.io/github/issues/Altherneum/website)
![Pull request](https://img.shields.io/github/issues-pr/Altherneum/website)

## Organisation
![.github discussions](https://img.shields.io/github/discussions/Altherneum/.github?color=red)
![Org followers](https://img.shields.io/github/followers/Altherneum?color=red&style=badge)
![Org sponsors](https://img.shields.io/github/sponsors/Altherneum?color=red)

# website
## Introduction
- Site web en HTML, CSS, PHP, SQL
- Site permettant de stocker différent contenus et apprendre la création de backend en PHP + SQL
## Cloner le repo
- `git clone https://github.com/lx78WyY0J5/website.git`
- Se déplacer dans le repo `cd website`
## Configurer le .env
- copier [./.env.exemple](/.env.exemple) vers [./.env](/.env)
  - `cp ./.env.exemple ./.env`
- `nano .env`
### .env inexistant
En cas de `.env` inexistant, le `.env.exemple` sera copié vers `.env`
## Installation et lancement
### Installation
[./install.sh](/install.sh)
```
chmod +x install.sh
install.sh
```
### Démarrage
[./start.sh](/start.sh)
```
chmod +x start.sh
start.sh
```
### Changer le mot de passe administrateur
- Se connecter `/login` (voire le `.env`)
  - `administrator`
  - `SuperUser123@World!`
- Aller sur `/password/update`
  - Changer le mot de passe
### Connexion avec Discord
- Variables `.env` :
  - `DISCORD_CLIENT_ID` : identifiant de l'application (portail développeur [Discord](https://discord.com/developers/applications))
  - `DISCORD_CLIENT_SECRET` : secret de l'application
  - `DISCORD_REDIRECT_URI` : doit être **identique** à l'URI déclarée sur le portail (ex : `https://doc.altherneum.fr/discord/callback`)
  - `ADMIN_DISCORD_USER_ID` : L'identifiant Discord de l'administrateur
- Lier votre compte Discord via `/discord/login`

## Tests automatiques
[./.github/workflows/ci.yml](/.github/workflows/ci.yml)

## Déploiement automatique
- [./.github/workflows/ci.yml](/.github/workflows/ci.yml) lance les tests de sécurité
- [./.github/workflows/deploy.yml](/.github/workflows/deploy.yml) appelle `https://doc.altherneum.fr/api/deploy` quand la CI réussit
  - `curl --fail-with-body` : la run échoue si l'API répond `>= 400`, le corps de la réponse reste dans les logs
- [./public/src/php/api/deploy.php](/public/src/php/api/deploy.php) :
  - vérifie que la dernière run `ci.yml` de `main` est terminée avec succès
  - `git fetch origin main` puis `git reset --hard origin/main` dans le dépôt monté
- Le dépôt monté doit appartenir à l'utilisateur `apache` du conteneur : `/api/deploy` tourne sous cet utilisateur
  - un `git pull` lancé en `root` dans le dépôt crée des objets que `apache` ne peut plus modifier
  - erreur associée : `insufficient permission for adding an object to repository database`
  - côté `docker-server`, `make php-site-src` exécute Git dans le conteneur en `apache` ; un `make restart-service SERVICE=php-site` remet les fichiers à `apache`

## Notification Discord des visites
- Variables `.env` :
  - `DISCORD_WEBHOOK_VISIT` : URL du webhook Discord (vide = désactivé)
- [./public/src/php/discord_hook.php](/public/src/php/discord_hook.php) envoie un message :
  - à chaque chargement de page HTML (`public/index.php`)
  - au premier envoi de données du visiteur (`/api/data`, `source=page_load`), avec l'empreinte (fingerprint)
- Les envois périodiques de `/api/data` sont ignorés pour respecter la limite Discord (~30 messages/minute)

## Listes média (musique, vidéo, films, liens)
- Les listes sont stockées en JSON dans [./public/src/data](/public/src/data) :
  - `music.json`, `video.json`, `films.json`, `links.json`
- Le rendu est fait côté serveur par [./public/src/php/media.php](/public/src/php/media.php)
  - Le code est réparti dans [./public/src/php/media/](/public/src/php/media/) (`data.php`, `categories.php`, `cards.php`, `automix.php`, `pages.php`, `search.php`)
- Réglages appliqués au rendu (cookies synchronisés depuis la page de réglages) :
  - `YoutubeShuffle` : mélanger ou non les cartes (`true` par défaut)
  - `IndividualsVids` : afficher les vidéos seules, ou uniquement les Auto Mix (`true` par défaut)
  - `PlayListVideoAmount` : nombre de vidéos par Auto Mix (`20` par défaut)
  - `YouTubeLoop` : boucler la lecture (`false` par défaut)
    - lecteur intégré et liens « ouvrir sur YouTube » sont mis à jour sans recharger la page
    - une vidéo seule n'est bouclée que si l'URL contient aussi `playlist=<videoID>` (règle YouTube)
    - les Shorts s'ouvrent sur `/shorts/<id>` (sans `/shorts/`, YouTube renvoie une 404)
- La recherche utilise `/api/search?q=` ([./public/src/php/api/search.php](/public/src/php/api/search.php))
### Rafraîchissement des médias
- [./public/src/php/media-refresh/media-refresh.php](/public/src/php/media-refresh/media-refresh.php) lance les scripts YouTube, films et liens
- [./public/src/php/media-refresh/media-refresh-youtube.php](/public/src/php/media-refresh/media-refresh-youtube.php) met à jour `music.json` et `video.json` (`title`, `thumbnail`, `status`, `checkedAt`)
  - `title` : titre renvoyé par YouTube (jamais `text`, qui est le titre maintenu à la main)
  - `thumbnail` : URL de la miniature YouTube
  - `status` : `400`, `401`, `403` ou `404` si la vidéo est indisponible (absent si elle fonctionne)
  - `checkedAt` : date du dernier contrôle, une entrée est revérifiée après 24 h
- [./public/src/php/media-refresh/media-refresh-movie.php](/public/src/php/media-refresh/media-refresh-movie.php) vérifie `films.json` (films, animes, séries, to-watch)
  - signale les `filmID` en double
  - télécharge les affiches manquantes dans `public/src/assets/image/film/<filmID>.jpg`
  - utilise l'API de suggestion IMDb (`https://v3.sg.media-imdb.com/suggestion/x/<FILM_IMDB_ID>.json`) sans clé
- [./public/src/php/media-refresh/media-refresh-links.php](/public/src/php/media-refresh/media-refresh-links.php) vérifie `links.json`
  - signale les URLs (`href`) en double
- Lancer manuellement :
  - `php public/src/php/media-refresh/media-refresh.php` : seulement les entrées de plus de 24 h et les affiches manquantes
  - `php public/src/php/media-refresh/media-refresh.php --force` : toutes les entrées et toutes les affiches
  - `php public/src/php/media-refresh/media-refresh.php --limit=10 --dry-run` : test sans écriture
- Cron installé par `install.sh` (toutes les heures) :
  - `0 * * * * cd <repo> && php public/src/php/media-refresh/media-refresh.php >> logs/media-refresh.log 2>&1`
- Webhook Discord (optionnel) : `DISCORD_WEBHOOK_MEDIA` dans `.env`
  - envoie un message si des `videoID` ou `filmID` sont en double ou si YouTube répond `400`
  - vide = notifications désactivées
  - le même jeu d'anomalies n'est notifié qu'une fois


## Comment le site marche
### Index.php
- [./public/index.php](/public/index.php)
### Pour créer une nouvelle page
- `./public/src/pages/<page_name>` Ce dossier contient les pages à afficher
  - Exemple l'URL `/admin/contact` sera dans le dossier `public/src/pages/admin/contact`
  - Ces dossiers auront plusieurs fichiers servant le CSS, HTML, JS, meta data, etc. Pensez à copier donc une autre page pour comprendre la logique
### Pour créer une nouvelle API
- `./public/src/php/api/` Ce dossier contient les fichiers PHP servant de route
### Accueil
- [./public/src/index/index.php](/public/src/index/index.php)
