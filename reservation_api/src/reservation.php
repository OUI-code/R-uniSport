<?php
// ============================================================
//  reservation.php : les outils pour travailler avec les réservations
// ============================================================

// Les colonnes qu'on renvoie. "AS date" : dans le JSON on veut "date" (la colonne s'appelle date_reservation).
// TIME_FORMAT : transforme 09:00:00 en 09:00.
const COLONNES = "id, equipement_id, club_id, club_nom, date_reservation AS date,
                  TIME_FORMAT(heure_debut, '%H:%i') AS heure_debut, TIME_FORMAT(heure_fin, '%H:%i') AS heure_fin";

// RG1 : renvoie true si le créneau est libre, false s'il chevauche une réservation existante.
// $debut et $fin sont des textes comme "09:00".
function creneauLibre($pdo, $equipementId, $date, $debut, $fin) {
    // On récupère les réservations déjà faites ce jour-là pour cet équipement
    $req = $pdo->prepare("SELECT TIME_FORMAT(heure_debut, '%H:%i') AS heure_debut, TIME_FORMAT(heure_fin, '%H:%i') AS heure_fin
                          FROM reservations WHERE equipement_id = ? AND date_reservation = ?");
    $req->execute([$equipementId, $date]);

    // Et on compare notre créneau avec chacune d'elles
    foreach ($req->fetchAll() as $autre) {
        if (chevauche(enMinutes($debut), enMinutes($fin), enMinutes($autre['heure_debut']), enMinutes($autre['heure_fin']))) {
            return false;
        }
    }
    return true;
}
