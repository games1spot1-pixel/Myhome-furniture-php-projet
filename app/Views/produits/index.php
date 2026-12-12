<?php // app/Views/produits/index.php -- Vue : uniquement de l'affichage (aucun SQL, aucun $_POST) ?>

<!-- Hero video (remplace les anciennes images) : lecture automatique, muette, en boucle -->
<section class="hero mb-4">
  <video autoplay muted loop playsinline preload="auto"
         poster="assets/img/hero-living.jpg"
         aria-label="Video de presentation de la boutique">
    <source src="assets/video/myhome.mp4" type="video/mp4">
  </video>
  <div class="hero-text">
    <h1>Notre Catalogue</h1>
    <p>Découvrez nos produits pour votre maison.</p>
  </div>
</section>

<h2 id="nos-produits" class="section-title">Nos produits</h2>

<!-- Barre de recherche : filtre AJAX sans recharger la page (cours AJAX Partie B) -->
<div class="toolbar mb-4">
  <div class="row g-3 align-items-end">
    <div class="col-md-4">
      <label class="form-label" for="selCategorie">Catégorie</label>
      <select id="selCategorie" class="form-select" onchange="chercherProduits()">
        <option value="0">Toutes les catégories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= $cat['code'] ?>" <?= ($codeCat == $cat['code']) ? 'selected' : '' ?>>
            <?= $cat['nom'] ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-5">
      <label class="form-label" for="txtRecherche">Rechercher un produit</label>
      <input id="txtRecherche" class="form-control" type="text" placeholder="Ex : canapé, velours, lit..."
             oninput="chercherProduits()">
    </div>
    <div class="col-md-3 form-check ps-md-5 pb-2">
      <input id="chkPromo" class="form-check-input" type="checkbox" <?= $promo ? 'checked' : '' ?>
             onchange="chercherProduits()">
      <label class="form-check-label" for="chkPromo">Promotions seulement</label>
      <div class="mt-1">
        <input id="chkNouveau" class="form-check-input" type="checkbox" <?= ($nouveau ?? 0) ? 'checked' : '' ?>
               onchange="document.getElementById('resultat').dataset.nouveau = this.checked ? 1 : 0; chercherProduits()">
        <label class="form-check-label" for="chkNouveau">Nouveautés seulement</label>
      </div>
    </div>
  </div>
</div>

<!-- Zone mise a jour par AJAX (au chargement : rendue par PHP, puis remplacee par fetch) -->
<div id="resultat" class="row g-4" data-admin="<?= (!empty($utilisateur) && $utilisateur['role'] === 'admin') ? 1 : 0 ?>" data-nouveau="<?= $nouveau ?? 0 ?>">
  <?php foreach ($produits as $p): ?>
    <div class="col-sm-6 col-lg-3">
      <article class="product-card">
        <a href="index.php?controller=produit&amp;action=detail&amp;code=<?= $p['code'] ?>">
          <img loading="lazy" src="<?= $p['photo'] ?>" alt="<?= $p['designation'] ?>">
        </a>
        <div class="card-body">
          <span>
            <?php if ($p['promotion']): ?><span class="badge-promo">Promo</span><?php endif; ?>
            <?php if ($p['est_nouveau_affichage']): ?><span class="badge-nouveau">Nouveau</span><?php endif; ?>
          </span>
          <span class="cat-name"><?= $p['nom_categorie'] ?></span>
          <a class="designation" href="index.php?controller=produit&amp;action=detail&amp;code=<?= $p['code'] ?>"><?= $p['designation'] ?></a>
          <div>
            <?php if ($p['promotion'] && !empty($p['prix_barre'])): ?><span class="price-old"><?= $p['prix_barre'] ?> DT</span> <?php endif; ?>
            <span class="price"><?= $p['prix'] ?> DT</span>
          </div>
          <?php if (empty($utilisateur) || $utilisateur['role'] !== 'admin'): ?>
          <form class="form-ajout mt-auto" action="index.php" method="post">
            <input type="hidden" name="controller" value="panier">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="code" value="<?= $p['code'] ?>">
            <button class="btn btn-add" type="submit" <?= $p['qte'] <= 0 ? 'disabled' : '' ?>>
              <?= $p['qte'] <= 0 ? 'Rupture de stock' : 'Ajouter au panier' ?>
            </button>
          </form>
          <?php endif; ?>
          <?php if (!empty($utilisateur) && $utilisateur['role'] === 'admin'): ?>
            <div class="d-flex gap-2">
              <form action="index.php" method="get">
                <input type="hidden" name="controller" value="produit">
                <input type="hidden" name="action" value="form">
                <input type="hidden" name="code" value="<?= $p['code'] ?>">
                <button class="btn btn-warning btn-sm" type="submit">Éditer</button>
              </form>
              <form action="index.php" method="post" onsubmit="return confirm('Supprimer ce produit ?')">
                <input type="hidden" name="controller" value="produit">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="code" value="<?= $p['code'] ?>">
                <button class="btn btn-danger btn-sm" type="submit">Supprimer</button>
              </form>
            </div>
          <?php endif; ?>
        </div>
      </article>
    </div>
  <?php endforeach; ?>
