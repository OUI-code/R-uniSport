<?php
// ============================================================
//  POST /api/equipements : ajouter un équipement (admin seulement)
//  Reçoit {nom, type, lieu, capacite}
// ============================================================

function ajouterEquipement($pdo) {
    verifierAcces('admin');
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
