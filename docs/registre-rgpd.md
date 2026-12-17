# Registre des traitements — RéuniSport

> **Document de travail à valider par le responsable du traitement.**  
> Version : 1.0 — Date : 17 décembre 2026  

## 1. Responsable du traitement

- **Organisme responsable : GT64 association.
- **Adresse : la rue pas loin vers les SISR.
- **Contact pour les demandes RGPD : lucas.lbruno2007@gmail.com.
- **DPO :** le délégué à la protection des données a été désigné et c'est romain.

Ne pas publier ce document avec des coordonnées personnelles non autorisées.

## 2. Traitement : gestion des comptes et authentification

| Rubrique | Description |
|---|---|
| Finalité | Créer et gérer les comptes des responsables de club et administrateurs ; authentifier les utilisateurs ; appliquer les rôles et protéger l'accès au service. |
| Personnes concernées | Responsables de club et administrateurs disposant d'un compte. |
| Données traitées observées | Identifiant (`compte.nomUtilisateur`), nom du club (`compte.clubNom`), rôle (`compte.role`), identifiant technique (`compte.id`), empreinte du mot de passe (`compte.hashMotDePasse`). |
| Données non conservées en clair | Le mot de passe est vérifié avec `password_verify()` ; seule son empreinte est enregistrée dans la table `compte`. |
| Source | Données saisies lors de la création du compte par l'administrateur (procédure de création à compléter dans l'application). |
| Destinataires / accès | Service d'authentification ; administrateurs habilités selon leurs fonctions. Les autres services reçoivent les informations nécessaires via le jeton JWT. |
| Base légale envisagée | À déterminer et documenter par le responsable du traitement. Selon le contexte, l'exécution du service demandé ou l'intérêt légitime de gestion des accès peuvent être pertinents ; ne pas retenir une base sans validation. |
| Durée de conservation | À définir. Prévoir une durée liée à la durée d'activation du compte puis une suppression ou anonymisation après départ du club, sauf obligation justifiée de conservation. |
| Mesures de sécurité observées | Mot de passe haché ; requêtes SQL préparées ; rôles `admin` / `club` ; JWT avec expiration ; secret fourni par variable d'environnement. |
| Transferts hors EEE | À vérifier selon l'hébergement, les services tiers et les journaux d'infrastructure. |

## 3. Traitement : journalisation des connexions

| Rubrique | Description |
|---|---|
| Finalité | Détecter et analyser les tentatives de connexion et contribuer à la sécurité des comptes. |
| Personnes concernées | Utilisateurs qui tentent de se connecter, y compris les tentatives échouées. |
| Données traitées observées | Date/heure (`compteJournal.date`), identifiant saisi (`identifiant`), adresse IP (`ip`), résultat (`reussite` ou `echec`). |
| Mot de passe | Le schéma et le code de journalisation ne prévoient pas de stocker le mot de passe. |
| Base légale envisagée | Intérêt légitime à sécuriser le service, à confirmer et à mettre en balance par le responsable du traitement. |
| Durée de conservation | 2 ans de conservation, selon le besoin de sécurité ; prévoir une purge automatique à échéance. |
| Accès | Personnes chargées de l'administration et de la sécurité, selon habilitation. |
| Mesures de sécurité observées | Journalisation sans mot de passe ; IP limitée à 40 caractères ; accès à la base réservé au service. |

## 4. Traitement : gestion du catalogue des équipements

Le catalogue contient actuellement les champs `id`, `nom`, `type`, `lieu`, `capacite` et `actif` dans la table `equipements`.

Ces champs décrivent des équipements et des lieux, et ne sont pas en eux-mêmes des données personnelles dans le schéma observé. L'accès aux fonctions de création et de modification est réservé au rôle administrateur. Réévaluer cette qualification si des champs identifiant une personne sont ajoutés.

## 5. Traitement : gestion des réservations

