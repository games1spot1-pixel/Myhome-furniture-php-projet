<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <title><?= $title ?? 'MyHome' ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/style.css" rel="stylesheet">
</head>

<body>

  <!-- Barre d'annonce (comme homycasa.com) -->
  <div class="topbar text-center">Black Friday : jusqu'à -70 % sur une sélection !
    Plus votre panier grimpe, plus la remise augmente : -10 %, -20 %, -30 %, -50 % ou -70 %. Faites vite !
  </div>

  <header class="site-header sticky-top">
    <!-- Ligne 1 : logo + compte + panier -->
    <div class="container d-flex align-items-center justify-content-between gap-3 py-2">
      <a class="logo flex-shrink-0" href="index.php?controller=produit&amp;action=index">MY<span>HOME</span></a>

      <div class="d-flex align-items-center gap-2 gap-md-3">
        <?php if (!empty($utilisateur)): ?>
          <!-- Compte connecte : un seul bouton deroulant, le reste est dedans -->
          <div class="dropdown">
            <button class="btn user-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
              Bonjour, <span class="user-name"><?= $utilisateur['nom'] ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow">
              <?php if ($utilisateur['role'] === 'admin'): ?>
                <li>
                  <h6 class="dropdown-header">Administration</h6>
                </li>
                <li><a class="dropdown-item" href="index.php?controller=commande&amp;action=index">Suivi des commandes</a></li>
                <li><a class="dropdown-item" href="index.php?controller=categorie&amp;action=index">Gestion des catégories</a></li>
                <li><a class="dropdown-item" href="index.php?controller=produit&amp;action=form">Nouveau produit</a></li>
                <li>
                  <hr class="dropdown-divider">
                </li>
              <?php else: ?>
                <li><a class="dropdown-item" href="index.php?controller=commande&amp;action=mesCommandes">Mes commandes</a></li>
                <li>
                  <hr class="dropdown-divider">
                </li>
              <?php endif; ?>
              <li><a class="dropdown-item" href="index.php?controller=auth&amp;action=logout">Déconnexion</a></li>
            </ul>
          </div>
        <?php else: ?>
          <a class="btn user-btn" href="index.php?controller=auth&amp;action=loginForm">Se connecter / S'inscrire</a>
        <?php endif; ?>

        <?php if (empty($utilisateur) || $utilisateur['role'] !== 'admin'): ?>
          <a class="cart-link" href="index.php?controller=panier&amp;action=index">
            Panier <span id="panierNb" class="badge bg-warning text-dark"><?= $panierNb ?></span>
          </a>
        <?php endif; ?>
      </div>
    </div>

    <!-- Ligne 2 : navigation par categories (acheteurs uniquement, pas l'admin) -->
    <nav class="site-nav">
      <div class="container d-flex">
        <a class="nav-nouveau" href="index.php?controller=produit&amp;action=index&amp;nouveau=1#nos-produits">Nouveautés</a>
        <a class="text-danger fw-bold" href="index.php?controller=produit&amp;action=index&amp;promo=1#nos-produits">Promotions</a>
        <?php foreach ($categoriesMenu as $cat): ?>
          <a href="index.php?controller=produit&amp;action=index&amp;categorie=<?= $cat['code'] ?>#nos-produits"><?= $cat['nom'] ?></a>
        <?php endforeach; ?>
      </div>
    </nav>
  </header>

  <main class="container py-4">
    <?php if (!empty($message)): ?>
      <div class="alert alert-<?= $message[0] ?> alert-dismissible fade show" role="alert">
        <?= $message[1] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>