</div>
<?php if (empty($produits)): ?>
  <p id="aucunProduit" class="mt-3">Aucun produit trouvé.</p>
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
                <button class="btn btn-warning btn-sm" type="submit">Éditer</button>
              </form>
              <form action="index.php" method="post" onsubmit="return confirm('Supprimer ce produit ?')">
                <input type="hidden" name="controller" value="produit">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="code" value="${p.code}">
                <button class="btn btn-danger btn-sm" type="submit">Supprimer</button>
              </form>
            </div>` : "";
        const boutonAjout = admin ? "" : `
              <form class="form-ajout mt-auto" action="index.php" method="post">
                <input type="hidden" name="controller" value="panier">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="code" value="${p.code}">
                <button class="btn btn-add" type="submit" ${p.qte <= 0 ? 'disabled' : ''}>
                  ${p.qte <= 0 ? 'Rupture de stock' : 'Ajouter au panier'}
                </button>
              </form>`;
        cartes += `
        <div class="col-sm-6 col-lg-3">
          <article class="product-card">
            <a href="index.php?controller=produit&action=detail&code=${p.code}">
              <img loading="lazy" src="${echapper(p.photo)}" alt="${echapper(p.designation)}">
            </a>
            <div class="card-body">
              <span>${p.promotion == 1 ? '<span class="badge-promo">Promo</span>' : ''}${p.est_nouveau_affichage == 1 ? ' <span class="badge-nouveau">Nouveau</span>' : ''}</span>
              <span class="cat-name">${echapper(p.nom_categorie)}</span>
              <a class="designation" href="index.php?controller=produit&action=detail&code=${p.code}">${echapper(p.designation)}</a>
              <div>${p.promotion == 1 && p.prix_barre ? '<span class="price-old">' + p.prix_barre + ' DT</span> ' : ''}<span class="price">${p.prix} DT</span></div>
              ${boutonAjout}
              ${boutonAdmin}
            </div>
          </article>
        </div>`;
    }
    document.getElementById("resultat").innerHTML =
        cartes || '<p class="mt-3">Aucun produit trouvé.</p>';
}

async function chercherProduits() {
    try {
        const params = new URLSearchParams({
            controller: "produit",
            action: "api",
            categorie: document.getElementById("selCategorie").value,
            q: document.getElementById("txtRecherche").value.trim(),
            promo: document.getElementById("chkPromo").checked ? 1 : 0,
            nouveau: document.getElementById("resultat").dataset.nouveau || 0,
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

// Feedback visible pour le visiteur : quand il clique une categorie dans la navigation
// (ou Nouveautes/Promotions), on APPLIQUE le filtre (select/cases synchronises + AJAX),
// puis on descend doux vers la section. Lien natif (#nos-produits) conserve en secours.
document.querySelectorAll('.site-nav a[href*="#nos-produits"]').forEach(function (lien) {
    lien.addEventListener("click", function (e) {
        const params = new URL(lien.href).searchParams;
        const zone = document.getElementById("resultat");
        // Synchroniser les controles du catalogue avec le lien clique
        document.getElementById("selCategorie").value = params.get("categorie") || "0";
        document.getElementById("chkPromo").checked = params.get("promo") === "1";
        document.getElementById("chkNouveau").checked = params.get("nouveau") === "1";
        zone.dataset.nouveau = document.getElementById("chkNouveau").checked ? 1 : 0;
        chercherProduits();
        const cible = document.getElementById("nos-produits");
        if (cible) {
            e.preventDefault();
            cible.scrollIntoView({ behavior: "smooth", block: "start" });
            history.pushState(null, "", lien.href);
        }
    });
});
</script>
