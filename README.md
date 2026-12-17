# RéuniSport — services Catalogue et Réservation

Application de réservation d'équipements sportifs pour une ligue régionale.
Elle est découpée en **microservices** : chaque service est un petit programme PHP dans son conteneur Docker, avec sa propre base MySQL.

Ce dépôt contient deux services :

| Service | Rôle | Base |
|---|---|---|
| `catalogue_api/` | La liste des équipements (gymnases, terrains, minibus...) | `catalogue` |
| `reservation_api/` | Les réservations d'équipements et leurs règles de gestion | `reservation` |

Les autres parties du projet (service d'authentification `auth_api`, gateway Nginx, page web, `docker-compose.yml`) sont développées par un autre membre de l'équipe.

## Comment ça marche

```
Navigateur ──► gateway ──► catalogue-service     ──► catalogue-db
                      └─► reservation-service    ──► reservation-db
                                  └──► catalogue-service (pour vérifier l'équipement)
```

- Chaque service a **sa propre base MySQL**. Un service ne lit jamais la base d'un autre : `reservation-service` interroge le catalogue **par HTTP** (cURL, fichier `reservation_api/src/catalogue.php`).
- La connexion est gérée par `auth-service`, qui donne un **jeton JWT** valable 1 heure. Nos deux services ne créent pas de jetons : ils les **vérifient** (signature, date d'expiration `exp`, rôle) avec la même clé secrète `JWT_SECRET`.
- Le rôle est `club` ou `admin`.

## Structure

```
catalogue_api/
├── Dockerfile
├── bdd/catalogue.sql         # table equipements + 5 équipements de test
└── src/
    ├── .htaccess             # envoie toutes les adresses vers index.php
    ├── index.php             # le routeur : choisit la fonction selon l'adresse
    ├── config.php            # connexion à la base (getPdo)
    ├── outils.php            # reponse(), erreur(), corpsJson()
    ├── jeton.php             # lireJeton(), verifierAcces()
    ├── equipement.php        # validation des champs, trouverEquipement()
    └── routes/               # une route = un fichier
        ├── lister.php  voir.php  ajouter.php  modifier.php

reservation_api/
├── Dockerfile
├── bdd/reservation.sql       # table reservations
├── tests/test_rules.php      # tests unitaires des règles RG1 à RG4
└── src/
    ├── .htaccess
    ├── index.php             # le routeur
    ├── config.php  outils.php  jeton.php
    ├── rules.php             # les règles de gestion (fonctions pures)
    ├── catalogue.php         # appel HTTP vers le catalogue-service
    ├── reservation.php       # outils pour les réservations (créneau libre...)
    └── routes/
        ├── reserver.php  mes.php  toutes.php  annuler.php
```

> Le fichier `.htaccess` est **indispensable** : il transmet l'en-tête `Authorization` à PHP, bloque l'accès direct aux fichiers internes (`config.php`, `jeton.php`, `routes/`...) et envoie toutes les requêtes vers `index.php`.

## Variables d'environnement

Fournies par le `docker-compose.yml` (jamais écrites dans le code) :

| Variable | Utilisée par | Rôle |
|---|---|---|
| `JWT_SECRET` | les deux services | clé qui vérifie la signature des jetons (identique dans tous les services) |
| `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` | les deux services | connexion à MySQL |
| `CATALOGUE_URL` | réservation | adresse du catalogue, par le **nom du conteneur** (ex. `http://catalogue-service`) |

## Les routes

🔒 = demande l'en-tête `Authorization: Bearer <jeton>`. Les corps sont en JSON.

### Catalogue

| Méthode et route | Qui | Corps / réponse |
|---|---|---|
| `GET /api/equipements` | tous | liste des équipements **actifs** |
| `GET /api/equipements/{id}` | tous | un équipement (avec `actif`) ; 404 si inconnu |
| `POST /api/equipements` 🔒 | admin | `{nom, type, lieu, capacite}` → 201 |
| `PUT /api/equipements/{id}` 🔒 | admin | champs à changer, ex. `{"actif": false}` pour désactiver |

### Réservation

| Méthode et route | Qui | Corps / réponse |
|---|---|---|
| `POST /api/reservations` 🔒 | club | `{equipement_id, date, heure_debut, heure_fin}` → 201 |
| `GET /api/reservations/mes` 🔒 | club | les réservations du club connecté |
| `GET /api/reservations?equipement=&date=` 🔒 | admin | toutes les réservations, filtrables |
| `DELETE /api/reservations/{id}` 🔒 | club | 204 ; 409 si moins de 48 h ; 404 si ce n'est pas la sienne |

Exemple (date au format `AAAA-MM-JJ`, heures au format `HH:MM`) :

```json
POST /api/reservations
{ "equipement_id": 1, "date": "2026-12-30", "heure_debut": "09:00", "heure_fin": "12:00" }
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
| 503 | catalogue-service indisponible |

## Les règles de gestion

| Règle | Description | Où |
|---|---|---|
| RG1 | Pas de chevauchement de créneaux sur un même équipement | `rules.php` : `chevauche()`, utilisée dans `routes/reserver.php` |
| RG2 | Durée de 1 h à 8 h, entre 7 h et 22 h | `rules.php` : `verifierCreneau()` |
| RG3 | Pas de réservation dans le passé, ni à plus de 60 jours | `rules.php` : `verifierCreneau()` |
| RG4 | Annulation possible seulement si la réservation commence dans plus de 48 h | `rules.php` : `annulationPossible()` |
| RG5 | Un équipement désactivé ne se liste pas et ne se réserve pas | `routes/lister.php` et `routes/reserver.php` |
| RG6 | Un club ne voit que ses propres réservations | `routes/mes.php` : filtre avec l'id du club présent dans le jeton |

Dans `routes/reserver.php`, les contrôles se font dans cet ordre : champs reçus → RG2 → RG3 → RG5 (appel au catalogue) → RG1.

## Base de données

- Les tables sont décrites dans `bdd/*.sql`. Au **premier démarrage**, le conteneur MySQL exécute ces fichiers (tables + données de test).
- Si on modifie un `.sql`, il n'est relu que sur une base **vide** : `docker compose down -v` puis `docker compose up --build`.
- Il n'y a aucun lien entre les tables de deux bases : `reservations.equipement_id` est juste un numéro.

## Sécurité

- **JWT** : signature et expiration (`exp`) vérifiées dans `lireJeton()`, rôle vérifié dans `verifierAcces()` (401 sans jeton valide, 403 si le rôle ne convient pas).
- **Requêtes SQL préparées** (`prepare` et `?`) partout : pas d'injection SQL.
- **Entrées validées** : type, longueur et format de chaque champ reçu.
- **Aucun secret dans le code** : clé JWT et mot de passe MySQL viennent des variables d'environnement.
- **Erreurs internes** : le détail va dans les logs, le client reçoit seulement « Erreur interne du serveur ».

## Tests

Tests unitaires des règles RG1 à RG4 (fonctions sans base de données ni HTTP), l'application étant lancée :

```bash
docker compose exec reservation-service php /var/www/tests/test_rules.php
```

Simuler une panne du catalogue (la réservation doit répondre 503) :

```bash
docker compose stop catalogue-service
docker compose start catalogue-service
```
