# Script de demonstration video (5-10 min)

Preparer : WAMP demarre, base `myhome` importee (`database.sql`), site ouvert
(`php -S localhost:8000 -t public` ou http://localhost/myhome/public/).
Ouvrir aussi phpMyAdmin (onglet SQL) pour montrer la ligne de commande finale.

## Minute par minute

**0:00 — Accueil (30 s)**
Montrer le hero, les tuiles categories, la barre « Christmas Sale ».
Dire : « Recreation inspiree de homycasa.com, code original en MVC (pattern du cours). »
Pointer le compteur « Vous avez effectue X visite(s) » → **cookie `nbvisites`**.

**0:30 — AJAX (1 min 30)**
Changer la categorie dans le select, taper un mot (« sofa »), cocher « Promotions ».
La grille change **sans recharger la page**.
Dire : « `fetch()` + `response.json()` : `ProduitController::api()` renvoie du JSON
produit par une requete preparee ; l'affichage se fait en template literals. »
Ouvrir l'URL `index.php?controller=produit&action=api&categorie=1` dans un onglet :
montrer le JSON brut.

**2:00 — Detail + panier AJAX (1 min)**
Cliquer un produit → page detail. « Add to cart » depuis le catalogue :
le badge du panier (en haut) augmente **sans recharger** (fetch POST → JSON `{"nb":…}`).

**3:00 — Panier session (1 min 30)**
Ouvrir le panier : produit, prix, quantite, montant, total.
Boutons `-` / `+`, saisie directe, « Vider le panier », re-ajouter 2 produits.
Dire : « Le panier est `$_SESSION['panier']`, cote serveur, Exercice 4 du cours. »

**4:30 — Commande (1 min)**
Se connecter en client (`client@myhome.tn / client123`, cocher « se souvenir de moi »).
Valider la commande → confirmation. Ouvrir « Mes commandes » : statut « en attente ».
phpMyAdmin : montrer la ligne dans `commande` + `ligne_commande`, et le stock diminue.

**5:30 — Inscription (30 s, optionnel)**
Se deconnecter, creer un nouveau compte, constater la connexion automatique.

**6:00 — Back Office admin (2 min 30)**
Login admin (`admin@myhome.tn / admin123`) → arrive sur le **suivi des commandes**.
Choisir une date de livraison → Valider → message « E-mail envoye a … ».
Montrer « + Produit » (formulaire) et « Categories » : creer puis supprimer
un produit/categorie de test pour prouver le CRUD.

**8:30 — Code (1 min)**
Ouvrir `public/index.php` (controleur frontal, liste blanche),
`app/Controllers/Controller.php` (`render`/`redirect`),
`app/Models/ProduitModel.php` (`prepare/execute`).
Conclure : « MVC strict, PDO requetes preparees, sessions, cookies, AJAX/JSON. »

## Checklist avant l'enregistrement

- [ ] Base reinitialisee (`database.sql` re-importe) : stock et commandes propres.
- [ ] `DB_PORT` de `config/config.php` = port MySQL de la machine (3308 ici).
- [ ] Navigateur en plein ecran, zoom lisible, pas de notification visible.
- [ ] Chronometrer : viser 7-8 minutes.
