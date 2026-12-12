</main>

<footer class="site-footer mt-5">
  <div class="container py-4 d-flex flex-wrap justify-content-between gap-3">
    <div>
      <div class="logo logo-footer">MY<span>HOME</span></div>
      <small>Meubles &amp; Décoration — boutique en ligne </small>
    </div>
    <div class="d-flex gap-3 align-items-center">
      <a href="index.php?controller=produit&amp;action=index&amp;promo=1">Promotions</a>
      <a href="index.php?controller=panier&amp;action=index">Mon panier</a>
      <a href="index.php?controller=auth&amp;action=loginForm">Connexion</a>
    </div>
  </div>
</footer>

<?php if (empty($utilisateur) || $utilisateur['role'] !== 'admin'): ?>
<!-- Assistant d'achat : overlay facon Kekari AI (accueil -> conversation + produits -> tiroir panier) -->
<button id="chatBtn" class="chat-fab" type="button" aria-label="Ouvrir l'assistant d'achat"><span class="fab-label">Assistant MyHome</span><span class="fab-icon">&#10022;</span></button>

<div id="chatOverlay" class="chat-overlay d-none">
  <div class="chat-shell">
    <div class="chat-topbar">
      <span class="chat-brand">&#10022; Assistant MyHome</span>
      <span>
        <button id="chatCartBtn" class="chat-cart-btn" type="button">Panier <span id="chatCartCount" class="badge bg-dark"><?= $panierNb ?? 0 ?></span></button>
        <button id="chatClose" class="btn btn-light btn-sm" type="button">&times;</button>
      </span>
    </div>

    <!-- Etat 1 : accueil -->
    <div id="chatWelcome" class="chat-welcome">
      <div class="surtitle">&#10022; VOTRE ASSISTANT D'ACHAT</div>
      <h2>Que recherchez-vous ?</h2>
      <p>Décrivez ce qui compte pour vous, avec vos propres mots. Je retiens votre demande,
         j'explique les choix possibles et je vous aide à trouver la bonne option.</p>
      <span class="chat-pill">Tunisie · DT</span>
      <form id="chatWelcomeForm" class="chat-bigform">
        <input id="chatWelcomeInput" type="text" placeholder="Décrivez le produit, le budget, la taille, le style..." autocomplete="off">
        <button class="chat-send" type="submit" aria-label="Envoyer">&#8593;</button>
      </form>
      <div class="d-flex flex-wrap gap-1 justify-content-center">
        <button class="chat-chip" type="button" data-q="Je cherche un canapé pas cher">Un canapé pas cher</button>
        <button class="chat-chip" type="button" data-q="Un lit en bambou de moins de 300 DT">Un lit en bambou &lt; 300 DT</button>
        <button class="chat-chip" type="button" data-q="Montrez-moi les produits en promotion">Les promotions</button>
      </div>
    </div>

    <!-- Etat 2 : conversation (gauche) + produits correspondants (droite) -->
    <div id="chatMain" class="chat-main d-none">
      <aside class="chat-col">
        <div class="chat-col-top">
          <span>Tunisie · DT</span>
          <button id="chatReset" class="btn btn-link btn-sm p-0" type="button">Nouvelle conversation</button>
        </div>
        <div id="chatMessages" class="chat-messages"></div>
        <form id="chatForm" class="chat-inputbar">
          <input id="chatInput" class="form-control" type="text" placeholder="Posez une question ou précisez votre demande..." autocomplete="off">
          <button class="chat-send" type="submit" aria-label="Envoyer">&#8593;</button>
        </form>
        <p class="chat-hint">Précisez un budget (« moins de 500 DT »), demandez les promotions, ou affinez : « le moins cher », « plutôt en beige »...</p>
      </aside>
      <section class="chat-products">
        <div class="chat-matchbar">
          <span><span class="match-label">CE QUE JE RECHERCHE</span>
            <span id="chatMatchCount" class="chat-match-count">0 correspondance</span></span>
          <span id="chatInterpretation" class="chat-interpretation"></span>
        </div>
        <div id="chatProduits" class="chat-grid">
          <p class="text-muted">Décrivez votre besoin pour lancer la recherche.</p>
        </div>
      </section>
    </div>

    <!-- Tiroir panier -->
    <aside id="chatCartDrawer" class="chat-drawer d-none">
      <div class="d-flex justify-content-between align-items-center">
        <h3 class="mb-0">Votre panier</h3>
        <button id="chatCartClose" class="btn btn-light btn-sm" type="button">&times;</button>
      </div>
      <div id="chatCartItems"></div>
      <div id="chatCartTotals"></div>
      <div class="d-flex gap-2 mt-3">
        <a class="btn btn-outline-dark flex-fill" href="index.php?controller=panier&amp;action=index">Modifier le panier</a>
        <a class="btn btn-dark flex-fill" href="index.php?controller=panier&amp;action=index">Commander</a>
      </div>
    </aside>
  </div>
