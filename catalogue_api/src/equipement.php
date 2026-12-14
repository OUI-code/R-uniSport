<?php
// ============================================================
//  equipement.php : les outils pour travailler avec un équipement
// ============================================================

// Dans la base "actif" vaut 0 ou 1, dans le JSON on veut false ou true
function versJson($equipement) {
    $equipement['actif'] = (bool) $equipement['actif'];
    return $equipement;
}

// Cherche un équipement par son numéro. S'il n'existe pas : erreur 404.
function trouverEquipement($pdo, $id) {
    $req = $pdo->prepare("SELECT * FROM equipements WHERE id = ?");
    $req->execute([$id]);
    $equipement = $req->fetch();
    if ($equipement === false) {
        erreur(404, 'Équipement introuvable');
    }
    return $equipement;
}

// ----- Vérifier ce que le client envoie (un petit contrôle par champ) -----

// nom, type, lieu : du texte non vide, 100 caractères maximum. Renvoie le texte nettoyé.
function verifierTexte($valeur, $champ) {
    if (!is_string($valeur) || trim($valeur) === '' || mb_strlen($valeur) > 100) { //on verifie si, c'est un string, si la chaine est vide et si la longueur est de 100+
        erreur(400, "$champ : texte non vide, 100 caractères maximum");
    }
    return trim($valeur);
}

// capacite : un nombre entier supérieur à 0
function verifierCapacite($valeur) {
    if (!is_int($valeur) || $valeur < 1) {                // is_int refuse aussi true/false
        erreur(400, 'capacite : nombre entier supérieur à 0');
    }
    return $valeur;
}

// actif : true ou false. Renvoie 1 ou 0, comme dans la base.
function verifierActif($valeur) {
    if (!is_bool($valeur)) {
        erreur(400, 'actif : true ou false');
    }
    return $valeur ? 1 : 0;
}

// Vérifie tous les champs reçus et renvoie les champs propres.
// $toutObligatoire = true  : pour un ajout, nom, type, lieu et capacite doivent être là.
// $toutObligatoire = false : pour une modification, on vérifie seulement les champs envoyés.
function champsValides($donnees, $toutObligatoire) {
    $propres = [];

    foreach (['nom', 'type', 'lieu'] as $champ) {
        if (array_key_exists($champ, $donnees)) {
            $propres[$champ] = verifierTexte($donnees[$champ], $champ);
        } elseif ($toutObligatoire) {
            erreur(400, "$champ est obligatoire");
        }
    }

    if (array_key_exists('capacite', $donnees)) {
        $propres['capacite'] = verifierCapacite($donnees['capacite']);
    } elseif ($toutObligatoire) {
        erreur(400, 'capacite est obligatoire');
    }

    if (array_key_exists('actif', $donnees)) {
        $propres['actif'] = verifierActif($donnees['actif']);
    }

    return $propres;
}
