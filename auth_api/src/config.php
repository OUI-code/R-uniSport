<?php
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
