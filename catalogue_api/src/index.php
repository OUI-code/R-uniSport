<?php

require_once 'config.php';

$pdo = getPdo();

//Creation de la table et des equipements de test 
$pdo->exec("CREATE TABLE IF NOT EXISTS equipements (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    type TEXT NOT NULL,
    lieu TEXT NOT NULL,
    capacite INTEGER NOT NULL,
    actif INTEGER NOT NULL DEFAULT 1
)");

//1 c'est  actif, 0 c'est desactiver on ne supprime jamais un equipement
if ($pdo->query("SELECT COUNT(*) FROM equipements")->fetchColumn() == 0) {
    $equipementsDeTest = [
        ['Salle Hoarau',           'Gymnase',      'Saint-Pierre', 300],
        ['Terrain Bellepierre',    'Terrain',      'Saint-Denis',  22],
        ['Minibus 9 places',       'Minibus',      'Saint-Denis',  9],
        ['Sonorisation portable',  'Sonorisation', 'Saint-Paul',   1],
        ['Lot de 10 chronomètres', 'Chronomètres', 'Le Tampon',    10],
    ];
    
}

// Dans la base "actif" vaut 0 ou 1, dans le JSON on veut false ou true
function versJson($equipement) {
    $equipement['actif'] = (bool) $equipement['actif'];
    return $equipement;
}
// GET  la liste (public)
if ($methode === 'GET' && $chemin === 'jsp encore') {
    // RG5 on ne montre que les équipements actifs
    $equipements = $pdo->query("SELECT * FROM equipements WHERE actif = 1 ORDER BY nom")->fetchAll();
    reponse(200, array_map('versJson', $equipements));
}

// jsp il va ou lui mais c'est pas chez moi 
else {
    erreur(404, 'Route introuvable');
}
