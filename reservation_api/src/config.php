<?php
// config.php : comment se connecter à la base (comme dans ton projet bibliothèque)
// Les valeurs viennent du docker-compose.yml, et le mot de passe du fichier .env : rien n'est écrit dans le code.
define('DB_HOST', getenv('DB_HOST'));     // le NOM du conteneur MySQL (ex : auth-db), pas localhost
const DB_PORT = '3306';
define('DB_NAME', getenv('DB_NAME'));
define('DB_USER', getenv('DB_USER'));
define('DB_PASS', getenv('DB_PASS'));
define('JWT_SECRET', getenv('JWT_SECRET'));   // la clé qui signe les jetons

function getPdo() {
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

// Le catalogue s'appelle par le NOM de son conteneur, jamais localhost
define('CATALOGUE_URL', getenv('CATALOGUE_URL'));
