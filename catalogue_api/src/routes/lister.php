<?php
// ============================================================
//  GET /api/equipements : la liste des équipements (ouvert à tous)
// ============================================================

function listerEquipements($pdo) {
    // RG5 : on ne montre que les équipements actifs
    $equipements = $pdo->query("SELECT * FROM equipements WHERE actif = 1 ORDER BY nom")->fetchAll();
    reponse(200, array_map('versJson', $equipements));
}
