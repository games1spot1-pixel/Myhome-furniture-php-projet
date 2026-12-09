<?php // app/Views/categories/index.php -- Back Office ?>
<div class="d-flex justify-content-between align-items-center">
  <h1 class="section-title">Gestion des catégories</h1>
  <form action="index.php" method="get">
    <input type="hidden" name="controller" value="categorie">
    <input type="hidden" name="action" value="form">
    <button class="btn btn-dark" type="submit">+ Nouvelle catégorie</button>
  </form>
</div>

<table class="table table-hover bg-white">
  <thead><tr><th>Code</th><th>Nom</th><th>Description</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($categories as $cat): ?>
    <tr>
      <td><?= $cat['code'] ?></td>
      <td><?= $cat['nom'] ?></td>
      <td><?= $cat['description'] ?></td>
      <td class="text-end">
        <form action="index.php" method="get" class="d-inline">
          <input type="hidden" name="controller" value="categorie">
          <input type="hidden" name="action" value="form">
          <input type="hidden" name="code" value="<?= $cat['code'] ?>">
          <button class="btn btn-warning btn-sm" type="submit">Éditer</button>
        </form>
        <form action="index.php" method="post" class="d-inline" onsubmit="return confirm('Supprimer cette categorie ?')">
          <input type="hidden" name="controller" value="categorie">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="code" value="<?= $cat['code'] ?>">
          <button class="btn btn-danger btn-sm" type="submit">Supprimer</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
