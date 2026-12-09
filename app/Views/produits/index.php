<?php // app/Views/produits/index.php -- Vue : uniquement de l'affichage (aucun SQL, aucun $_POST) ?>

<!-- Hero (inspire de homycasa.com : "Home for Christmas, at Black Friday Prices") -->
<section class="hero mb-4">
  <img src="assets/img/hero-living.jpg" alt="Salon lumineux avec canape et plantes">
  <div class="hero-text">
    <h1>Home for Christmas, at Black Friday Prices</h1>
    <p>Shop sofas, dining and bedroom favorites — sale applied at checkout.</p>
    <a class="btn btn-dark" href="index.php?controller=produit&amp;action=index&amp;categorie=1">Shop Sofas &amp; Sectionals</a>
  </div>
</section>

<!-- Tuiles categories (comme les sections homycasa) -->
<div class="row g-3 mb-5">
  <div class="col-md-4">
    <a class="cat-tile" href="index.php?controller=produit&amp;action=index&amp;categorie=1">
      <img src="assets/img/cat-sofa.jpg" alt="Canapes">
      <span class="tile-label">Sofas &amp; Sectionals — Save up to $1200</span>
    </a>
  </div>
  <div class="col-md-4">
    <a class="cat-tile" href="index.php?controller=produit&amp;action=index&amp;categorie=2">
      <img src="assets/img/cat-dining.jpg" alt="Salle a manger">
      <span class="tile-label">Dining Chairs — Extra 15% Off</span>
    </a>
  </div>
  <div class="col-md-4">
    <a class="cat-tile" href="index.php?controller=produit&amp;action=index&amp;categorie=3">
      <img src="assets/img/cat-bathroom.jpg" alt="Salle de bain">
      <span class="tile-label">Bed &amp; Bath — Save up to 41%</span>
    </a>
  </div>
</div>

<h2 class="section-title">Year-End Clearance Finds</h2>

<!-- Barre de recherche : filtre AJAX sans recharger la page (cours AJAX Partie B) -->
<div class="toolbar mb-4">
  <div class="row g-3 align-items-end">
    <div class="col-md-4">
      <label class="form-label" for="selCategorie">Categorie</label>
      <select id="selCategorie" class="form-select" onchange="chercherProduits()">
        <option value="0">Toutes les categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= $cat['code'] ?>" <?= ($codeCat == $cat['code']) ? 'selected' : '' ?>>
            <?= $cat['nom'] ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-5">
      <label class="form-label" for="txtRecherche">Rechercher un produit</label>
      <input id="txtRecherche" class="form-control" type="text" placeholder="Ex : sofa, velvet, bed..."
             oninput="chercherProduits()">
    </div>
    <div class="col-md-3 form-check ps-5 pb-2">
      <input id="chkPromo" class="form-check-input" type="checkbox" <?= $promo ? 'checked' : '' ?>
             onchange="chercherProduits()">
      <label class="form-check-label" for="chkPromo">Promotions seulement</label>
    </div>
  </div>
</div>

<!-- Zone mise a jour par AJAX (au chargement : rendue par PHP, puis remplacee par fetch) -->
<div id="resultat" class="row g-4" data-admin="<?= (!empty($utilisateur) && $utilisateur['role'] === 'admin') ? 1 : 0 ?>">
  <?php foreach ($produits as $p): ?>
    <div class="col-sm-6 col-lg-3">
      <article class="product-card">
        <a href="index.php?controller=produit&amp;action=detail&amp;code=<?= $p['code'] ?>">
          <img loading="lazy" src="<?= $p['photo'] ?>" alt="<?= $p['designation'] ?>">
        </a>
        <div class="card-body">
          <?php if ($p['promotion']): ?><span><span class="badge-promo">Promo</span></span><?php endif; ?>
          <span class="cat-name"><?= $p['nom_categorie'] ?></span>
          <a class="designation" href="index.php?controller=produit&amp;action=detail&amp;code=<?= $p['code'] ?>"><?= $p['designation'] ?></a>
          <div><span class="price"><?= $p['prix'] ?> DT</span></div>
          <form class="form-ajout mt-auto" action="index.php" method="post">
            <input type="hidden" name="controller" value="panier">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="code" value="<?= $p['code'] ?>">
            <button class="btn btn-add" type="submit" <?= $p['qte'] <= 0 ? 'disabled' : '' ?>>
              <?= $p['qte'] <= 0 ? 'Stock epuise' : 'Add to cart' ?>
            </button>
          </form>
          <?php if (!empty($utilisateur) && $utilisateur['role'] === 'admin'): ?>
            <div class="d-flex gap-2">
              <form action="index.php" method="get">
                <input type="hidden" name="controller" value="produit">
                <input type="hidden" name="action" value="form">
                <input type="hidden" name="code" value="<?= $p['code'] ?>">
                <button class="btn btn-warning btn-sm" type="submit">Editer</button>
              </form>
              <form action="index.php" method="post" onsubmit="return confirm('Supprimer ce produit ?')">
                <input type="hidden" name="controller" value="produit">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="code" value="<?= $p['code'] ?>">
                <button class="btn btn-danger btn-sm" type="submit">Suppr.</button>
              </form>
            </div>
          <?php endif; ?>
        </div>
      </article>
    </div>
  <?php endforeach; ?>
