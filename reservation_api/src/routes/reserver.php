<?php
// ============================================================
//  POST /api/reservations : réserver un équipement (club seulement)
//  Reçoit {equipement_id, date, heure_debut, heure_fin}
//  Les règles sont vérifiées dans cet ordre : champs, RG2, RG3, RG5, RG1.
// ============================================================

function reserver($pdo) {
    $utilisateur = verifierAcces('club');

    // 1. Les champs reçus sont-ils bien là, avec le bon type ?
    $donnees = corpsJson();
    verifierDemande($donnees);
    $equipementId = $donnees['equipement_id'];
    $date = $donnees['date'];
    $debut = $donnees['heure_debut'];
    $fin = $donnees['heure_fin'];

    // 2. RG2 (durée, horaires) et RG3 (pas dans le passé, pas à plus de 60 jours)
    $message = verifierCreneau($date, $debut, $fin, time());
    if ($message !== null) {
        erreur(400, $message);
    }

    // 3. RG5 : l'équipement doit exister ET être actif (on demande au catalogue-service)
    $equipement = equipementDuCatalogue($equipementId);
    if (!$equipement['actif']) {
        erreur(404, 'Cet équipement est désactivé');
    }

    // 4. RG1 : le créneau ne doit pas chevaucher une autre réservation
    if (!creneauLibre($pdo, $equipementId, $date, $debut, $fin)) {
        erreur(409, 'Créneau déjà réservé');
    }

    // 5. Tout est bon : on enregistre
    $req = $pdo->prepare("INSERT INTO reservations (equipement_id, club_id, club_nom, date_reservation, heure_debut, heure_fin)
                          VALUES (?, ?, ?, ?, ?, ?)");
    $req->execute([$equipementId, $utilisateur['id'], $utilisateur['nom_club'], $date, $debut, $fin]);
    reponse(201, [
        'id'            => (int) $pdo->lastInsertId(),
        'equipement_id' => $equipementId,
        'club_id'       => $utilisateur['id'],
        'club_nom'      => $utilisateur['nom_club'],
        'date'          => $date,
        'heure_debut'   => $debut,
        'heure_fin'     => $fin,
    ]);
}

// Vérifie que les 4 champs sont là : equipement_id est un nombre, les autres du texte.
function verifierDemande($donnees) {
    $equipementId = $donnees['equipement_id'] ?? null;
    $date = $donnees['date'] ?? null;
    $debut = $donnees['heure_debut'] ?? null;
    $fin = $donnees['heure_fin'] ?? null;
    if (!is_int($equipementId) || !is_string($date) || !is_string($debut) || !is_string($fin)) {
        erreur(400, 'equipement_id, date (AAAA-MM-JJ), heure_debut et heure_fin (HH:MM) sont obligatoires');
    }
}
