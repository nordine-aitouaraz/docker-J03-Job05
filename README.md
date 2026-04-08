# Tic Tac Toe — Docker & Volumes

> **Jour 3 — Job-05** | Hébergement d'un jeu Morpion avec Docker et persistance des résultats via un volume nommé.

---

## Sommaire

1. [Structure du projet](#1-structure-du-projet)
2. [Les fichiers de l'application](#2-les-fichiers-de-lapplication)
3. [Le Dockerfile](#3-le-dockerfile)
4. [Construction de l'image Docker](#4-construction-de-limage-docker)
5. [Création du volume nommé](#5-création-du-volume-nommé)
6. [Lancement du conteneur](#6-lancement-du-conteneur)
7. [Vérification du conteneur et du volume](#7-vérification-du-conteneur-et-du-volume)
8. [Le jeu en action](#8-le-jeu-en-action)
9. [Contenu du fichier results.json](#9-contenu-du-fichier-resultsjson)
10. [Arrêt du conteneur — persistance des données](#10-arrêt-du-conteneur--persistance-des-données)
11. [Commandes de référence](#11-commandes-de-référence)

---

## 1. Structure du projet

```
docker-J03-Job05/
├── Dockerfile          # Instructions de construction de l'image
├── index.html          # Interface du jeu Tic Tac Toe
├── save.php            # Script PHP de sauvegarde des résultats
├── results.json        # Fichier JSON des résultats (persisté dans le volume)
├── images/             # Captures d'écran pour ce README
└── README.md           # Ce fichier
```

---

## 2. Les fichiers de l'application

### `index.html`
Page web du jeu Morpion. Interface 2 joueurs avec détection de victoire/match nul et sauvegarde automatique des résultats après chaque partie via un appel `fetch()` vers `data/save.php`.

### `save.php`
Script PHP qui reçoit le résultat d'une partie en JSON (méthode POST), lit `results.json`, ajoute l'entrée, et réécrit le fichier. Il est stocké dans le **volume** pour persister entre les redémarrages.

### `results.json`
Tableau JSON initialement vide `[]`. Chaque partie terminée y ajoute une entrée `{ id, winner, moves, date }`.

---

## 3. Le Dockerfile

```dockerfile
# Image de base : PHP avec Apache (nécessaire pour exécuter save.php)
FROM php:8.2-apache

# Exposer le port 80 (port interne du conteneur)
EXPOSE 80

# Copier le fichier du jeu dans le répertoire web d'Apache
COPY index.html /var/www/html/

# Créer le dossier data et y copier save.php + results.json
RUN mkdir -p /var/www/html/data

COPY save.php     /var/www/html/data/
COPY results.json /var/www/html/data/

# Donner les droits en écriture à Apache sur le dossier data
RUN chown -R www-data:www-data /var/www/html/data \
    && chmod -R 775 /var/www/html/data
```

**Explications ligne par ligne :**

| Instruction | Rôle |
|-------------|------|
| `FROM php:8.2-apache` | Image de base avec Apache et PHP intégrés. PHP est requis pour exécuter `save.php`. Apache joue le rôle de serveur web |
| `EXPOSE 80` | Déclare le port interne 80 du conteneur |
| `COPY index.html` | Copie le jeu dans le répertoire web `/var/www/html/` |
| `RUN mkdir -p /var/www/html/data` | Crée le sous-dossier `data/` |
| `COPY save.php / results.json` | Copie ces fichiers dans `/data/` — lors du premier montage du volume vide, Docker recopie le contenu de l'image dans le volume |
| `chown / chmod` | Donne les droits d'écriture à Apache pour pouvoir écrire dans `results.json` |

---

## 4. Construction de l'image Docker

```bash
docker build -t tic-tac-toe .
```

| Option | Rôle |
|--------|------|
| `build` | Construit une image à partir du Dockerfile |
| `-t tic-tac-toe` | Nomme (tag) l'image `tic-tac-toe` |
| `.` | Chemin du contexte de build (dossier courant contenant le Dockerfile) |

![Construction de l'image Docker](images/01_docker_build.png)

*L'image est construite en 6 étapes correspondant aux instructions du Dockerfile. L'image de base `php:8.2-apache` est téléchargée depuis Docker Hub, puis les fichiers du projet y sont copiés.*

---

## 5. Création du volume nommé

```bash
docker volume create game-results
```

Le volume `game-results` est un espace de stockage **persistant** géré par Docker. Même si le conteneur est supprimé, les données du volume restent intactes.

### Vérifier la création du volume

```bash
# Lister tous les volumes
docker volume ls

# Inspecter le volume (mountpoint, driver, etc.)
docker volume inspect game-results
```

![Création et inspection du volume](images/02_volume_create.png)

*`docker volume ls` confirme la création du volume `game-results`. `docker volume inspect` révèle son emplacement physique sur l'hôte : `/var/lib/docker/volumes/game-results/_data`.*

### Vue dans Docker Desktop

L'onglet **Volumes** de Docker Desktop liste tous les volumes. On y voit `game-results` prêt à recevoir les données.

![Volume dans Docker Desktop](images/03_volume_desktop.png)

*Docker Desktop → onglet Volumes : le volume `game-results` est visible aux côtés du volume de la base de données MariaDB.*

---

## 6. Lancement du conteneur

```bash
docker run -d \
  -p 8081:80 \
  -v game-results:/var/www/html/data \
  --name tic-tac-toe-container \
  tic-tac-toe
```

| Option | Rôle |
|--------|------|
| `-d` | Mode **détaché** — le conteneur tourne en arrière-plan |
| `-p 8081:80` | Mappe le port **8081** de la machine hôte → port **80** du conteneur |
| `-v game-results:/var/www/html/data` | Monte le volume `game-results` sur le dossier `/data` du conteneur. À la 1ère exécution, Docker copie automatiquement le contenu existant (`save.php` et `results.json`) dans le volume |
| `--name tic-tac-toe-container` | Donne un nom identifiable au conteneur |
| `tic-tac-toe` | Nom de l'image à utiliser |

> **Note :** Le port 8080 était déjà utilisé par un autre conteneur (PhpMyAdmin). Le port 8081 est utilisé ici avec le même principe de mappage.

Le jeu est alors accessible sur : **http://localhost:8081**

![Lancement du conteneur et docker ps](images/04_docker_run.png)

*La commande `docker run` retourne l'ID complet du conteneur. `docker ps` confirme que le conteneur `tic-tac-toe-container` est en état `Up` et écoute sur le port 8081.*

---

## 7. Vérification du conteneur et du volume

### Lister les conteneurs actifs

```bash
docker ps
```

![Liste des conteneurs actifs](images/05_docker_ps.png)

*`docker ps` affiche tous les conteneurs en cours d'exécution avec leur ID, image, commande, durée, statut et ports.*

### Afficher le contenu du conteneur

```bash
# Lister les fichiers à la racine web
docker exec tic-tac-toe-container ls -la /var/www/html/

# Lister le contenu du dossier data (= contenu du volume)
docker exec tic-tac-toe-container ls -la /var/www/html/data/
```

![Contenu du conteneur](images/06_container_files.png)

*On voit `index.html` dans `/var/www/html/` et, dans le sous-dossier `data/` (monté depuis le volume), les fichiers `save.php` et `results.json` avec les permissions `775` données par le Dockerfile.*

**Dans Docker Desktop :** Onglet `Containers` → cliquer sur le conteneur → onglet `Files` pour naviguer dans le système de fichiers du conteneur.

### Afficher le contenu du volume

```bash
# Lancer un conteneur temporaire (alpine) qui monte le volume et liste son contenu
docker run --rm -v game-results:/data alpine ls -la /data/
```

![Contenu du volume](images/07_volume_content.png)

*On utilise un conteneur `alpine` temporaire (`--rm` = supprimé après usage) pour inspecter le volume sans démarrer le conteneur principal. On retrouve bien `save.php` et `results.json` dans le volume.*

**Dans Docker Desktop :** Onglet `Volumes` → `game-results` → onglet `Data` pour visualiser le contenu du volume.

---

## 8. Le jeu en action

Le jeu Tic Tac Toe est accessible sur **http://localhost:8081**.

- 2 joueurs (X et O) s'affrontent
- Le score est affiché en temps réel
- Après chaque partie (victoire ou match nul), le résultat est **automatiquement envoyé** à `data/save.php` qui l'enregistre dans `results.json`
- Un toast de confirmation indique que la sauvegarde a réussi

![Le jeu Tic Tac Toe en cours](images/08_game_screenshot.png)

*Le jeu s'affiche sur `localhost:8081` — servi par le conteneur Docker. L'interface montre les cartes des joueurs X et O avec leur score, le statut du tour en cours, et la grille 3×3.*

---

## 9. Contenu du fichier results.json

### Lire depuis le terminal

```bash
docker exec tic-tac-toe-container cat /var/www/html/data/results.json
```

### Lire depuis Docker Desktop

Onglet `Volumes` → `game-results` → onglet `Data` → cliquer sur `results.json`.

![Contenu de results.json](images/09_results_json.png)

*Après plusieurs parties, `results.json` contient l'historique complet avec : l'identifiant de partie, le gagnant (X, O ou draw), le nombre de coups, et la date/heure.*

Contenu réel après 6 parties :

```json
[
    {
        "id": 1,
        "winner": "draw",
        "moves": 9,
        "date": "2026-03-31 10:49:43"
    },
    {
        "id": 2,
        "winner": "X",
        "moves": 5,
        "date": "2026-03-31 10:53:00"
    },
    {
        "id": 3,
        "winner": "O",
        "moves": 7,
        "date": "2026-03-31 10:53:00"
    },
    {
        "id": 4,
        "winner": "draw",
        "moves": 9,
        "date": "2026-03-31 10:53:01"
    },
    {
        "id": 5,
        "winner": "X",
        "moves": 3,
        "date": "2026-03-31 10:53:01"
    },
    {
        "id": 6,
        "winner": "O",
        "moves": 6,
        "date": "2026-03-31 10:53:01"
    }
]
```

---

## 10. Arrêt du conteneur — persistance des données

```bash
docker stop tic-tac-toe-container
```

![Arrêt du conteneur](images/10_docker_stop.png)

*`docker stop` arrête le conteneur proprement. `docker ps` confirme qu'il n'est plus dans la liste des conteneurs actifs.*

### Preuve de persistance du volume

Même après l'arrêt du conteneur, les données sont conservées dans le volume `game-results`. On peut le vérifier :

```bash
# Le volume est intact même sans conteneur actif
docker run --rm -v game-results:/data alpine cat /data/results.json
```

Les 6 parties sont toujours présentes. Pour **relancer** le jeu :

```bash
docker start tic-tac-toe-container
```

---

## 11. Commandes de référence

| Objectif | Commande |
|----------|---------|
| Construire l'image | `docker build -t tic-tac-toe .` |
| Créer le volume | `docker volume create game-results` |
| Lister les volumes | `docker volume ls` |
| Inspecter le volume | `docker volume inspect game-results` |
| Lancer le conteneur | `docker run -d -p 8081:80 -v game-results:/var/www/html/data --name tic-tac-toe-container tic-tac-toe` |
| Vérifier les conteneurs | `docker ps` |
| Contenu du conteneur | `docker exec tic-tac-toe-container ls -la /var/www/html/data/` |
| Lire results.json | `docker exec tic-tac-toe-container cat /var/www/html/data/results.json` |
| Contenu du volume | `docker run --rm -v game-results:/data alpine ls -la /data/` |
| Arrêter le conteneur | `docker stop tic-tac-toe-container` |
| Relancer le conteneur | `docker start tic-tac-toe-container` |
| Supprimer le conteneur | `docker rm tic-tac-toe-container` |
| Images disponibles | `docker images` |

---

## Compétences démontrées

- **Créer une image Docker** à partir d'un Dockerfile multi-étapes
- **Monter un volume nommé** (`-v game-results:/path`) pour la persistance des données
- **Mapper les ports** (`-p 8081:80`) pour rendre un service accessible depuis l'hôte
- **Inspecter** le contenu d'un conteneur et d'un volume via le terminal et Docker Desktop
- **Vérifier la persistance** des données après arrêt du conteneur

---

*Projet réalisé dans le cadre de la formation Docker — Jour 3, Job-05.*
