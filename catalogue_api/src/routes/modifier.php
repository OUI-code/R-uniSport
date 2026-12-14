<?php
// ============================================================
//  PUT /api/equipements/3 : modifier ou désactiver un équipement (admin seulement)
//  Reçoit seulement les champs à changer, par exemple {"actif": false} pour désactiver.
// ============================================================

function modifierEquipement($pdo, $id) {
    verifierAcces('admin');
    trouverEquipement($pdo, $id);                         // 404 s'il n'existe pas

    $champs = champsValides(corpsJson(), false);
    if ($champs === []) {
        erreur(400, 'Aucun champ à modifier');
    }

    // On change les champs un par un
    foreach ($champs as $colonne => $valeur) {
        // $colonne vient de champsValides (liste fixe) et la valeur passe par "?" : pas de danger
        $req = $pdo->prepare("UPDATE equipements SET $colonne = ? WHERE id = ?");
        $req->execute([$valeur, $id]);
    }

    // On renvoie l'équipement tel qu'il est maintenant
    reponse(200, versJson(trouverEquipement($pdo, $id)));
}
