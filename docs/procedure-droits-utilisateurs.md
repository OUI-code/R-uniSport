# Procédure de traitement des demandes relatives aux données personnelles

> Procédure interne à adapter et valider par le responsable du traitement.  
> Version : 1.0 — 17 décembre 2026

## 1. Objet

Décrire comment RéuniSport reçoit, vérifie, instruit et suit les demandes d'exercice des droits des personnes concernées.

## 2. Canal de réception

- Adresse de contact : GT64@association.com
- Adresse postale : la rue pas loin vers les SISR.
- Responsable du suivi : romain

Ne pas demander aux personnes d'envoyer leur mot de passe. Ne jamais demander une copie de pièce d'identité systématiquement ; ne la demander que si un doute raisonnable sur l'identité le justifie, avec des précautions adaptées.

## 3. Étapes de traitement

1. **Réceptionner la demande** et noter la date, le canal, le type de droit demandé et les coordonnées de réponse.
2. **Accuser réception** si utile et expliquer les prochaines étapes.
3. **Vérifier l'identité** de façon proportionnée, sans collecter davantage de données que nécessaire.
4. **Identifier les données concernées** dans les bases et systèmes pertinents :
   - `auth_db.compte` : identifiant, nom du club, rôle et empreinte du mot de passe ;
   - `auth_db.compteJournal` : date, identifiant saisi, IP et résultat ;
   - `reservation.reservations` : identifiants de réservation, équipement, club, date et horaires ;
   - sauvegardes et journaux d'infrastructure, selon les systèmes réellement exploités.
5. **Vérifier les obligations de conservation** et les éventuelles exceptions avant toute suppression.
6. **Effectuer l'action autorisée** : copie des données, correction, suppression/anonymisation ou limitation, selon le droit applicable.
7. **Tracer l'action** dans un suivi interne avec un minimum d'informations, sans recopier inutilement les données personnelles.
8. **Répondre à la personne** dans le délai légal applicable (en principe un mois à compter de la réception ; prolongation possible dans les conditions prévues par le RGPD, avec information de la personne).
9. **Clôturer et sécuriser** le dossier de demande selon une durée de conservation interne définie.

## 4. Points d'attention par type de demande

- **Accès :** fournir les données personnelles de la personne et les informations requises sur le traitement, en protégeant les données des autres personnes.
- **Rectification :** corriger les données inexactes dans les systèmes concernés et, si nécessaire, les systèmes destinataires.
- **Effacement :** vérifier qu'aucune obligation légale ou nécessité légitime ne justifie une conservation. Effacer ou anonymiser lorsque le droit s'applique.
- **Limitation :** restreindre temporairement les opérations concernées dans les cas prévus par le RGPD.
- **Opposition :** examiner les motifs et la base légale du traitement.
- **Portabilité :** vérifier que les conditions légales sont réunies avant de fournir les données dans un format structuré, couramment utilisé et lisible par machine.

## 5. Gestion des incidents de sécurité

Tout accès non autorisé, perte, divulgation ou altération de données doit être signalé immédiatement à lucas.lbruno2007@gmail.com. L'organisme évalue le risque pour les personnes et applique, si nécessaire, les obligations de notification à la CNIL dans les délais prévus par le RGPD (notamment 72 heures lorsque la notification est requise) et d'information des personnes en cas de risque élevé.

## 6. Registre interne des demandes

Conserver un suivi avec les champs minimaux suivants :
(c'est un exemple me frapper pas)
| Champ | Contenu |
|---|---|
| Référence | Numéro interne non signifiant |
| Date de réception | Date |
| Droit demandé | Accès, rectification, effacement, etc. |
| Identité vérifiée | Oui / non / vérification complémentaire |
| Responsable du dossier | Fonction ou personne habilitée |
| Échéance de réponse | Date calculée |
| Actions réalisées | Résumé sans données superflues |
| Date et mode de réponse | Date et canal |
| Statut | En cours / clôturé |

## 7. Limites actuelles de l'application

Le code examiné ne fournit pas encore d'écran dédié aux demandes RGPD, ni de mécanisme complet de rectification/effacement des comptes, ni de purge automatique documentée des journaux et réservations. Cette procédure doit donc être opérée par des personnes habilitées au moyen de procédures techniques contrôlées jusqu'à la mise en place de fonctions dédiées.
