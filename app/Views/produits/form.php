<?php // app/Views/produits/form.php -- formulaire Back Office (ajout / modification) ?>
<h1 class="section-title"><?= $title ?></h1>

<form action="index.php" method="post" enctype="multipart/form-data" class="row g-3" style="max-width:720px">
  <input type="hidden" name="controller" value="produit">
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="code" value="<?= $produit['code'] ?? '' ?>">

  <div class="col-12">
    <label class="form-label" for="designation">Désignation *</label>
    <input class="form-control" id="designation" name="designation" required
           value="<?= $produit['designation'] ?? '' ?>">
  </div>
  <div class="col-12">
    <label class="form-label" for="description">Description du produit</label>
    <textarea class="form-control" id="description" name="description" rows="4"
      placeholder="Matière, places assises, usage, style... (aussi utilisée par l'assistant d'achat)"><?= $produit['description'] ?? '' ?></textarea>
  </div>
  <div class="col-md-4">
    <label class="form-label" for="prix">Prix (DT) *</label>
    <input class="form-control" id="prix" name="prix" type="number" step="0.01" min="0" required
           value="<?= $produit['prix'] ?? '' ?>">
  </div>
  <div class="col-md-4">
    <label class="form-label" for="prix_barre">Prix d'origine (DT, si promotion)</label>
    <input class="form-control" id="prix_barre" name="prix_barre" type="number" step="0.01" min="0"
           value="<?= $produit['prix_barre'] ?? '' ?>">
    <div class="form-text">Affiché barré à côté du prix quand « En promotion » est coché (doit être supérieur au prix).</div>
  </div>
  <div class="col-md-4">
    <label class="form-label" for="qte">Quantité en stock</label>
    <input class="form-control" id="qte" name="qte" type="number" min="0"
           value="<?= $produit['qte'] ?? 0 ?>">
  </div>
  <div class="col-md-4">
    <label class="form-label" for="code_categorie">Catégorie *</label>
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
    <label class="form-label" for="photo_fichier">Photo du produit (charger un fichier)</label>
    <input class="form-control" id="photo_fichier" name="photo_fichier" type="file" accept="image/*">
    <div class="form-text">Image JPG, PNG, WebP ou GIF (2 Mo max). Si un fichier est chargé, il remplace l'URL ci-dessous.</div>
  </div>
  <div class="col-12">
    <label class="form-label" for="photo">ou Photo (URL de l'image)</label>
    <input class="form-control" id="photo" name="photo" placeholder="https://... ou assets/img/..."
           value="<?= $produit['photo'] ?? '' ?>">
  </div>
  <div class="col-12">
    <p class="form-text mb-0">Disponibilité : automatique selon le stock (disponible si quantité &gt; 0).</p>
  </div>
  <div class="col-md-4 form-check ps-5">
    <input class="form-check-input" type="checkbox" id="promotion" name="promotion"
           <?= (isset($produit) && $produit['promotion']) ? 'checked' : '' ?>>
    <label class="form-check-label" for="promotion">En promotion</label>
  </div>
  <div class="col-md-4 form-check ps-5">
    <input class="form-check-input" type="checkbox" id="est_nouveau" name="est_nouveau"
           <?= (isset($produit) && $produit['est_nouveau']) ? 'checked' : '' ?>>
    <label class="form-check-label" for="est_nouveau">Forcer le badge « Nouveau »</label>
  </div>
  <div class="col-12">
    <p class="form-text mb-0">Nouveauté automatique : badge « Nouveau » pendant 30 jours après la création du produit (cette case le force en permanence).</p>
  </div>
  <div class="col-12">
    <button class="btn btn-dark" type="submit">Enregistrer</button>
    <a class="btn btn-link" href="index.php?controller=produit&amp;action=index">Annuler</a>
  </div>
</form>
