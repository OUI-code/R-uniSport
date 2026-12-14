<?php
// ============================================================
//  catalogue.php : parler au catalogue-service
//  Un service n'a pas le droit de lire la base d'un autre : il lui pose la question en HTTP.
// ============================================================

// Demande un équipement au catalogue et le renvoie. Arrête avec 404 ou 503 si ça ne marche pas.
function equipementDuCatalogue($id) {
    $curl = curl_init(CATALOGUE_URL . '/api/equipements/' . $id);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_TIMEOUT, 3);
    $texte = curl_exec($curl);
    $code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($texte === false) {                                  // le catalogue est arrêté ou injoignable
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
