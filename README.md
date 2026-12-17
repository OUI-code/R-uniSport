# RéuniSport — réservation d'équipements sportifs

Application web de la ligue sportive régionale **RéuniSport** : les responsables de club réservent des équipements (salles, terrains, minibus, sonorisation, chronomètres) et l'administrateur de la ligue gère le catalogue.

Elle est découpée en **microservices**, chacun dans son conteneur Docker et avec sa propre base MySQL. Tout se lance avec une seule commande.

## Prérequis

- Docker et Docker Compose
- Git

## Lancement

```bash
git clone https://github.com/OUI-code/R-uniSport.git
cd R-uniSport
cp .env.example .env        # puis ouvrir .env et remplacer les deux valeurs
docker compose up --build
```

Dans `.env` :

| Variable | Rôle |
|---|---|
| `JWT_SECRET` | clé qui signe et vérifie les jetons de connexion (la même pour tous les services) |
| `DB_PASS` | mot de passe des bases MySQL |

Le fichier `.env` n'est jamais envoyé sur GitHub (il est dans `.gitignore`). Seul `.env.example` est versionné.

Ensuite, ouvrir **http://localhost** (port 80, le seul port publié).

Pour tout arrêter : `docker compose down`. Les données sont conservées (volumes nommés). Pour repartir d'une base vide : `docker compose down -v`.

## Comptes de test

Comptes de **test uniquement**, créés au premier démarrage par `auth_api/bdd/auth_db.sql` (les mots de passe y sont stockés hachés, en bcrypt) :

| Identifiant | Rôle | Club | Mot de passe |
|---|---|---|---|
| `admin` | admin | — | `lucas974` |
| `club` | club | Club de Tennis | `romain974` |
| `club2` | club | Club de Natation | `hugo974` |

Le catalogue contient 5 équipements de test (Salle Hoarau, Terrain Bellepierre, Minibus 9 places, Sonorisation portable, Lot de 10 chronomètres).

## Architecture

```
Navigateur ──► gateway (Nginx, port 80)
                 ├─► front                 (page web, PHP/Apache)
                 ├─► auth-service          ──► auth-db
                 ├─► catalogue-service     ──► catalogue-db
                 └─► reservation-service   ──► reservation-db
                          └──► catalogue-service (HTTP, pour vérifier l'équipement)
```

8 conteneurs :

| Conteneur | Rôle | Exposé sur l'hôte |
|---|---|---|
| `gateway` | reverse proxy Nginx : envoie `/api/auth`, `/api/equipements`, `/api/reservations` vers le bon service, et le reste vers le front | oui, port 80 |
| `front` | interface web | non |
| `auth-service` | comptes, connexion, délivrance des jetons JWT | non |
| `catalogue-service` | gestion des équipements | non |
| `reservation-service` | réservations et règles RG1 à RG6 | non |
| `auth-db`, `catalogue-db`, `reservation-db` | une base MySQL 8 par service, sur un volume nommé | non |

Principes :
- Les services se parlent par leur **nom Docker** (`http://catalogue-service`), jamais par `localhost` ni par une adresse IP.
- Un service ne lit **jamais** la base d'un autre : `reservation-service` interroge le catalogue par son API (cURL).
- Si `catalogue-service` est arrêté, `reservation-service` répond **503** avec un message clair au lieu de planter.
- Chaque service vérifie lui-même la signature et l'expiration du JWT (clé `JWT_SECRET`) ainsi que le rôle.

## Structure du dépôt

```
R-uniSport/
├── docker-compose.yml
├── .env.example               # modèle des variables, sans valeurs réelles
├── .gitignore                 # contient .env
├── gateway/                   # Dockerfile + nginx.conf
├── front/                     # Dockerfile, index.php (catalogue), connexion.php, reunisport.css
├── auth_api/
│   ├── Dockerfile
│   ├── bdd/auth_db.sql        # tables compte et compteJournal + 3 comptes de test
│   └── src/                   # index.php (routeur), login.php, jeton.php, config.php, outils.php
├── catalogue_api/
│   ├── Dockerfile
│   ├── bdd/catalogue.sql      # table equipements + 5 équipements de test
│   └── src/                   # index.php (routeur), routes/, equipement.php, jeton.php, config.php, outils.php
├── reservation_api/
│   ├── Dockerfile
│   ├── bdd/reservation.sql    # table reservations
│   ├── tests/test_rules.php   # tests unitaires RG1 à RG4
│   └── src/                   # index.php (routeur), routes/, rules.php, catalogue.php, reservation.php, jeton.php, config.php, outils.php
└── docs/                      # registre RGPD, politique de confidentialité, procédure des droits
```

