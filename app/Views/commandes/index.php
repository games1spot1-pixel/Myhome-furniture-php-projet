<?php // app/Views/commandes/index.php -- Back Office : suivi des commandes ?>
<h1 class="section-title">Suivi des commandes</h1>

<?php if (empty($commandes)): ?>
  <p>Aucune commande pour le moment.</p>
<?php else: ?>
<table class="table table-hover bg-white align-middle">
  <thead>
    <tr><th>N°</th><th>Client</th><th>Date</th><th>Total</th><th>Statut</th><th>Livraison prévue</th><th>Confirmation (envoi de l'e-mail)</th></tr>
  </thead>
  <tbody>
  <?php foreach ($commandes as $cmd): ?>
    <tr>
      <td>#<?= $cmd['id_commande'] ?></td>
      <td><?= $cmd['nom_client'] ?><br><small class="text-muted"><?= $cmd['email_client'] ?></small></td>
      <td><?= $cmd['date_commande'] ?></td>
      <td><?= $cmd['total'] ?> DT<?php if ($cmd['remise'] > 0): ?><br><small class="text-muted">dont remise Black Friday : -<?= $cmd['remise'] ?> DT</small><?php endif; ?></td>
      <td><span class="badge bg-<?= $cmd['statut'] === 'validée' ? 'success' : 'warning' ?>"><?= $cmd['statut'] ?></span></td>
      <td><?= $cmd['date_livraison'] ?? '-' ?></td>
      <td>
        <?php if ($cmd['statut'] !== 'validée'): ?>
          <form action="index.php" method="post" class="d-flex gap-2">
            <input type="hidden" name="controller" value="commande">
            <input type="hidden" name="action" value="valider">
            <input type="hidden" name="id_commande" value="<?= $cmd['id_commande'] ?>">
            <input class="form-control form-control-sm" type="date" name="date_livraison" required>
            <button class="btn btn-success btn-sm" type="submit">Valider</button>
          </form>
        <?php else: ?>
          <small class="text-muted">E-mail envoyé au client</small>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
