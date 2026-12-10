<?php
//  catalogue-service : la liste des équipements
//  (la table equipements et les équipements de test sont dans bdd/catalogue.sql)

require_once 'config.php';
require_once 'outils.php';

$pdo = getPdo();

// Dans la base actif c'est un bool, dans le JSON on veut false ou true
function versJson($equipement) {
    $equipement['actif'] = (bool) $equipement['actif'];
    return $equipement;
}

// Vérifie les champs reçus. Renvoie les champs propres, ou arrête avec une erreur 400.
function champsValides($donnees, $toutObligatoire) {
    $propres = [];
    foreach (['nom', 'type', 'lieu'] as $champ) {
        if (array_key_exists($champ, $donnees)) {
            $valeur = $donnees[$champ];
            if (!is_string($valeur) || trim($valeur) === '' || mb_strlen($valeur) > 100) { //on verifie si, c'est un string, si la chaine est vide et si la longueur est de 100+
                erreur(400, "$champ : texte non vide, 100 caractères maximum");
            }
            $propres[$champ] = trim($valeur);
        } elseif ($toutObligatoire) {
            erreur(400, "$champ est obligatoire");
        }
    }
    if (array_key_exists('capacite', $donnees)) {
        if (!is_int($donnees['capacite']) || $donnees['capacite'] < 1) {      // is_int refuse aussi true/false
            erreur(400, 'capacite : nombre entier supérieur à 0');
        }
        $propres['capacite'] = $donnees['capacite'];
    } elseif ($toutObligatoire) {
        erreur(400, 'capacite est obligatoire');
    }
    if (array_key_exists('actif', $donnees)) {
        if (!is_bool($donnees['actif'])) {
            erreur(400, 'actif : true ou false');
        }
        $propres['actif'] = $donnees['actif'] ? 1 : 0;
    }
    return $propres;
}

// Quelle route est demander
$methode = $_SERVER['REQUEST_METHOD'];
$chemin = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');


// GET /api/equipements : la liste (public)
if ($methode === 'GET' && $chemin === '/api/equipements') {
    // RG5 : on ne montre que les équipements actifs
    $equipements = $pdo->query("SELECT * FROM equipements WHERE actif = 1 ORDER BY nom")->fetchAll();
    reponse(200, array_map('versJson', $equipements));
}


//GET /api/equipements/jsp : un équipement (public)
elseif ($methode === 'GET' && preg_match('#^/api/equipements/(\d+)$#', $chemin, $m)) {
// # au début et à la fin	Les délimiteurs, ^ pour dire debut de l'addresse, \d+ veut dire un nombre entier et $ pour dire que l'addresse fini ici
    $req = $pdo->prepare("SELECT * FROM equipements WHERE id = ?");
    $req->execute([(int) $m[1]]);
    $equipement = $req->fetch();
    if ($equipement === false) {
        erreur(404, 'Équipement introuvable');
    }
    reponse(200, versJson($equipement));      // contient "actif" : reservation-service s'en sert
}


// POST /api/equipements : ajouter (admin)
elseif ($methode === 'POST' && $chemin === '/api/equipements') {
    $champs = champsValides(corpsJson(), true);

    $req = $pdo->prepare("INSERT INTO equipements (nom, type, lieu, capacite) VALUES (?, ?, ?, ?)");
    $req->execute([$champs['nom'], $champs['type'], $champs['lieu'], $champs['capacite']]);
    reponse(201, [
        'id'       => (int) $pdo->lastInsertId(),
        'nom'      => $champs['nom'],
        'type'     => $champs['type'],
        'lieu'     => $champs['lieu'],
        'capacite' => $champs['capacite'],
        'actif'    => true,
    ]);
}


// PUT /api/equipements/3 : modifier ou désactiver (admin)
elseif ($methode === 'PUT' && preg_match('#^/api/equipements/(\d+)$#', $chemin, $m)) {
    $id = (int) $m[1];

    $req = $pdo->prepare("SELECT id FROM equipements WHERE id = ?");
    $req->execute([$id]);
    if ($req->fetch() === false) {
        erreur(404, 'Équipement introuvable');
    }

    $champs = champsValides(corpsJson(), false);
    if ($champs === []) {
        erreur(400, 'Aucun champ à modifier');
    }
    foreach ($champs as $colonne => $valeur) {
        // $colonne vient de champsValides (liste fixe) et la valeur passe par "?" : pas de danger
        $req = $pdo->prepare("UPDATE equipements SET $colonne = ? WHERE id = ?");
        $req->execute([$valeur, $id]);
    }

    $req = $pdo->prepare("SELECT * FROM equipements WHERE id = ?");
    $req->execute([$id]);
    reponse(200, versJson($req->fetch()));
}


//Toute autre adresse
else {
    erreur(404, 'Route introuvable');
}