Dans chaque API, `index.php` ne fait qu'une chose : lire la méthode et l'adresse demandées, puis appeler la bonne fonction. Le fichier `.htaccess` est indispensable : il transmet l'en-tête `Authorization` à PHP, interdit l'accès direct aux fichiers internes et envoie toutes les requêtes vers `index.php`.

## Les routes

Toutes les réponses sont en JSON. 🔒 = demande l'en-tête `Authorization: Bearer <jeton>`.

### Authentification

| Méthode et route | Qui | Corps / réponse |
|---|---|---|
| `POST /api/auth/login` | public | `{nomUtilisateur, mdp}` → 200 `{message, clubNom, token}` ; 401 si identifiants faux |

Le jeton est valable **1 heure**. Il contient `id`, `nom_club`, `role` et `exp`.

### Catalogue

| Méthode et route | Qui | Corps / réponse |
|---|---|---|
| `GET /api/equipements` | public | liste des équipements **actifs** |
| `GET /api/equipements/{id}` | public | un équipement (avec `actif`) ; 404 si inconnu |
| `POST /api/equipements` 🔒 | admin | `{nom, type, lieu, capacite}` → 201 |
| `PUT /api/equipements/{id}` 🔒 | admin | champs à changer, ex. `{"actif": false}` pour désactiver |

### Réservations

| Méthode et route | Qui | Corps / réponse |
|---|---|---|
| `POST /api/reservations` 🔒 | club | `{equipement_id, date, heure_debut, heure_fin}` → 201 ; 409 si créneau occupé |
| `GET /api/reservations/mes` 🔒 | club | les réservations du club connecté |
| `GET /api/reservations?equipement=&date=` 🔒 | admin | toutes les réservations, filtrables |
| `DELETE /api/reservations/{id}` 🔒 | club | 204 ; 409 si moins de 48 h ; 404 si ce n'est pas la sienne |

Exemple (date au format `AAAA-MM-JJ`, heures au format `HH:MM`) :

```bash
# 1. se connecter
curl -X POST http://localhost/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"nomUtilisateur":"club","mdp":"<mot de passe>"}'

# 2. réserver (remplacer <jeton> par le token reçu)
curl -X POST http://localhost/api/reservations \
  -H "Authorization: Bearer <jeton>" -H "Content-Type: application/json" \
  -d '{"equipement_id":1,"date":"2026-12-30","heure_debut":"09:00","heure_fin":"12:00"}'
```

### Codes de réponse

| Code | Sens |
|---|---|
| 200 / 201 / 204 | lecture / création / suppression réussie |
| 400 | données invalides ou règle de gestion non respectée |
| 401 | pas de jeton, jeton faux ou expiré |
| 403 | rôle insuffisant |
| 404 | introuvable |
| 409 | conflit (créneau déjà pris, annulation trop tardive) |
| 503 | `catalogue-service` indisponible |

## Règles de gestion

| Règle | Description | Où dans le code |
|---|---|---|
| RG1 | Pas de chevauchement de créneaux sur un même équipement | `reservation_api/src/rules.php` : `chevauche()` ; `reservation.php` : `creneauLibre()` |
| RG2 | Durée de 1 h à 8 h, entre 7 h et 22 h | `rules.php` : `verifierCreneau()` |
| RG3 | Pas de réservation dans le passé, ni à plus de 60 jours | `rules.php` : `verifierCreneau()` |
| RG4 | Annulation possible seulement si la réservation commence dans plus de 48 h | `rules.php` : `annulationPossible()` |
| RG5 | Un équipement désactivé n'apparaît plus dans le catalogue et ne se réserve plus ; ses réservations passées sont conservées | `catalogue_api/src/routes/lister.php` et `reservation_api/src/routes/reserver.php` |
| RG6 | Un club ne voit et ne modifie que ses propres réservations | `routes/mes.php` et `routes/annuler.php` : filtre avec l'id du club présent dans le jeton |

