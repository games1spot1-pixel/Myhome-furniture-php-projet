<?php // app/Views/produits/detail.php -- detail d'un produit selectionne ?>
<div class="row g-4">
  <div class="col-md-6">
    <img class="detail-img" src="<?= $produit['photo'] ?>" alt="<?= $produit['designation'] ?>">
  </div>
  <div class="col-md-6">
    <p class="text-muted"><?= $produit['nom_categorie'] ?></p>
    <h1 class="section-title"><?= $produit['designation'] ?></h1>
    <?php if ($produit['promotion']): ?>
      <span class="badge-promo">En promotion</span>
    <?php endif; ?>
    <?php if ($produit['est_nouveau_affichage']): ?>
      <span class="badge-nouveau">Nouveau</span>
    <?php endif; ?>
    <p class="mt-3">
      <?php if ($produit['promotion'] && !empty($produit['prix_barre'])): ?><span class="price-old fs-5"><?= $produit['prix_barre'] ?> DT</span> <?php endif; ?>
      <span class="price fs-3"><?= $produit['prix'] ?> DT</span>
    </p>
    <p>Référence : <strong><?= $produit['code'] ?></strong></p>
    <p>Stock disponible : <strong><?= $produit['qte'] ?></strong></p>
    <?php if (!empty($produit['description'])): ?>
      <p><?= $produit['description'] ?></p>
    <?php endif; ?>
    <p><?= $produit['qte'] > 0 ? 'Disponible' : 'Rupture de stock' ?></p>

    <?php if (empty($utilisateur) || $utilisateur['role'] !== 'admin'): ?>
    <form action="index.php" method="post">
      <input type="hidden" name="controller" value="panier">
      <input type="hidden" name="action" value="add">
      <input type="hidden" name="code" value="<?= $produit['code'] ?>">
      <button class="btn btn-add w-auto px-4" type="submit" <?= $produit['qte'] <= 0 ? 'disabled' : '' ?>>
        Ajouter au panier
      </button>
    </form>
    <?php endif; ?>

    <a class="d-inline-block mt-3" href="index.php?controller=produit&amp;action=index">&larr; Retour au catalogue</a>
  </div>
</div>
