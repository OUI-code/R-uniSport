<?php
// ============================================================
//  Les règles de gestion RG1 à RG4
//  Ce sont de simples fonctions : pas de base de données, pas d'HTTP.
//  C'est pour ça qu'elles sont faciles à tester (voir tests/test_rules.php).
// ============================================================

const OUVERTURE = 7 * 60;    // 7 h, en minutes depuis minuit
const FERMETURE = 22 * 60;   // 22 h
const DUREE_MIN = 60;        // 1 h
const DUREE_MAX = 8 * 60;    // 8 h

// '09:30' devient 570 (minutes depuis minuit). Renvoie null si le format est faux.
function enMinutes($heure) {
    if (!preg_match('/^([01][0-9]|2[0-3]):([0-5][0-9])$/', $heure, $m)) {
        return null;
    }
    return (int) $m[1] * 60 + (int) $m[2];
}

// '2026-12-13' est valide, '2026-02-31' non.
function dateValide($date) {
    if (!preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/', $date, $m)) {
        return false;
    }
    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

// RG1 : deux créneaux se chevauchent si chacun commence avant que l'autre finisse.
// Exemple : 9h-12h et 12h-14h ne se chevauchent pas (l'un finit quand l'autre commence).
function chevauche($debut1, $fin1, $debut2, $fin2) {
    return $debut1 < $fin2 && $debut2 < $fin1;
}

// RG2 (durée et horaires) et RG3 (passé et 60 jours).
// $maintenant est un timestamp (nombre de secondes), par exemple time().
// Renvoie un message d'erreur, ou null si le créneau est bon.
function verifierCreneau($date, $debut, $fin, $maintenant) {
    if (!dateValide($date)) {
        return 'Date invalide (format AAAA-MM-JJ)';
    }
    $d = enMinutes($debut);
    $f = enMinutes($fin);
    if ($d === null || $f === null) {
        return 'Heure invalide (format HH:MM)';
    }
    if ($f <= $d) {
        return "L'heure de fin doit être après l'heure de début";
    }

    // RG2
    if ($f - $d < DUREE_MIN || $f - $d > DUREE_MAX) {
        return 'La durée doit être comprise entre 1 h et 8 h';
    }
    if ($d < OUVERTURE || $f > FERMETURE) {
        return 'Les réservations sont possibles entre 7 h et 22 h';
    }

    // RG3
    $debutComplet = strtotime("$date $debut");
    if ($debutComplet <= $maintenant) {
        return 'Impossible de réserver dans le passé';
    }
    if ($debutComplet > $maintenant + 60 * 24 * 3600) {
        return "Impossible de réserver plus de 60 jours à l'avance";
    }
    return null;
}

// RG4 : on peut annuler seulement si la réservation commence dans PLUS de 48 h.
function annulationPossible($debutReservation, $maintenant) {
    return $debutReservation > $maintenant + 48 * 3600;
}