Dans `reserver.php`, les contrôles se font dans cet ordre : champs reçus → RG2 → RG3 → RG5 (appel au catalogue) → RG1.

## Tests

Tests unitaires des règles RG1 à RG4 (fonctions pures, sans base de données ni HTTP). L'application doit être lancée :

```bash
docker compose exec reservation-service php /var/www/tests/test_rules.php
```

Simuler une panne du catalogue (la réservation doit répondre 503) :

```bash
docker compose stop catalogue-service
# appeler POST /api/reservations : réponse 503
docker compose start catalogue-service
```

## Sécurité

| Exigence | Mise en œuvre |
|---|---|
| S1 — mots de passe hachés | `password_hash` / `password_verify` (bcrypt) dans `auth_api` |
| S2 — aucun secret dans le code | `JWT_SECRET` et `DB_PASS` viennent du fichier `.env` (exclu de Git) ; `.env.example` fourni |
| S3 — un seul port publié | seule la gateway publie le port 80 ; aucune base n'est accessible depuis l'extérieur |
| S4 — JWT limité | durée de vie 1 h ; chaque service vérifie la signature, l'expiration et le rôle (401 / 403) |
| S5 — entrées validées | type, longueur et format vérifiés côté serveur ; requêtes SQL préparées (`prepare` et `?`) |
| S6 — échappement côté front | les données affichées passent par `htmlspecialchars` |
| S7 — journalisation des connexions | table `compteJournal` prévue (date, identifiant, IP, résultat) — *écriture dans `login.php` à compléter* |
| S8 — données personnelles limitées | voir `docs/registre-rgpd.md` |

Les erreurs internes vont dans les logs ; le client reçoit seulement « Erreur interne du serveur ».

## Conformité au cahier des charges

✅ fait · ⚠️ partiel · ❌ pas encore fait

### Fonctionnalités (partie 2.1)

| Code | Fonctionnalité | État | Remarque |
|---|---|---|---|
| F1 | Se connecter / se déconnecter | ⚠️ | connexion faite (`POST /api/auth/login`, page `connexion.php`) ; pas de bouton de déconnexion |
| F2 | Consulter le catalogue | ✅ | API publique + affichage dans le front |
| F3 | Ajouter, modifier, désactiver un équipement | ⚠️ | API faite (admin) ; pas d'écran admin dans le front |
| F4 | Réserver un créneau | ⚠️ | API faite (club) ; le formulaire du front n'est pas relié à l'API |
| F5 | Consulter et annuler ses réservations | ⚠️ | API faite (club) ; pas d'écran dans le front |
| F6 | Toutes les réservations, filtrées | ⚠️ | API faite (admin, filtres `equipement` et `date`) ; pas d'écran dans le front |
| F7 | Créer le compte d'un club | ❌ | route `POST /api/auth/users` à faire |
| F8 | Créneaux libres d'une journée (souhaitable) | ❌ | |
| F9 | Export CSV du mois (trinôme) | ❌ | |

### Règles de gestion (partie 2.2)

| Règle | État |
|---|---|
| RG1 — pas de chevauchement | ✅ |
| RG2 — durée 1 h à 8 h, entre 7 h et 22 h | ✅ |
| RG3 — pas de passé, pas à plus de 60 jours | ✅ |
| RG4 — annulation seulement à plus de 48 h | ✅ |
| RG5 — équipement désactivé non réservable, réservations conservées | ✅ |
| RG6 — un club ne voit que ses réservations | ✅ |

### Routes imposées (partie 3.3)

| Route | État |
|---|---|
| `POST /api/auth/login` | ✅ |
| `POST /api/auth/users` | ❌ |
| `GET /api/auth/me` | ❌ |
| `GET /api/equipements`, `GET /api/equipements/{id}` | ✅ |
| `POST /api/equipements`, `PUT /api/equipements/{id}` | ✅ |
| `POST /api/reservations`, `GET /api/reservations/mes` | ✅ |
| `GET /api/reservations?equipement=&date=`, `DELETE /api/reservations/{id}` | ✅ |