</div>

<script>
const chatOverlay = document.getElementById("chatOverlay");
const chatWelcome = document.getElementById("chatWelcome");
const chatMain = document.getElementById("chatMain");
const chatMessages = document.getElementById("chatMessages");
const chatProduits = document.getElementById("chatProduits");
const chatInput = document.getElementById("chatInput");
const chatDrawer = document.getElementById("chatCartDrawer");

function ouvrirChat() {
    chatOverlay.classList.remove("d-none");
    document.body.style.overflow = "hidden";
    document.getElementById("chatWelcomeInput").focus();
}
function fermerChat() {
    chatOverlay.classList.add("d-none");
    document.body.style.overflow = "";
}
// Deplacement au doigt / a la souris : glisser le bouton ou on veut.
// Un vrai deplacement (plus de 6 px) annule le clic ; la position est memorisee (cookie 30 jours).
const chatBtnEl = document.getElementById("chatBtn");
(function placerBouton() {
    try {
        const pos = JSON.parse(document.cookie.split("; ").find(function (c) { return c.startsWith("chat_pos="); })?.split("=").slice(1).join("=") || "null");
        if (pos && isFinite(pos.x) && isFinite(pos.y)) {
            chatBtnEl.style.left = pos.x + "px";
            chatBtnEl.style.top = pos.y + "px";
            chatBtnEl.style.right = "auto";
            chatBtnEl.style.bottom = "auto";
        }
    } catch (e) { /* position ignoree */ }
})();
let chatDeplacement = null;
chatBtnEl.addEventListener("pointerdown", function (e) {
    const r = chatBtnEl.getBoundingClientRect();
    chatDeplacement = { departX: e.clientX, departY: e.clientY, origX: r.left, origY: r.top, bouge: false };
    chatBtnEl.setPointerCapture(e.pointerId);
});
chatBtnEl.addEventListener("pointermove", function (e) {
    if (!chatDeplacement) { return; }
    const dx = e.clientX - chatDeplacement.departX;
    const dy = e.clientY - chatDeplacement.departY;
    if (Math.abs(dx) + Math.abs(dy) > 6) { chatDeplacement.bouge = true; }
    if (chatDeplacement.bouge) {
        chatBtnEl.classList.add("en-cours-de-deplacement");
        const maxX = window.innerWidth - chatBtnEl.offsetWidth;
        const maxY = window.innerHeight - chatBtnEl.offsetHeight;
        chatBtnEl.style.left = Math.max(0, Math.min(maxX, chatDeplacement.origX + dx)) + "px";
        chatBtnEl.style.top = Math.max(0, Math.min(maxY, chatDeplacement.origY + dy)) + "px";
        chatBtnEl.style.right = "auto";
        chatBtnEl.style.bottom = "auto";
    }
});
chatBtnEl.addEventListener("pointerup", function () {
    if (!chatDeplacement) { return; }
    chatBtnEl.classList.remove("en-cours-de-deplacement");
    if (chatDeplacement.bouge) {
        const r = chatBtnEl.getBoundingClientRect();
        document.cookie = "chat_pos=" + encodeURIComponent(JSON.stringify({ x: Math.round(r.left), y: Math.round(r.top) })) + "; max-age=" + (86400 * 30) + "; path=/";
        chatBtnEl.dataset.venaitDeBouger = "1";
    }
    chatDeplacement = null;
});
chatBtnEl.addEventListener("pointercancel", function () {
    chatBtnEl.classList.remove("en-cours-de-deplacement");
    chatDeplacement = null;
});
chatBtnEl.addEventListener("click", function (e) {
    // Apres un glisser, le navigateur declenche quand meme un clic : on l'ignore.
    if (chatBtnEl.dataset.venaitDeBouger) {
        delete chatBtnEl.dataset.venaitDeBouger;
        e.preventDefault();
        e.stopImmediatePropagation();
        return;
    }
    ouvrirChat();
});
document.getElementById("chatClose").addEventListener("click", fermerChat);
document.getElementById("chatReset").addEventListener("click", function () {
    chatMessages.innerHTML = "";
    chatProduits.innerHTML = '<p class="text-muted">Décrivez votre besoin pour lancer la recherche.</p>';
    document.getElementById("chatMatchCount").textContent = "0 correspondance";
    document.getElementById("chatInterpretation").textContent = "";
    chatMain.classList.add("d-none");
    chatWelcome.classList.remove("d-none");
    chargerPanier();
});

