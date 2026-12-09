<?php // app/Views/panier/index.php -- contenu du panier : Produit, Prix, Quantite, Montant, Total ?>
<h1 class="section-title">Votre panier</h1>

<?php if (empty($lignes)): ?>
  <p>Votre panier est vide.</p>
  <a class="btn btn-dark" href="index.php?controller=produit&amp;action=index">Continuer mes achats</a>
<?php else: ?>
  <table class="table table-hover bg-white align-middle">
    <thead><tr><th>Produit</th><th>Prix</th><th>Quantité</th><th>Montant</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($lignes as $ligne): ?>
      <tr>
        <td><a href="index.php?controller=produit&amp;action=detail&amp;code=<?= $ligne['code'] ?>"><?= $ligne['designation'] ?></a></td>
        <td><?= $ligne['prix'] ?> DT</td>
        <td>
          <form action="index.php" method="post" class="d-flex gap-1 align-items-center">
            <input type="hidden" name="controller" value="panier">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="code" value="<?= $ligne['code'] ?>">
            <button class="btn btn-outline-secondary btn-sm" type="submit" name="op" value="moins">-</button>
            <input class="form-control form-control-sm" style="width:64px" type="number" name="qte"
                   min="0" value="<?= $ligne['qte'] ?>" onchange="this.form.submit()">
            <button class="btn btn-outline-secondary btn-sm" type="submit" name="op" value="plus">+</button>
          </form>
        </td>
        <td><strong><?= $ligne['prix'] * $ligne['qte'] ?> DT</strong></td>
        <td class="text-end">
          <form action="index.php" method="post" onsubmit="return confirm('Retirer ce produit du panier ?')">
            <input type="hidden" name="controller" value="panier">
            <input type="hidden" name="action" value="remove">
            <input type="hidden" name="code" value="<?= $ligne['code'] ?>">
            <button class="btn btn-danger btn-sm" type="submit">Retirer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th></th><th></th><th class="text-end">Sous-total :</th><th><?= number_format($sousTotal, 2) ?> DT</th><th></th></tr></tfoot>
  </table>

  <!-- Remise Black Friday progressive : le pourcentage monte avec le sous-total -->
  <div class="remise-box mb-4">
    <div class="d-flex justify-content-between">
      <span>Remise Black Friday<?php if ($remiseInfo['pourcentage'] > 0): ?> (-<?= $remiseInfo['pourcentage'] ?> %)<?php endif; ?></span>
      <strong class="text-success">- <?= number_format($remiseInfo['remise'], 2) ?> DT</strong>
    </div>
    <div class="d-flex justify-content-between border-top pt-2 mt-2 fs-5">
      <span><strong>Total à payer</strong></span>
      <strong class="price"><?= number_format($totalAPayer, 2) ?> DT</strong>
    </div>
    <?php if ($remiseInfo['prochainSeuil'] !== null): ?>
      <p class="mb-1 mt-3">
        Plus que <strong><?= number_format($remiseInfo['reste'], 2) ?> DT</strong> pour débloquer
        <strong>-<?= $remiseInfo['prochainPourcentage'] ?> %</strong>
        (à partir de <?= number_format($remiseInfo['prochainSeuil'], 0) ?> DT d'achat)
      </p>
      <div class="progress" role="progressbar" aria-valuenow="<?= $remiseInfo['progression'] ?>" aria-valuemin="0" aria-valuemax="100">
        <div class="progress-bar bg-danger" style="width: <?= $remiseInfo['progression'] ?>%"><?= $remiseInfo['progression'] ?> %</div>
      </div>
    <?php else: ?>
      <p class="mb-0 mt-3 text-success fw-bold">Remise maximale de -70 % débloquée !</p>
    <?php endif; ?>
  </div>

  <div class="d-flex flex-wrap gap-2 align-items-center">
    <?php if (!empty($utilisateur) && $utilisateur['role'] === 'admin'): ?>
      <span class="text-muted">Mode administrateur : les commandes se passent depuis un compte client.</span>
    <?php else: ?>
      <form action="index.php" method="post">
        <input type="hidden" name="controller" value="panier">
        <input type="hidden" name="action" value="valider">
        <button class="btn btn-dark btn-lg" type="submit">Valider la commande</button>
      </form>
      <?php if (empty($utilisateur)): ?>
        <span class="text-muted">(vous devez être connecté pour valider)</span>
      <?php endif; ?>
    <?php endif; ?>
    <a href="index.php?controller=panier&amp;action=clear">Vider le panier</a>
  </div>
<?php endif; ?>
