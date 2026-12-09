<?php // app/Views/panier/index.php -- contenu du panier : Produit, Prix, Quantite, Montant, Total ?>
<h1 class="section-title">Votre panier</h1>

<?php if (empty($lignes)): ?>
  <p>Votre panier est vide.</p>
  <a class="btn btn-dark" href="index.php?controller=produit&amp;action=index">Continuer mes achats</a>
<?php else: ?>
  <table class="table table-hover bg-white align-middle">
    <thead><tr><th>Produit</th><th>Prix</th><th>Quantite</th><th>Montant</th><th></th></tr></thead>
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
    <tfoot><tr><th></th><th></th><th class="text-end">Total :</th><th><?= $total ?> DT</th><th></th></tr></tfoot>
  </table>

  <div class="d-flex flex-wrap gap-2 align-items-center">
    <form action="index.php" method="post">
      <input type="hidden" name="controller" value="panier">
      <input type="hidden" name="action" value="valider">
      <button class="btn btn-dark btn-lg" type="submit">Valider la commande</button>
    </form>
    <?php if (empty($utilisateur)): ?>
      <span class="text-muted">(vous devez etre connecte pour valider)</span>
    <?php endif; ?>
    <a href="index.php?controller=panier&amp;action=clear">Vider le panier</a>
  </div>
<?php endif; ?>