</div>
<?php if (empty($produits)): ?>
  <p id="aucunProduit" class="mt-3">Aucun produit trouve.</p>
<?php endif; ?>

<script>
// ---------- AJAX (cours, Partie B : JSON) ----------
// Echapper les donnees avant innerHTML (protection XSS, diapo du cours)
function echapper(txt) {
    return String(txt).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
}

function afficherProduits(produits) {
    const admin = document.getElementById("resultat").dataset.admin === "1";
    let cartes = "";
    for (const p of produits) {
        const boutonAdmin = admin ? `
            <div class="d-flex gap-2">
              <form action="index.php" method="get">
                <input type="hidden" name="controller" value="produit">
                <input type="hidden" name="action" value="form">
                <input type="hidden" name="code" value="${p.code}">
                <button class="btn btn-warning btn-sm" type="submit">Editer</button>
              </form>
              <form action="index.php" method="post" onsubmit="return confirm('Supprimer ce produit ?')">
                <input type="hidden" name="controller" value="produit">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="code" value="${p.code}">
                <button class="btn btn-danger btn-sm" type="submit">Suppr.</button>
              </form>
            </div>` : "";
        cartes += `
        <div class="col-sm-6 col-lg-3">
          <article class="product-card">
            <a href="index.php?controller=produit&action=detail&code=${p.code}">
              <img loading="lazy" src="${echapper(p.photo)}" alt="${echapper(p.designation)}">
            </a>
            <div class="card-body">
              ${p.promotion == 1 ? '<span><span class="badge-promo">Promo</span></span>' : ''}
              <span class="cat-name">${echapper(p.nom_categorie)}</span>
              <a class="designation" href="index.php?controller=produit&action=detail&code=${p.code}">${echapper(p.designation)}</a>
              <div><span class="price">${p.prix} DT</span></div>
              <form class="form-ajout mt-auto" action="index.php" method="post">
                <input type="hidden" name="controller" value="panier">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="code" value="${p.code}">
                <button class="btn btn-add" type="submit" ${p.qte <= 0 ? 'disabled' : ''}>
                  ${p.qte <= 0 ? 'Stock epuise' : 'Add to cart'}
                </button>
              </form>
              ${boutonAdmin}
            </div>
          </article>
        </div>`;
    }
    document.getElementById("resultat").innerHTML =
        cartes || '<p class="mt-3">Aucun produit trouve.</p>';
}

async function chercherProduits() {
    try {
        const params = new URLSearchParams({
            controller: "produit",
            action: "api",
            categorie: document.getElementById("selCategorie").value,
            q: document.getElementById("txtRecherche").value.trim(),
            promo: document.getElementById("chkPromo").checked ? 1 : 0,
        });
        const url = "index.php?" + params.toString();
        const response = await fetch(url);
        if (!response.ok) {
            throw new Error("Erreur HTTP " + response.status);
        }
        const produits = await response.json();   // le serveur a renvoye du JSON
        afficherProduits(produits);
    } catch (erreur) {
        document.getElementById("resultat").innerHTML = "Erreur : " + erreur.message;
    }
}

// Ajout au panier SANS recharger la page : on intercepte le submit des formulaires .form-ajout
document.addEventListener("submit", async function (evenement) {
    if (!evenement.target.classList.contains("form-ajout")) return;
    evenement.preventDefault();
    try {
        const response = await fetch(evenement.target.action, {
            method: "POST",
            body: new FormData(evenement.target),
            headers: { "X-Requested-With": "XMLHttpRequest" }
        });
        if (!response.ok) throw new Error("Erreur HTTP " + response.status);
        const data = await response.json();
        document.getElementById("panierNb").textContent = data.nb; // badge panier mis a jour
    } catch (erreur) {
        evenement.target.submit(); // en cas d'erreur reseau, le formulaire POST classique prend le relais
    }
});

// Au chargement, la grille est deja rendue par PHP ; ce premier fetch demontre l'AJAX immediatement
chercherProduits();
</script>
