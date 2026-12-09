<?php // app/Views/produits/form.php -- formulaire Back Office (ajout / modification) ?>
<h1 class="section-title"><?= $title ?></h1>

<form action="index.php" method="post" class="row g-3" style="max-width:720px">
  <input type="hidden" name="controller" value="produit">
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="code" value="<?= $produit['code'] ?? '' ?>">

  <div class="col-12">
    <label class="form-label" for="designation">Designation *</label>
    <input class="form-control" id="designation" name="designation" required
           value="<?= $produit['designation'] ?? '' ?>">
  </div>
  <div class="col-md-4">
    <label class="form-label" for="prix">Prix (DT) *</label>
    <input class="form-control" id="prix" name="prix" type="number" step="0.01" min="0" required
           value="<?= $produit['prix'] ?? '' ?>">
  </div>
  <div class="col-md-4">
    <label class="form-label" for="qte">Quantite en stock</label>
    <input class="form-control" id="qte" name="qte" type="number" min="0"
           value="<?= $produit['qte'] ?? 0 ?>">
  </div>
  <div class="col-md-4">
    <label class="form-label" for="code_categorie">Categorie *</label>
    <select class="form-select" id="code_categorie" name="code_categorie" required>
      <option value="">-- Choisir --</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= $cat['code'] ?>"
          <?= (isset($produit) && $produit['code_categorie'] == $cat['code']) ? 'selected' : '' ?>>
          <?= $cat['nom'] ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-12">
    <label class="form-label" for="photo">Photo (URL de l'image)</label>
    <input class="form-control" id="photo" name="photo" placeholder="https://... ou assets/img/..."
           value="<?= $produit['photo'] ?? '' ?>">
  </div>
  <div class="col-md-6 form-check ps-5">
    <input class="form-check-input" type="checkbox" id="disponible" name="disponible"
           <?= (!isset($produit) || $produit['disponible']) ? 'checked' : '' ?>>
    <label class="form-check-label" for="disponible">Disponible</label>
  </div>
  <div class="col-md-6 form-check ps-5">
    <input class="form-check-input" type="checkbox" id="promotion" name="promotion"
           <?= (isset($produit) && $produit['promotion']) ? 'checked' : '' ?>>
    <label class="form-check-label" for="promotion">En promotion</label>
  </div>
  <div class="col-12">
    <button class="btn btn-dark" type="submit">Enregistrer</button>
    <a class="btn btn-link" href="index.php?controller=produit&amp;action=index">Annuler</a>
  </div>
</form>