### Exigences techniques (partie 4.1)

| Code | Exigence | État | Où |
|---|---|---|---|
| T1 | Un Dockerfile et un dossier par service | ✅ | `auth_api/`, `catalogue_api/`, `reservation_api/`, `front/`, `gateway/` |
| T2 | Un seul `docker-compose.yml`, lancé par `docker compose up --build` | ✅ | racine |
| T3 | Données conservées après `down` puis `up` | ✅ | volumes nommés `auth-data`, `catalogue-data`, `reservation-data` |
| T4 | Jeu de test : 1 admin, 2 clubs, 5 équipements | ✅ | `auth_api/bdd/auth_db.sql`, `catalogue_api/bdd/catalogue.sql` |
| T5 | Communication par nom de service, jamais `localhost` | ✅ | `docker-compose.yml` (`CATALOGUE_URL`, `DB_HOST`) |
| T6 | Catalogue arrêté → 503 clair | ✅ | `reservation_api/src/catalogue.php` |
| T7 | Au moins 3 tests unitaires RG1 à RG3 | ✅ | `reservation_api/tests/test_rules.php` |
| T8 | Collection de requêtes (Postman, Bruno…) | ❌ | `docs/collection-tests.json` à créer |
| T9 | API documentée | ✅ | tableaux des routes de ce README |
| T10 | Historique Git régulier de chaque membre | ✅ | commits des deux membres du binôme |
| T11 | `GET /health` par service + healthcheck (souhaitable) | ❌ | seules les bases ont un healthcheck |

### Exigences de sécurité (partie 4.2)

| Code | Exigence | État | Remarque |
|---|---|---|---|
| S1 | Mots de passe hachés (bcrypt) | ✅ | `password_hash` / `password_verify` |
| S2 | Aucun secret dans le code, `.env` hors de Git, `.env.example` fourni | ✅ | |
| S3 | Seule la gateway publie un port | ✅ | port 80 |
| S4 | JWT à durée limitée, signature et rôle vérifiés (401 / 403) | ✅ | 1 h, vérifié dans chaque service |
| S5 | Entrées validées, SQL préparé | ✅ | |
| S6 | Front : données affichées échappées | ✅ | `htmlspecialchars` |
| S7 | Connexions réussies et échouées journalisées | ❌ | la table `compteJournal` existe, mais `login.php` n'y écrit pas encore |
| S8 | Données personnelles limitées + fiche de registre RGPD | ⚠️ | `docs/registre-rgpd.md` à finaliser |
| S9 | Blocage après 5 échecs en 15 min (souhaitable) | ❌ | |
| S10 | HTTPS sur la gateway (souhaitable) | ❌ | |

## Base de données

- Les tables sont décrites dans `*/bdd/*.sql`. Au **premier démarrage**, chaque conteneur MySQL exécute son fichier (tables + données de test).
- Un `.sql` modifié n'est relu que sur une base **vide** : `docker compose down -v` puis `docker compose up --build`.
- Aucun lien entre les tables de deux bases : `reservations.equipement_id` est juste un numéro.

## Documentation RGPD

- `docs/registre-rgpd.md` — registre des traitements
- `docs/politique-confidentialite.md` — politique de confidentialité
- `docs/procedure-droits-utilisateurs.md` — traitement des demandes d'accès, de rectification, d'effacement…

## Choix techniques

- **PHP natif + Apache** pour les trois services et le front : simple, peu de dépendances, facile à expliquer.
- **MySQL 8**, une base par service, sur volume nommé : les données survivent à `docker compose down`.
- **JWT HS256 écrit à la main** (`hash_hmac`) : le principe de la signature reste visible dans le code.
- **Nginx** comme gateway : un seul point d'entrée, les services ne sont pas exposés.
- **cURL** pour l'appel de la réservation vers le catalogue, avec un délai maximum de 3 secondes pour répondre 503 plutôt que de rester bloqué.

## Équipe

Projet réalisé en binôme dans le cadre du BTS SIO.
