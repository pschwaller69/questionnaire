<?php
// Accès aux résultats (page resultats.php, exports, application installée).
// Connexion mémorisée 60 jours par un cookie signé avec le mot de passe :
// changer le mot de passe déconnecte tous les appareils.

const COOKIE_RESULTATS = 'bc_resultats';
const DUREE_CONNEXION = 60 * 86400;

function signature_connexion(int $expire): string {
    return hash_hmac('sha256', 'resultats|' . $expire, MOT_DE_PASSE_RESULTATS);
}

function cookie_securise(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function est_connecte(): bool {
    if (MOT_DE_PASSE_RESULTATS === 'changez-moi') return false;
    $c = (string)($_COOKIE[COOKIE_RESULTATS] ?? '');
    if (!preg_match('/^(\d+)\.([a-f0-9]{64})$/', $c, $m)) return false;
    $expire = (int)$m[1];
    return $expire > time() && hash_equals(signature_connexion($expire), $m[2]);
}

function connecter(): void {
    $expire = time() + DUREE_CONNEXION;
    setcookie(COOKIE_RESULTATS, $expire . '.' . signature_connexion($expire), [
        'expires' => $expire, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => cookie_securise(),
    ]);
}

function deconnecter(): void {
    setcookie(COOKIE_RESULTATS, '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => cookie_securise()]);
}
