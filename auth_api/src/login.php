<?php
require_once 'outils.php';                // reponse(), erreur(), corpsJson()
require_once 'config.php';                // getPdo()


function login($pdo) {
    $donnees = corpsJson();
    $mdp = $donnees['mdp'] ?? null;
    $nomUtilisateur = $donnees['nomUtilisateur'] ?? null;
    if(!is_string($mdp) || !is_string($nomUtilisateur) || empty($nomUtilisateur) || empty($mdp)) {
        reponse(400, ['erreur' => 'Données invalides']);
        return;
    }
    
$req = $pdo->prepare('select id, clubNom, hashMotDePasse, role from compte where nomUtilisateur = ?');
$req->execute([$nomUtilisateur]);
$Login = $req->fetch();

if ($Login === false) {
   reponse(401,['erreur' => 'mot de passe ou nom d\'utilisateur incorrect']);
}

    if (!password_verify($mdp, $Login['hashMotDePasse'])) {
        reponse(401, ['erreur' => 'mot de passe ou nom d\'utilisateur incorrect']);
        return;
    }
    $resultat = creerlejeton($Login['id'] ,$Login['clubNom'], $Login['role'],JWT_SECRET);
    reponse(200, ['message' => 'Connexion réussie', 'clubNom' => $Login['clubNom'] , 'token' => $resultat]);


}