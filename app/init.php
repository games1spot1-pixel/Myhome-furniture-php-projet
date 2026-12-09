<?php
// app/init.php -- charge UNE fois par public/index.php (cours : Autoloading)
// 1. Session : demarree avant tout affichage. Une seule fois, ici, elle vaut
//    pour TOUTES les pages car tout passe par le controleur frontal.
session_start();

// 2. Cookie "nbvisites" (exemple du cours, diapo Cookies/Exemple) :
//    on incremente UNE seule fois par session (nouvelle visite = nouvelle session).
//    Sans ce garde-fou, chaque requete AJAX (chaque lettre tapee dans la recherche !)
//    incrementerait le compteur : ce ne serait plus un nombre de visites.
if (isset($_COOKIE['nbvisites'])) {
    $n = $_COOKIE['nbvisites'];
    if (!isset($_SESSION['visite_comptee'])) {
        $n++;
    }
} else {
    $n = 1;
}
$_SESSION['visite_comptee'] = true;
setcookie('nbvisites', $n, time() + (86400 * 30), '/');
$GLOBALS['nbVisites'] = $n;

// 3. Parametres
require_once __DIR__ . '/../config/config.php';

// 4. Autoloading : PHP appelle autoload('NomClasse') seulement si la classe
//    est utilisee. Convention : 1 classe/fichier, fichier = Classe.php
function autoload(string $className): void
{
    $folders = [__DIR__ . '/', __DIR__ . '/Models/', __DIR__ . '/Controllers/'];
    foreach ($folders as $folder) {
        $file = $folder . $className . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
}
spl_autoload_register('autoload');
