<?php // app/Views/categories/form.php ?>
<h1 class="section-title"><?= $title ?></h1>

<form action="index.php" method="post" class="row g-3" style="max-width:640px">
  <input type="hidden" name="controller" value="categorie">
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="code" value="<?= $categorie['code'] ?? '' ?>">

  <div class="col-12">
    <label class="form-label" for="nom">Nom *</label>
    <input class="form-control" id="nom" name="nom" required value="<?= $categorie['nom'] ?? '' ?>">
  </div>
  <div class="col-12">
    <label class="form-label" for="description">Description</label>
    <textarea class="form-control" id="description" name="description" rows="3"><?= $categorie['description'] ?? '' ?></textarea>
  </div>
  <div class="col-12">
    <button class="btn btn-dark" type="submit">Enregistrer</button>
    <a class="btn btn-link" href="index.php?controller=categorie&amp;action=index">Annuler</a>
  </div>
</form>
