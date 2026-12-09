<?php // app/Views/commandes/confirmation.php ?>
<div class="text-center py-4">
  <h1 class="section-title">Merci ! Commande confirmée</h1>
  <p>Votre commande <strong>#<?= $idCommande ?></strong> est enregistrée
     (statut : en attente de validation par l'administration).</p>
  <?php if ($remise > 0): ?>
    <p>Sous-total : <?= number_format($sousTotal, 2) ?> DT — Remise Black Friday
       (-<?= $pourcentage ?> %) : -<?= number_format($remise, 2) ?> DT</p>
  <?php endif; ?>
  <p class="fs-5">Total payé : <strong class="price"><?= number_format($total, 2) ?> DT</strong></p>
  <p>Vous recevrez un e-mail avec la date de livraison dès que la commande sera validée.</p>
  <a class="btn btn-dark" href="index.php?controller=commande&amp;action=mesCommandes">Voir mes commandes</a>
  <a class="btn btn-link" href="index.php?controller=produit&amp;action=index">Continuer mes achats</a>
</div>
