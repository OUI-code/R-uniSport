<?php
function base64UrlEncode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function creerlejeton($id, $nom_club, $role, $JWT_Secret) {

$header = json_encode(['alg' => 'HS256', 'typ' => 'JWT']);
$payload = json_encode(['id' => $id, 'nom_club' => $nom_club, 'role' => $role, 'exp' => time() + 3600]);

$h = base64UrlEncode($header);
$p = base64UrlEncode($payload);

$signature = hash_hmac('sha256', $h . '.' . $p, $JWT_Secret, true);
$s = base64UrlEncode($signature);

$jwt = $h . '.' . $p . '.' . $s;
return $jwt;
}