function echapperChat(txt) {
    return String(txt).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
}
function ajouterMessage(texte, classe) {
    const div = document.createElement("div");
    div.className = "chat-msg " + classe;
    // Le modele IA peut repondre en markdown : on retire les ** pour un affichage propre
    div.textContent = classe === "chat-bot" ? String(texte).replace(/\*\*/g, "").replace(/`/g, "") : texte;
    chatMessages.appendChild(div);
    chatMessages.scrollTop = chatMessages.scrollHeight;
    return div;
}
function afficherProduitsChat(produits) {
    document.getElementById("chatMatchCount").textContent =
        produits.length + (produits.length > 1 ? " correspondances" : " correspondance");
    if (produits.length === 0) {
        chatProduits.innerHTML = '<p class="text-muted">Aucun produit à afficher pour le moment.</p>';
        return;
    }
    chatProduits.innerHTML = produits.map(function (p) {
        return `
        <article class="chat-card2">
          <div class="chat-img"><img loading="lazy" src="${echapperChat(p.photo)}" alt="${echapperChat(p.designation)}"></div>
          <div class="chat-body">
            <span class="chat-card-cat">${echapperChat(p.nom_categorie)}</span>
            <h3>${echapperChat(p.designation)}</h3>
            <div>${p.promotion == 1 && p.prix_barre ? '<span class="price-old">' + p.prix_barre + ' DT</span> ' : ''}<strong class="price">${p.prix} DT</strong>
              ${p.promotion == 1 ? '<span class="badge-promo">Promo</span>' : ''}${p.est_nouveau_affichage == 1 ? ' <span class="badge-nouveau">Nouveau</span>' : ''}</div>
            <div class="d-flex gap-1 mt-auto">
              <a class="btn btn-outline-secondary btn-sm" href="index.php?controller=produit&action=detail&code=${p.code}">Voir détail</a>
              <form class="chat-ajout" action="index.php" method="post">
                <input type="hidden" name="controller" value="panier">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="code" value="${p.code}">
                <button class="btn btn-add btn-sm" type="submit" ${p.qte <= 0 ? 'disabled' : ''}>${p.qte <= 0 ? 'Rupture de stock' : 'Ajouter au panier'}</button>
              </form>
            </div>
          </div>
        </article>`;
    }).join("");
}
async function envoyerQuestion(question) {
    chatWelcome.classList.add("d-none");
    chatMain.classList.remove("d-none");
    ajouterMessage(question, "chat-user");
    const attente = ajouterMessage("L'assistant réfléchit...", "chat-bot");
    try {
        const fd = new FormData();
        fd.append("controller", "chat");
        fd.append("action", "repondre");
        fd.append("message", question);
        const response = await fetch("index.php", { method: "POST", body: fd });
        if (!response.ok) { throw new Error("Erreur HTTP " + response.status); }
        const data = await response.json();
        attente.remove();
        ajouterMessage(data.message, "chat-bot");
        document.getElementById("chatInterpretation").textContent = data.interpretation || "";
        afficherProduitsChat(data.produits || []);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    } catch (erreur) {
        attente.remove();
        ajouterMessage("Désolé, une erreur est survenue : " + erreur.message, "chat-bot");
    }
}
document.getElementById("chatWelcomeForm").addEventListener("submit", function (e) {
    e.preventDefault();
    const input = document.getElementById("chatWelcomeInput");
    const question = input.value.trim();
    if (question === "") { return; }
    input.value = "";
    envoyerQuestion(question);
});
document.getElementById("chatForm").addEventListener("submit", function (e) {
    e.preventDefault();
    const question = chatInput.value.trim();
    if (question === "") { return; }
    chatInput.value = "";
    envoyerQuestion(question);
});
document.querySelectorAll(".chat-chip").forEach(function (chip) {
    chip.addEventListener("click", function () { envoyerQuestion(chip.dataset.q); });
});

// Tiroir panier : contenu lu en AJAX (panier&action=resume)
async function chargerPanier() {
    const zone = document.getElementById("chatCartItems");
    const totaux = document.getElementById("chatCartTotals");
    try {
        const response = await fetch("index.php?controller=panier&action=resume");
        if (!response.ok) { throw new Error("Erreur HTTP " + response.status); }
        const data = await response.json();
        document.getElementById("chatCartCount").textContent = data.nb;
        if (!data.lignes || data.lignes.length === 0) {
            zone.innerHTML = '<p class="text-muted mt-3">Votre panier est vide.</p>';
            totaux.innerHTML = "";
            return;
        }
        zone.innerHTML = data.lignes.map(function (l) {
            return `<div class="chat-drawer-item">
              <img src="${echapperChat(l.photo)}" alt="">
              <div style="flex:1">
                <div style="font-size:.9rem;line-height:1.3">${echapperChat(l.designation)}</div>
                <small class="text-muted">Quantité ${l.qte} · ${l.prix} DT</small>
              </div>
              <strong>${Number(l.montant).toFixed(2)} DT</strong>
            </div>`;
        }).join("");
        totaux.innerHTML = `
          <div class="d-flex justify-content-between mt-3"><span>Sous-total</span><span>${Number(data.sousTotal).toFixed(2)} DT</span></div>
          ${data.remise > 0 ? `<div class="d-flex justify-content-between text-success"><span>Remise Black Friday (-${data.pourcentage} %)</span><span>-${Number(data.remise).toFixed(2)} DT</span></div>` : ""}
          <div class="d-flex justify-content-between border-top pt-2 mt-2 fs-5"><strong>Total à payer</strong><strong class="price">${Number(data.totalAPayer).toFixed(2)} DT</strong></div>`;
    } catch (erreur) {
        zone.innerHTML = '<p class="text-muted mt-3">Erreur de chargement du panier.</p>';
        totaux.innerHTML = "";
    }
}
document.getElementById("chatCartBtn").addEventListener("click", function () {
    chatDrawer.classList.remove("d-none");
    chargerPanier();
});
document.getElementById("chatCartClose").addEventListener("click", function () {
    chatDrawer.classList.add("d-none");
});

// Ajout au panier depuis une carte du chat : meme endpoint AJAX que le catalogue
document.addEventListener("submit", async function (evenement) {
    if (!evenement.target.classList.contains("chat-ajout")) { return; }
    evenement.preventDefault();
    try {
        const response = await fetch(evenement.target.action, {
            method: "POST",
            body: new FormData(evenement.target),
            headers: { "X-Requested-With": "XMLHttpRequest" }
        });
        if (!response.ok) { throw new Error("Erreur HTTP " + response.status); }
        const data = await response.json();
        const badge = document.getElementById("panierNb");
        if (badge) { badge.textContent = data.nb; }
        document.getElementById("chatCartCount").textContent = data.nb;
        ajouterMessage("Produit ajouté au panier.", "chat-bot");
        if (!chatDrawer.classList.contains("d-none")) { chargerPanier(); }
    } catch (erreur) {
        evenement.target.submit();
    }
});
</script>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
