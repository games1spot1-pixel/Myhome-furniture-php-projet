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
<div class="topbar text-center">Christmas Sale : Spend more, save up to 15% at checkout. &nbsp;|&nbsp; Bienvenue ! Vous avez effectue <?= $nbVisites ?> visite(s)</div>

<header class="site-header sticky-top">
  <div class="container d-flex align-items-center justify-content-between py-2">
    <a class="logo" href="index.php?controller=produit&amp;action=index">MY<span>HOME</span></a>

    <nav class="d-none d-lg-flex gap-3 main-nav">
      <a href="index.php?controller=produit&amp;action=index">New</a>
      <a class="text-danger fw-bold" href="index.php?controller=produit&amp;action=index&amp;promo=1">Sale</a>
      <?php foreach ($categoriesMenu as $cat): ?>
        <a href="index.php?controller=produit&amp;action=index&amp;categorie=<?= $cat['code'] ?>"><?= $cat['nom'] ?></a>
      <?php endforeach; ?>
    </nav>

    <div class="d-flex align-items-center gap-3">
      <?php if (!empty($utilisateur)): ?>
        <span class="d-none d-md-inline">Bonjour <strong><?= $utilisateur['nom'] ?></strong></span>
        <?php if ($utilisateur['role'] === 'admin'): ?>
          <a href="index.php?controller=commande&amp;action=index">Commandes</a>
          <a href="index.php?controller=categorie&amp;action=index">Categories</a>
          <a href="index.php?controller=produit&amp;action=form">+ Produit</a>
        <?php else: ?>
          <a href="index.php?controller=commande&amp;action=mesCommandes">Mes commandes</a>
        <?php endif; ?>
        <a href="index.php?controller=auth&amp;action=logout">Deconnexion</a>
      <?php else: ?>
        <a href="index.php?controller=auth&amp;action=loginForm">Sign in / Register</a>
      <?php endif; ?>
      <a class="cart-link" href="index.php?controller=panier&amp;action=index">
        Panier <span id="panierNb" class="badge bg-dark"><?= $panierNb ?></span>
      </a>
    </div>
  </div>
</header>

<main class="container py-4">
<?php if (!empty($message)): ?>
  <div class="alert alert-<?= $message[0] ?> alert-dismissible fade show" role="alert">
    <?= $message[1] ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>
