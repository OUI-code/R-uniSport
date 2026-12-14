<?php
// ============================================================
//  GET /api/equipements/3 : un équipement (ouvert à tous)
// ============================================================

function voirEquipement($pdo, $id) {
    $equipement = trouverEquipement($pdo, $id);           // 404 s'il n'existe pas
    reponse(200, versJson($equipement));                  // contient "actif" : reservation-service s'en sert
}
