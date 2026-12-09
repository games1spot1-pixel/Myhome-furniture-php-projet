<?php // app/Views/commandes/confirmation.php ?>
<div class="text-center py-4">
  <h1 class="section-title">Merci ! Commande confirmee</h1>
  <p>Votre commande <strong>#<?= $idCommande ?></strong> d'un montant de <strong><?= $total ?> DT</strong>
     est enregistree (statut : en attente de validation par l'administration).</p>
  <p>Vous recevrez un e-mail avec la date de livraison des que la commande sera validee.</p>
  <a class="btn btn-dark" href="index.php?controller=commande&amp;action=mesCommandes">Voir mes commandes</a>
  <a class="btn btn-link" href="index.php?controller=produit&amp;action=index">Continuer mes achats</a>
</div>
