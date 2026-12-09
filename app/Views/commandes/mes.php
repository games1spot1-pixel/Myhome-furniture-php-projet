<?php // app/Views/commandes/mes.php -- Front Office : mes commandes ?>
<h1 class="section-title">Mes commandes</h1>

<?php if (empty($commandes)): ?>
  <p>Vous n'avez pas encore passe de commande.</p>
<?php else: ?>
<table class="table table-hover bg-white">
  <thead><tr><th>N°</th><th>Date</th><th>Total</th><th>Statut</th><th>Date de livraison</th></tr></thead>
  <tbody>
  <?php foreach ($commandes as $cmd): ?>
    <tr>
      <td>#<?= $cmd['id_commande'] ?></td>
      <td><?= $cmd['date_commande'] ?></td>
      <td><?= $cmd['total'] ?> DT<?php if ($cmd['remise'] > 0): ?><br><small class="text-muted">dont remise Black Friday : -<?= $cmd['remise'] ?> DT</small><?php endif; ?></td>
      <td><span class="badge bg-<?= $cmd['statut'] === 'validée' ? 'success' : 'warning' ?>"><?= $cmd['statut'] ?></span></td>
      <td><?= $cmd['date_livraison'] ?? '-' ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
