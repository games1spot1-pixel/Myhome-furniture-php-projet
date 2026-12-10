<?php
// public/index.php -- CONTROLEUR FRONTAL : point d'entree UNIQUE de l'application (cours MVC)
require __DIR__ . '/../app/init.php';

// 1. Lire la route demandee (valeurs par defaut si absentes)
//    $_REQUEST = $_GET + $_POST : indispensable car les formulaires POST
//    envoient controller/action dans le corps ($_POST), pas dans l'URL.
$controllerName = isset($_REQUEST['controller']) ? $_REQUEST['controller'] : 'produit';
$action         = isset($_REQUEST['action'])     ? $_REQUEST['action']     : 'index';

// 2. Liste blanche : nom dans l'URL => classe du controleur
$controllers = [
    'produit'   => 'ProduitController',
    'categorie' => 'CategorieController',
    'auth'      => 'AuthController',
    'panier'    => 'PanierController',
    'commande'  => 'CommandeController',
    'chat'      => 'ChatController',
];

// 3. Verifier que le controleur et l'action existent
if (!isset($controllers[$controllerName])) {
    http_response_code(404);
    exit('Page introuvable');
}
$className  = $controllers[$controllerName];
$controller = new $className();
if (!is_callable([$controller, $action])) {
    http_response_code(404);
    exit('Page introuvable');
}

// 4. Executer l'action demandee
$controller->$action();
