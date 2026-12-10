<?php
require_once 'config.php';
require_once 'outils.php';
require_once 'rules.php';

$pdo = getPdo();

// Les colonnes qu'on renvoie. "AS date" : dans le JSON on veut "date" (la colonne s'appelle date_reservation).
// TIME_FORMAT : transforme 09:00:00 en 09:00.
const COLONNES = "id, equipement_id, club_id, club_nom, date_reservation AS date,
                  TIME_FORMAT(heure_debut, '%H:%i') AS heure_debut, TIME_FORMAT(heure_fin, '%H:%i') AS heure_fin";


// ----- Appel au catalogue-service -----
// Demande un équipement au catalogue et le renvoie. Arrête avec 404 ou 503 si ça ne marche pas.
function equipementDuCatalogue($id) {
    $curl = curl_init(CATALOGUE_URL . '/api/equipements/' . $id);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_TIMEOUT, 3);
    $texte = curl_exec($curl);
    $code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($texte === false) {                                  // le catalogue est arrêté ou injoignable dommage pour eux
        erreur(503, 'Le service catalogue est indisponible, réessayez dans quelques instants');
    }
    if ($code === 404) {
        erreur(404, 'Équipement introuvable');
    }
    if ($code !== 200) {
        erreur(503, 'Le service catalogue a renvoyé une erreur');
    }
    return json_decode($texte, true);
}


// Quelle route est demandée ?
$methode = $_SERVER['REQUEST_METHOD'];
$chemin = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');


// ----- POST /api/reservations : réserver (club) -----
if ($methode === 'POST' && $chemin === '/api/reservations') {

    $donnees = corpsJson();
    $equipementId = $donnees['equipement_id'] ?? null;
    $date = $donnees['date'] ?? null;
    $debut = $donnees['heure_debut'] ?? null;
    $fin = $donnees['heure_fin'] ?? null;
    if (!is_int($equipementId) || !is_string($date) || !is_string($debut) || !is_string($fin)) {
        erreur(400, 'equipement_id, date (AAAA-MM-JJ), heure_debut et heure_fin (HH:MM) sont obligatoires');
    }

    // RG2 et RG3
    $message = verifierCreneau($date, $debut, $fin, time());
    if ($message !== null) {
        erreur(400, $message);
    }

    // RG5 : l'équipement doit exister ET être actif
    $equipement = equipementDuCatalogue($equipementId);
    if (!$equipement['actif']) {
        erreur(404, 'Cet équipement est désactivé');
    }

    // RG1 : on compare avec les réservations déjà faites ce jour-là pour cet équipement
    $req = $pdo->prepare("SELECT TIME_FORMAT(heure_debut, '%H:%i') AS heure_debut, TIME_FORMAT(heure_fin, '%H:%i') AS heure_fin
                          FROM reservations WHERE equipement_id = ? AND date_reservation = ?");
    $req->execute([$equipementId, $date]);
    foreach ($req->fetchAll() as $autre) {
        if (chevauche(enMinutes($debut), enMinutes($fin), enMinutes($autre['heure_debut']), enMinutes($autre['heure_fin']))) {
            erreur(409, 'Créneau déjà réservé');
        }
    }

    $req = $pdo->prepare("INSERT INTO reservations (equipement_id, club_id, club_nom, date_reservation, heure_debut, heure_fin)
                          VALUES (?, ?, ?, ?, ?, ?)");
    $req->execute([$equipementId, $date, $debut, $fin]);
    reponse(201, [
        'id'            => (int) $pdo->lastInsertId(),
        'equipement_id' => $equipementId,
        'date'          => $date,
        'heure_debut'   => $debut,
        'heure_fin'     => $fin,
    ]);
}


// ----- GET /api/reservations/mes : mes réservations (club) -----
elseif ($methode === 'GET' && $chemin === '/api/reservations/mes') {

    // On lit le numéro du club dans l'adresse : /api/reservations/mes?club_id=2
    $clubId = $_GET['club_id'] ?? '';

    // Règle 1 : ça doit être du texte fait uniquement de chiffres
    if (!is_string($clubId) || !ctype_digit($clubId)) {
        erreur(400, 'club_id doit être un nombre');
    }

    // On le transforme en vrai nombre
    $clubId = (int) $clubId;

    // Règle 2 : ça doit être au moins 1
    if ($clubId < 1) {
        erreur(400, 'club_id doit être supérieur à 0');
    }

    // RG6 : on ne montre que les réservations de ce club
    $req = $pdo->prepare("SELECT " . COLONNES . " FROM reservations WHERE club_id = ? ORDER BY date_reservation, heure_debut");
    $req->execute([$clubId]);
    reponse(200, $req->fetchAll());
}


// ----- GET /api/reservations?equipement=&date= : toutes les réservations (admin) -----
elseif ($methode === 'GET' && $chemin === '/api/reservations') {

    $sql = "SELECT " . COLONNES . " FROM reservations WHERE 1 = 1";     // "1 = 1" est toujours vrai : on peut ajouter des AND derrière
    $parametres = [];
    $equipement = $_GET['equipement'] ?? '';
    $date = $_GET['date'] ?? '';
    if ($equipement !== '') {
        if (!is_string($equipement) || !ctype_digit($equipement)) {
            erreur(400, 'equipement doit être un nombre');
        }
        $sql .= " AND equipement_id = ?";
        $parametres[] = (int) $equipement;
    }
    if ($date !== '') {
        if (!is_string($date) || !dateValide($date)) {
            erreur(400, 'date doit être au format AAAA-MM-JJ');
        }
        $sql .= " AND date_reservation = ?";
        $parametres[] = $date;
    }
    $req = $pdo->prepare($sql . " ORDER BY date_reservation, heure_debut");
    $req->execute($parametres);
    reponse(200, $req->fetchAll());
}


// ----- DELETE /api/reservations/3 : annuler (club) -----
elseif ($methode === 'DELETE' && preg_match('#^/api/reservations/(\d+)$#', $chemin, $m)) {
    $id = (int) $m[1];

    // On lit le numéro du club dans l'adresse : /api/reservations/3?club_id=2
    $clubId = $_GET['club_id'] ?? '';
    if (!is_string($clubId) || !ctype_digit($clubId)) {
        erreur(400, 'club_id doit être un nombre');
    }
    $clubId = (int) $clubId;
    if ($clubId < 1) {
        erreur(400, 'club_id doit être supérieur à 0');
    }

    // RG6 : on ne cherche que parmi les réservations de CE club
    $req = $pdo->prepare("SELECT " . COLONNES . " FROM reservations WHERE id = ? AND club_id = ?");
    $req->execute([$id, $clubId]);
    $reservation = $req->fetch();
    if ($reservation === false) {
        erreur(404, 'Réservation introuvable');
    }

    // RG4 : annulation seulement si ça commence dans plus de 48 h
    $debut = strtotime($reservation['date'] . ' ' . $reservation['heure_debut']);
    if (!annulationPossible($debut, time())) {
        erreur(409, 'Annulation impossible : la réservation commence dans moins de 48 h');
    }

    $req = $pdo->prepare("DELETE FROM reservations WHERE id = ?");
    $req->execute([$id]);
    reponse(204);
}


// ----- Toute autre adresse -----
else {
    erreur(404, 'Route introuvable');
}
