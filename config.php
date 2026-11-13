<?php
// Le vrai mot de passe se met dans config.local.php (non versionné, voir .gitignore) :
//   <?php const MOT_DE_PASSE_RESULTATS = 'votre-mot-de-passe';
// Tant qu'il vaut 'changez-moi', la page resultats.php refuse l'accès.
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}
if (!defined('MOT_DE_PASSE_RESULTATS')) {
    define('MOT_DE_PASSE_RESULTATS', 'changez-moi');
}