| Rubrique | Description |
|---|---|
| Finalité | Enregistrer, consulter et gérer les réservations d'équipements sportifs. |
| Personnes concernées | Responsables de club utilisant le service. |
| Données traitées observées | Identifiant de réservation (`id`), équipement (`equipement_id`), identifiant du club / compte (`club_id`), nom du club (`club_nom`), date (`date_reservation`), heures (`heure_debut`, `heure_fin`), date de création (`created_at`). |
| Données potentiellement personnelles | L'identifiant de compte peut être rattaché à un responsable ; le nom du club peut indirectement identifier une personne dans un petit groupe. Le schéma ne contient pas de nom/prénom ni d'e-mail du responsable. |
| Base légale envisagée | À déterminer par le responsable du traitement, par exemple exécution du service de réservation demandé ; à valider au regard de la relation entre la ligue et les clubs. |
| Destinataires / accès | Service de réservation ; le club connecté ne doit accéder qu'à ses propres réservations ; administrateurs habilités peuvent consulter l'ensemble. |
| Durée de conservation | À définir selon les besoins de gestion, de contestation et les obligations applicables. Prévoir une règle distincte pour les réservations anciennes et une purge/anonymisation. |
| Mesures de sécurité observées | Contrôle du rôle et du club associé au jeton ; requêtes préparées ; bases séparées ; communication entre services via API. |

## 6. Catégories de destinataires et sous-traitants

À compléter avec les prestataires réels :
- Hébergeur de l'application et des bases de données : *romain.
- Prestataire de sauvegarde : romain.
- Aucun prestataire ne doit être ajouté à cette liste sans vérifier les flux réels.

Vérifier les contrats de sous-traitance (article 28 RGPD), les lieux d'hébergement et les éventuels transferts hors EEE.

## 7. Droits des personnes et procédure

Prévoir un canal de contact clairement communiqué permettant de demander :
- l'accès aux données ;
- la rectification ;
- l'effacement, lorsque le droit s'applique ;
- la limitation du traitement ;
- l'opposition, lorsque le droit s'applique ;
- la portabilité, si les conditions légales sont réunies ;
- une réclamation auprès de la CNIL.

Vérifier l'identité du demandeur de façon proportionnée, enregistrer la date de réception et la réponse, et répondre dans le délai légal applicable (en principe un mois, avec prolongation possible dans les cas prévus par le RGPD).

Le projet ne comporte pas actuellement de fonctionnalité automatisée complète pour traiter ces demandes : elles doivent être prises en charge par une procédure organisationnelle sécurisée.

## 8. Mesures et actions restant à mettre en place

- [ ] Nommer formellement le responsable du traitement et renseigner son contact.
- [ ] Déterminer et justifier la base légale de chaque traitement.
- [ ] Fixer les durées de conservation des comptes, réservations et journaux.
- [ ] Mettre en place une purge automatique ou une procédure documentée de suppression/anonymisation.
- [ ] Rédiger et publier une notice d'information accessible depuis `login.php` et depuis l'application.
- [ ] Définir une procédure de traitement des demandes de droits.
- [ ] Vérifier les sauvegardes, les accès administrateurs, les sous-traitants et les lieux d'hébergement.
- [ ] Documenter la gestion des violations de données et la procédure de notification.
- [ ] Vérifier si une analyse d'impact (AIPD) est nécessaire ; elle n'est pas automatiquement obligatoire pour ce projet.
- [ ] Faire valider le registre par le responsable du traitement / DPO, s'il existe.

## 9. Références dans le code examiné

- `auth_api/bdd/auth_db.sql` : tables `compte` et `compteJournal`.
- `auth_api/src/login.php` : vérification du mot de passe et journalisation.
- `catalogue_api/bdd/catalogue.sql` : table `equipements`.
- `reservation_api/bdd/reservation.sql` : table `reservations`.
- `reservation_api/src/routes/mes.php` et `toutes.php` : consultation des réservations.

**Limite :** ce registre décrit les champs et mécanismes visibles dans l'archive examinée. Il ne prouve pas à lui seul la conformité de l'hébergement, des sauvegardes, des journaux Docker, des pratiques de l'équipe ou des durées réellement appliquées.
