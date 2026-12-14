<?php
// Tests unitaires de RG1 à RG4.
// Lancer (l'appli étant démarrée) :
//   docker compose exec reservation-service php /var/www/tests/test_rules.php
date_default_timezone_set('Indian/Reunion');
require __DIR__ . '/../html/rules.php';

$echecs = 0;
function verifier($nom, $condition) {
    global $echecs;
    if ($condition) {
        echo "OK     $nom\n";
    } else {
        echo "ECHEC  $nom\n";
        $echecs++;
    }
}

// Une date "figée" pour que les tests donnent toujours le même résultat : le 1er décembre 2026 à 10h
$maintenant = strtotime('2026-12-01 10:00');

// Petit raccourci : chevauche() à partir de textes "09:00"
function seChevauchent($a1, $a2, $b1, $b2) {
    return chevauche(enMinutes($a1), enMinutes($a2), enMinutes($b1), enMinutes($b2));
}

// ----- RG1 : chevauchement -----
verifier('RG1 : 9h-12h et 11h-13h se chevauchent',        seChevauchent('09:00', '12:00', '11:00', '13:00'));
verifier('RG1 : 9h-12h et 12h-14h ne se chevauchent pas', !seChevauchent('09:00', '12:00', '12:00', '14:00'));
verifier('RG1 : un créneau inclus dans un autre',         seChevauchent('09:00', '12:00', '10:00', '11:00'));
verifier('RG1 : deux créneaux identiques',                seChevauchent('09:00', '12:00', '09:00', '12:00'));

// ----- RG2 : durée et horaires -----
verifier('RG2 : 3 h est valide',            verifierCreneau('2026-12-13', '09:00', '12:00', $maintenant) === null);
verifier('RG2 : 8 h pile est valide',       verifierCreneau('2026-12-13', '07:00', '15:00', $maintenant) === null);
verifier('RG2 : 30 minutes refusé',         verifierCreneau('2026-12-13', '09:00', '09:30', $maintenant) !== null);
verifier('RG2 : 9 h de durée refusé',       verifierCreneau('2026-12-13', '07:00', '16:00', $maintenant) !== null);
verifier('RG2 : avant 7 h refusé',          verifierCreneau('2026-12-13', '06:00', '08:00', $maintenant) !== null);
verifier('RG2 : après 22 h refusé',         verifierCreneau('2026-12-13', '20:00', '23:00', $maintenant) !== null);
verifier('RG2 : heure mal écrite refusée',  verifierCreneau('2026-12-13', '9h', '12:00', $maintenant) !== null);

// ----- RG3 : passé et 60 jours -----
verifier('RG3 : hier refusé',                      verifierCreneau('2026-11-30', '09:00', '12:00', $maintenant) !== null);
verifier("RG3 : aujourd'hui 8h (déjà passé) refusé", verifierCreneau('2026-12-01', '08:00', '09:30', $maintenant) !== null);
verifier("RG3 : aujourd'hui 15h valide",           verifierCreneau('2026-12-01', '15:00', '17:00', $maintenant) === null);
verifier('RG3 : dans 60 jours valide',             verifierCreneau('2027-01-30', '09:00', '10:00', $maintenant) === null);
verifier('RG3 : dans plus de 60 jours refusé',     verifierCreneau('2027-03-01', '09:00', '12:00', $maintenant) !== null);
verifier('RG3 : date impossible (31 février) refusée', verifierCreneau('2027-02-31', '09:00', '12:00', $maintenant) !== null);

// ----- RG4 : annulation -----
verifier('RG4 : dans 3 jours on peut annuler',    annulationPossible(strtotime('2026-12-04 09:00'), $maintenant));
verifier('RG4 : dans 24 h on ne peut pas',        !annulationPossible(strtotime('2026-12-02 10:00'), $maintenant));
verifier('RG4 : dans 48 h pile on ne peut pas',   !annulationPossible(strtotime('2026-12-03 10:00'), $maintenant));

echo $echecs === 0 ? "\nTous les tests passent\n" : "\n$echecs test(s) en échec\n";
exit($echecs === 0 ? 0 : 1);
