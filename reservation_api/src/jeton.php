<?php
// ============================================================
//  jeton.php : vérifier le jeton JWT (le "badge" donné par auth-service à la connexion)
//  Un jeton ressemble à : entête.contenu.signature
//  - le contenu dit qui on est (id, rôle, club) et jusqu'à quand le badge est valable
//  - la signature prouve que personne ne l'a modifié (elle utilise JWT_SECRET)
//  Ce service ne fabrique pas de jetons : il sait seulement les vérifier.
// ============================================================

if (JWT_SECRET === false || JWT_SECRET === '') {
    throw new RuntimeException('JWT_SECRET est vide : copiez .env.example en .env (laisse romain le faire)');
}

// Les jetons s'écrivent en "base64 pour adresses web" (sans les caractères + / =)
function base64Url($texte) {
    return rtrim(strtr(base64_encode($texte), '+/', '-_'), '=');
}

// Calcule la signature d'un jeton (seul quelqu'un qui connaît JWT_SECRET peut la refaire)
function signer($entete, $corps) {
    return base64Url(hash_hmac('sha256', "$entete.$corps", JWT_SECRET, true));
}

// Renvoie le contenu du jeton, ou null s'il est faux, modifié ou expiré
function lireJeton($jeton) {
    $parties = explode('.', $jeton);
    if (count($parties) !== 3) {
        return null;
    }
    [$entete, $corps, $signature] = $parties;
    if (!hash_equals(signer($entete, $corps), $signature)) {  // la signature ne correspond pas : jeton falsifié
        return null;
    }
    $contenu = json_decode(base64_decode(strtr($corps, '-_', '+/')), true);
    if (!is_array($contenu) || ($contenu['exp'] ?? 0) < time()) {
        return null;
    }
    return $contenu;
}

// Vérifie le jeton ET le rôle. Renvoie l'utilisateur, ou arrête avec 401 / 403.
// Exemple : $utilisateur = verifierAcces('admin');
function verifierAcces(...$rolesAutorises) {
    $entete = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (strncmp($entete, 'Bearer ', 7) !== 0) {
        erreur(401, 'Authentification requise');
    }
    $utilisateur = lireJeton(substr($entete, 7));
    if ($utilisateur === null) {
        erreur(401, 'Jeton invalide ou expiré');
    }
    if (!in_array($utilisateur['role'] ?? '', $rolesAutorises, true)) {
        erreur(403, 'Droits insuffisants');
    }
    return $utilisateur;
}
