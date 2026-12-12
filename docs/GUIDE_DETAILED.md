# MyHome — Guide de soutenance DÉTAILLÉ (tout comprendre, pas juste réciter)

> Objectif : que tu puisses expliquer **chaque fichier, chaque mécanisme, chaque ligne importante**
> comme si tu l'avais écrit toi-même. Lis-le dans l'ordre : §1 pose le décor, §2 explique le voyage
> d'une requête, §3 ouvre chaque fichier, §4 dissèque les codes signatures, §5 donne les réponses
> orales aux questions probables de l'enseignante, §6 liste les pièges assumés, §7 les commandes.

---

## 1. Le projet en une phrase, et le vocabulaire minimum

**MyHome** est une boutique de meubles en ligne (inspirée de homycasa.com) en **PHP + MySQL**,
organisée en **MVC** (Modèle-Vue-Contrôleur), avec un **Back Office** (administration) et un
**Front Office** (client). Les mots à replacer dans ta présentation :

- **MVC** : on sépare trois rôles — le **Modèle** (les données et le SQL), la **Vue** (le HTML),
  le **Contrôleur** (la logique qui reçoit la demande, appelle le modèle, choisit la vue).
- **Contrôleur frontal** : un seul fichier d'entrée (`public/index.php`) par lequel passe **toutes** — 📍 `public/index.php:1`
  les requêtes. C'est le pattern du chapitre 4 du cours.
- **PDO** : l'extension PHP d'accès aux bases de données. On l'utilise en mode **exceptions**
  (`ERRMODE_EXCEPTION`) et avec des **requêtes préparées** (`prepare`/`execute`).
- **Session** : des données stockées **côté serveur**, identifiées par un cookie `PHPSESSID`.
- **Cookie** : un petit fichier texte **côté client** (navigateur), envoyé par le serveur.
- **AJAX** : échanger avec le serveur **sans recharger la page** (ici : `fetch()` + JSON).
- **Requête préparée** : une requête SQL compilée d'abord (modèle), dont les valeurs sont liées
  ensuite → protection contre l'injection SQL.

---

## 2. Le voyage d'une requête (à savoir réciter en 30 secondes)

Exemple concret : un client choisit « Canapés » dans la navigation.

1. **Le navigateur** envoie `GET /index.php?controller=produit&action=index&categorie=1`
   (+ les cookies : `PHPSESSID` et `nbvisites` si présents).
2. **`public/index.php`** (contrôleur frontal) démarre via `require init.php` (session + — 📍 `public/index.php:1`
   autoloading), lit `controller=produit`, `action=index`, vérifie la liste blanche, instancie
   `ProduitController` et appelle `index()`.
3. **`ProduitController::index (app/Controllers/ProduitController.php:8)()`** lit `$_GET['categorie'] = 1`, puis demande les produits au modèle. Il ne contient **aucun SQL**.
4. **`ProduitModel::search (app/Models/ProduitModel.php:31)(1, '', 0)`** exécute une requête préparée avec jointure sur
   `categorie` et retourne un tableau PHP de produits disponibles.
5. Le contrôleur appelle `render('produits/index', ['produits' => …, 'categories' => …])`.
6. **`Controller::render (app/Controllers/Controller.php:7)()`** fait `extract($data)` : les clés deviennent des variables
   (`$produits`, `$categories`…) disponibles dans la vue. Il inclut ensuite
   `header.php` → la vue → `footer.php`.
7. **La vue** affiche le HTML (hero vidéo, barre de recherche, cartes produits). En parallèle,
   le JavaScript de la page appelle `api()` en AJAX pour rafraîchir la grille sans recharger.

Phrase de synthèse à dire : *« Un seul point d'entrée, une liste blanche de contrôleurs, le
modèle ne connaît ni HTML ni $_GET, la vue ne connaît ni SQL ni $_POST. »*

---

## 3. Tous les fichiers, un par un

### 3.1 `public/` — ce que le navigateur peut toucher

#### `public/index.php` — le contrôleur frontal (point d'entrée UNIQUE) — 📍 `public/index.php:1`

```php
```
📍 **Où :** `public/index.php:8`

Ligne par ligne :
- `require init.php` d'abord : session démarrée + classes auto-chargées **avant** tout output
  (sinon `session_start()` et `setcookie()` échouent : en-têtes déjà envoyés).
- `$_REQUEST` (= `$_GET + $_POST`) et pas `$_GET` seul : les formulaires POST envoient
  `controller`/`action` en champs cachés **dans le corps** de la requête. Avec `$_GET` seul,
  un POST sans query string retomberait sur les valeurs par défaut (bug réel trouvé en test).
- Valeurs par défaut `produit`/`index` : `index.php` seul affiche le catalogue.
- **Liste blanche** : seul un nom présent dans le tableau peut devenir une classe. On ne laisse
  jamais l'utilisateur choisir une classe arbitraire (`new $_GET['x']` serait une faille).
- `new $className()` : instanciation dynamique. Équivalent statique :
  `$controller = new ProduitController();` — la forme dynamique permet le routage générique.
- `is_callable([$controller, $action])` : vérifie que la méthode existe **et est publique**.
  Conséquence élégante : les méthodes `protected` de la classe mère (`render`, `redirect`)
  ne sont **pas** appelables depuis l'URL → 404.
- `$controller->$action()` : appel dynamique de méthode. Équivalent : `$controller->index();`

Pourquoi c'est le pattern du cours : un seul endroit à sécuriser (la « porte »), toutes les
URLs homogènes `index.php?controller=…&action=…`, et tout le code interne (`app/`, `config/`)
reste hors du document root → non accessible directement depuis le navigateur.

#### `public/assets/css/style.css`
Thème du site (bordeaux `#571021` + crème), classes des cartes produits, header en deux lignes,
encadré remise, et tout le CSS de l'overlay de l'assistant (accueil, colonnes chat/produits,
tiroir panier, responsive mobile). Bootstrap 5 est chargé par CDN dans le header.

#### `public/assets/img/`, `public/assets/video/`, `public/uploads/`
- `img/produits/p1.jpg … p14.jpg` : photos des 14 produits, **téléchargées puis compressées**
  (~53 Ko pièce) au lieu de liens externes fragiles (une URL distante était même passée en 404).
- `img/hero-living.jpg` : image « poster » affichée pendant le chargement de la vidéo.
- `video/myhome.mp4` : vidéo d'accueil (5,25 Mo → 1,6 Mo, 1280px, fast-start : le descripteur
  `moov` est au début du fichier, lecture immédiate sans attendre tout le téléchargement).
- `uploads/` : destination des photos envoyées par l'admin (le chemin `uploads/<nom>` est
  stocké en base ; `.gitkeep` garde le dossier dans git).

### 3.2 `app/init.php` — le démarrage global (chargé une seule fois) — 📍 `app/init.php:1`

```php
```
📍 **Où :** `app/init.php:5`

- **`session_start()`** : PHP génère un identifiant unique (cookie `PHPSESSID`), relit les données
  de session du serveur. Comme **tout** passe par le front controller qui inclut `init.php`,
  la session est disponible sur toutes les pages sans rien répéter. Elle doit précéder tout
  affichage (les en-têtes HTTP partent en premier).
- **Compteur de visites** (l'exemple « nbvisites » du cours) : le cookie stocke le nombre côté
  client pendant 30 jours (`time() + 86400*30`). Le drapeau de session `visite_comptee` garantit
  **une seule incrémentation par session** : sans lui, chaque requête AJAX (chaque lettre tapée
  dans la recherche !) compterait comme une « visite ».
- **`spl_autoload_register('autoload')`** : PHP appelle notre fonction avec le nom d'une classe
  manquante, seulement quand elle est utilisée. Elle cherche `<Classe>.php` dans trois dossiers.
  Sans ça : un `require_once` par classe, dans le bon ordre, à maintenir à chaque ajout — et un
  oubli = `Fatal error: Class "X" not found`. Conventions imposées : **une classe par fichier,
  fichier nommé exactement comme la classe** (la casse compte sous Linux).

### 3.3 `config/config.php` — les paramètres, en un seul endroit — 📍 `config/config.php:1`

```php
```
📍 **Où :** `config/config.php:3`
Les constantes de classe (`const`, portée globale) centralisent la connexion : avant le
refactoring du cours, les paramètres PDO étaient recopiés dans chaque page. Ici, changer de
machine = changer `DB_PORT` (3308 chez moi car un service MySQL80 occupe le 3306 ; 3306 sur un
WAMP classique).

### 3.4 `app/Database.php` — la connexion PDO unique (Singleton) — 📍 `app/Database.php:1`

```php
```
📍 **Où :** `app/Database.php:5`
- **Singleton** : une seule connexion PDO pour toute la requête, créée à la première demande.
- `ERRMODE_EXCEPTION` : les erreurs SQL deviennent des **exceptions** attrapables en
  `try/catch` (au lieu d'un `die()` ou d'un blanc). C'est la « gestion des erreurs » du chapitre 2.
- `FETCH_ASSOC` : `fetch()` retourne des tableaux associatifs (`$p['designation']`), ce que
  les vues consomment.

### 3.5 Les modèles (`app/Models/`) — tout le SQL, rien que le SQL

#### `app/Models/Model.php (app/Models/Model.php:1)` (classe mère)
```php
```
📍 **Où :** `app/Models/Model.php:2`
Chaque modèle hérite (`extends Model`) et reçoit la même connexion. `$pdo` est `protected` :
accessible dans les filles, pas depuis l'extérieur (encapsulation).

#### `app/Models/ProduitModel.php (app/Models/ProduitModel.php:1)` (le plus important)
- `findAllWithCategorie()` : `SELECT p.*, c.nom AS nom_categorie … JOIN categorie … WHERE p.disponible = 1`
  — la jointure donne le nom de la catégorie en une seule requête.
- `findById(code)` : requête **préparée** (`WHERE p.code = ?`), retourne `null` si absent.
- `search(categorie, mot, promo)` : construit dynamiquement le `WHERE` selon les critères
  non vides (`:categorie`, `LIKE :mot` avec `%…%`, `promotion = 1`), toujours préparé.
  C'est cette méthode que servent **et** le catalogue **et** le filtre AJAX **et** le chat.
- `save(data)` : `INSERT` ou `UPDATE` préparé selon la présence de `code` (même méthode pour
  créer et modifier — le « save » du cours).
- `delete(code)` : `DELETE` préparé. Si une commande référence le produit, la clé étrangère
  MySQL bloque et l'exception remonte jusqu'au message flash.

#### `app/Models/CategorieModel.php (app/Models/CategorieModel.php:1)`
CRUD simple : `findAll`, `findById`, `save` (insert/update), `delete`. La suppression d'une
catégorie contenant des produits est bloquée par la FK → message flash explicite.

#### `app/Models/UtilisateurModel.php (app/Models/UtilisateurModel.php:1)`
`findByEmail(email)` (préparé) et `save(nom, email, mdpHash)` : le mot de passe arrive **déjà
haché** (`password_hash` côté contrôleur) ; le modèle ne connaît pas le clair.

#### `app/Models/CommandeModel.php (app/Models/CommandeModel.php:1)`
- `saveCommande(idClient, lignes, total, remise)` : insère la commande (`en attente`), puis
  chaque ligne, puis **diminue le stock** avec recalcul de disponibilité :
  `UPDATE produit SET qte = qte - ?, disponible = IF(qte - ? > 0, 1, 0)`.
- `findAllWithClient()` (admin) / `findByClient(id)` (client) / `findWithClient(id)` (une
  commande + l'e-mail du client, pour l'envoi du mail de confirmation).
- `updateStatut(id, statut, dateLivraison)` : validation par l'admin.

### 3.6 Les contrôleurs (`app/Controllers/`) — la logique, jamais de SQL ni de HTML

#### `app/Controllers/Controller.php (app/Controllers/Controller.php:1)` (classe mère abstraite)
```php
```
📍 **Où :** `app/Controllers/Controller.php:7`
Points à expliquer :
- **`abstract`** : on n'instancie jamais `Controller` seul ; on hérite l'outil commun.
- **`extract($data)`** : le contrôleur décide quelles variables la vue reçoit ; la vue ne lit
  ni `$_GET/$_POST` ni la base. C'est la séparation MVC en une ligne.
- **`redirect()` + `exit`** : règle du cours — après une redirection, arrêter le script, sinon
  le code situé après continue de s'exécuter.
- **Messages flash** : un message écrit en session avant redirection, lu puis `unset` par
  `render()` → affiché une seule fois (pattern Post/Redirect/Get).
- **Gardes** : la sécurité est **côté serveur**, revérifiée à chaque action. Cacher un bouton
  dans la vue ne suffit jamais ; les gardes redirigent proprement.

#### `app/Controllers/ProduitController.php (app/Controllers/ProduitController.php:1)`
- `index()` : catalogue Front Office. Lit `categorie`/`promo` en `$_GET`, charge catégories
  (`<select>`) et produits via `search()`, passe tout à la vue. En cas d'exception PDO :
  liste vide + message « Impossible de charger les produits » (la démo ne plante pas).
- `detail()` : `findById`, 404 si absent.
- `api()` : **AJAX Partie B** — en-tête JSON + `json_encode($produits)` (détail §4.6).
  Filtres : catégorie, mot-clé `q`, `promo` (attention : `(int) === 1`, car le JS envoie
  toujours `promo=0|1` et `isset()` vaudrait toujours vrai pour `"0"`).
- `form()` / `save()` / `delete()` : Back Office (`requireAdmin`), `save` en POST uniquement.
  `save` calcule `disponible = qte > 0` et traite l'upload photo (§4.8).

#### `app/Controllers/CategorieController.php (app/Controllers/CategorieController.php:1)`
CRUD admin complet, mêmes principes (POST pour sauver/supprimer, flash après redirection).

#### `app/Controllers/AuthController.php (app/Controllers/AuthController.php:1)`
- `login()` : cherche l'utilisateur par e-mail (préparé), vérifie `password_verify()`.
  Échec → flash + retour au formulaire (jamais de détail sur *lequel* des deux est faux).
  Succès → `$_SESSION['utilisateur'] = [id, nom, email, role]`.
  Cookie « souvenir » : si la case est cochée, `setcookie('email_souvenir', $email, +30 j)`,
  sinon suppression par date passée. **Le cookie ne contient que l'e-mail** (pour pré-remplir
  le champ), jamais le mot de passe.
- `register()` : validations (champs non vides, mdp ≥ 4, e-mail libre), `password_hash()` puis
  connexion automatique.
- `logout()` : `session_unset()` + `session_destroy()`.

#### `app/Controllers/PanierController.php (app/Controllers/PanierController.php:1)`
Le panier **en session** (détail §4.4) : `index` (détail + remise Black Friday), `add`
(AJAX → JSON `{"nb":…}` ou redirection + flash), `update` (+/−/saisie, plafond stock),
`remove`, `clear`, `valider` (client uniquement, commande + stock), `resume` (JSON pour le
tiroir panier de l'assistant : lignes, sous-total, remise, total — même calcul que la page).

#### `app/Controllers/CommandeController.php (app/Controllers/CommandeController.php:1)`
- `index()` : suivi admin (toutes les commandes + clients).
- `valider()` : date de livraison validée (non vide, ≥ aujourd'hui) → statut `validée` →
  e-mail lu en base → `Mailer::envoyerConfirmation()` → flash selon le vrai résultat de l'envoi.
- `mesCommandes()` : historique du client connecté uniquement.

#### `app/Controllers/ChatController.php (app/Controllers/ChatController.php:1)`
Le cerveau de l'assistant (§4.10) : `repondre()` reçoit le message, essaie l'IA (contexte =
catalogue BD), retombe sur les règles **uniquement** si pas de clé ou HTTP 429, sinon erreur
explicite après un second essai. L'historique court (10 tours) reste en session. Les admins
n'ont pas d'assistant (widget masqué + endpoint refusé côté serveur).

### 3.7 Les vues (`app/Views/`) — uniquement de l'affichage

Règle à citer : *« Autorisé : `<?= $variable ?>`, `foreach`, `if`, HTML/Bootstrap. Interdit :
SQL, `new XModel()`, lecture de `$_POST`, `header()`. »*

- **`layouts/header.php`** : barre d'annonce Black Friday, logo, bouton compte (dropdown : — 📍 `app/Views/layouts/header.php:1`
  client → « Mes commandes » ; admin → section Administration), badge panier
  (`#panierNb`, mis à jour en AJAX), ligne de navigation catégories, message flash.
  Pour l'admin : pas de lien panier (il voit le site comme tout le monde, sans acheter).
- **`layouts/footer.php`** : pied de page + tout le widget assistant (overlay Kekari : — 📍 `app/Views/layouts/footer.php:1`
  accueil → conversation + grille produits → tiroir panier) en HTML/CSS/JS, rendu uniquement
  pour les non-admins.
- **`produits/index.php`** : hero vidéo (`<video autoplay muted loop playsinline poster=…>`), — 📍 `app/Views/produits/index.php:1`
  titre « Notre Catalogue », barre de recherche AJAX (select catégorie + champ texte `oninput`
  + case promotions), grille de cartes. La grille est **initialement rendue par PHP**
  (fonctionne sans JS), puis remplacée par l'appel AJAX. Les cartes admin montrent
  Éditer/Supprimer ; les autres, « Ajouter au panier ».
- **`produits/detail.php`** : grande photo, prix, référence, stock, **description**, disponibilité — 📍 `app/Views/produits/detail.php:1`
  dérivée (qte > 0), bouton d'achat (masqué pour l'admin).
- **`produits/form.php`** : formulaire admin en `multipart/form-data` : désignation, **description** — 📍 `app/Views/produits/form.php:1`
  (textarea), prix, quantité, catégorie (select pré-rempli en modification), **upload fichier**
  + champ URL en secours, case « En promotion ». Plus de case « Disponible » (§4.8).
- **`categories/*`** : tableau de gestion + formulaire nom/description.
- **`auth/login.php` / `register.php`** : formulaires POST (un mot de passe ne voyage jamais — 📍 `app/Views/auth/login.php:1`
  en GET — visible dans l'URL) ; login avec case « Se souvenir de moi » et encadré comptes démo.
- **`panier/index.php`** : tableau (Produit, Prix, Quantité +/−/saisie, Montant, Retirer), — 📍 `app/Views/panier/index.php:1`
  sous-total, **encadré remise Black Friday** (remise en vert, total à payer, barre de
  progression vers le palier suivant), boutons Valider/Vider. Pour un admin connecté :
  note « Mode administrateur » à la place du bouton valider.
- **`commandes/index.php`** (admin) : tableau des commandes, badge statut, bouton de validation — 📍 `app/Views/commandes/index.php:1`
  avec date de livraison, mention « dont remise Black Friday ».
- **`commandes/mes.php`** (client) : ses commandes et statuts. — 📍 `app/Views/commandes/mes.php:1`
- **`commandes/confirmation.php`** : récapitulatif (sous-total, remise %, total payé). — 📍 `app/Views/commandes/confirmation.php:1`

### 3.8 Services annexes

- **`app/Mailer.php`** (+ `app/mailer/` = PHPMailer 7.5) : envoi SMTP réel. — 📍 `app/Mailer.php:1`
  `configuration()` lit `.env` en priorité (`MAIL_*`), sinon `config/mail.php` ;
  retourne `null` si absent/incomplet → l'appelant affiche un avertissement honnête.
  `envoyerConfirmation()` ne retourne `true` que si le serveur SMTP a accepté (`250 OK`).
- **`app/Env.php`** : chargeur `.env` minimal (`#` = commentaire, `CLE=valeur`, cache statique). — 📍 `app/Env.php:1`
  Les anciens fichiers `config/mail.php` / `config/ai.php` restent acceptés en repli.
- **`config/cacert.pem`** : bundle de certificats CA. WAMP ne configure pas `curl.cainfo` pour — 📍 `config/cacert.pem:1`
  PHP → les appels HTTPS (OpenRouter) échouaient en « erreur 60 » ; le bundle est passé via
  `CURLOPT_CAINFO`. C'est un fichier de données publiques, commité normalement.
- **`.env` / `.env.example` / `.gitignore`** : `.env` (secrets réels) est ignoré par git ; — 📍 `.env.example:1`
  `.env.example` (placeholders) est commité comme modèle. Vérifié par `git ls-files` :
  aucun secret dans le dépôt.

### 3.9 Base de données (`database.sql`)

```sql
```
Le nommage (`produit`, `categorie`, `code`, `designation`, `prix`, `qte`, `code_categorie`)
reprend celui du projet « magasin2 » du cours. Import CLI **avec**
`--default-character-set=utf8mb4` : sans lui, le client MySQL sous Windows lit le fichier en
latin1 et les accents sont corrompus en base (bug réel rencontré avec « Canapés »).

---

## 4. Les mécanismes, disséqués (les « codes uniques »)

### 4.1 Routage : `$_REQUEST` et pourquoi pas `$_GET`
Les formulaires de ce site ont la forme `<form action="index.php" method="post">` avec des
champs cachés `controller`/`action`. En POST, ces valeurs arrivent dans `$_POST`, **pas** dans
l'URL. Le contrôleur frontal lit donc `$_REQUEST` (GET + POST fusionnés). Symptôme du bug
contraire, vécu en test : un login réel depuis le navigateur (POST sans query string) atterrissait
sur le catalogue par défaut au lieu de se connecter.

### 4.2 `extract()` + inclusion header/footer
`render()` reçoit un tableau associatif et le « déplie » en variables locales de la vue.
Conséquences à expliquer :
- la vue ne sait pas d'où viennent les données (testable, réutilisable) ;
- impossible d'y glisser du SQL « par accident » : il n'y a que les variables transmises ;
- le header/footer sont inclus ici, une seule fois, pour toutes les pages (DRY : pas de
  duplication du HTML d'en-tête).

### 4.3 Sessions et cookies : qui stocke quoi, où
| | Session | Cookie |
|---|---|---|
| Où vivent les données | **Serveur** (fichier temporaire PHP) | **Navigateur** de l'uniateur |
| Identifiant | Cookie `PHPSESSID` (juste la clé) | La valeur elle-même |
| Durée | Jusqu'à fermeture du navigateur / destruction | Celle choisie (`time() + …`) |
| Chez nous | Panier, utilisateur connecté, historique chat, drapeau « visite comptée », message flash | `nbvisites` (30 j), `email_souvenir` (30 j, e-mail seulement) |

Règles valables des deux côtés : `session_start()` et `setcookie()` **avant tout HTML**
(restrection du protocole HTTP, pas de PHP) ; pour supprimer un cookie : date d'expiration
passée. Le compteur de visites illustre la collaboration des deux mécanismes : le nombre vient
du cookie, l'incrémentation unique par session vient de la session.

### 4.4 Panier en session + remise Black Friday progressive
Structure : `$_SESSION['panier'][code_produit] = ['code','designation','prix','qte']`.
- Le **prix est figé** au moment de l'ajout (lu en base à cet instant) : la ligne du panier est
  un snapshot, pas une référence vivante — le total affiché reste cohérent pendant la navigation.
- **Plafond de stock** partout : à l'ajout, à la modification, et vérification finale avant
  l'enregistrement de la commande. Sans ça, on pouvait commander 99 unités d'un produit à 3 en stock.
- **Remise** : fonction pure `palierRemise(sousTotal)` — paliers 150 DT→10 %, 400→20 %, 800→30 %,
  1500→50 %, 2500→70 % ; `remise = sous_total × % / 100` (arrondi au centime) ;
  `total à payer = sous-total − remise`. Elle retourne aussi le prochain palier (`reste`,
  `progression`) pour la barre de progression du panier. Le montant est stocké sur la commande
  (`commande.remise`) : après coup, `total = sous-total − remise` reste vérifiable depuis les lignes.

### 4.5 Requêtes préparées (`prepare`/`execute`)
Exemple (`search`) : la requête est d'abord **préparée** (le serveur vérifie la syntaxe et
compile un modèle), puis **exécutée** avec les valeurs liées. Les valeurs ne sont jamais
concaténées dans le SQL : `' OR '1'='1` devient une simple chaîne cherchée dans `designation`
(test d'injection réel : 0 résultat). Deux syntaxes : positionnelle `?` (ordre) et nommée
`:nom` (associatif) — on utilise les deux selon la lisibilité. Bonus : une requête préparée
exécutée plusieurs fois est plus efficace (compilation réutilisée).

### 4.6 AJAX Partie B : le serveur renvoie du JSON
Côté serveur (`ProduitController::api (app/Controllers/ProduitController.php:53)`) :
```php
```
📍 **Où :** `app/Controllers/ProduitController.php:53`
Côté client : fonction `async` → `await fetch(url)` → test `response.ok` (un 404/500 ne lève
pas d'exception tout seul → il faut le tester) → `await response.json()` → cartes construites
en **template literals** (`` `…${p.designation}…` ``) injectées via `innerHTML`.
Pourquoi JSON plutôt que HTML (Partie A) : les données sont réutilisables (le chat et le
tiroir panier consomment le même format), au prix d'un JS un peu plus long.
Sécurité : toute valeur injectée passe par `echapper()` (anti-XSS) — `innerHTML` interprète
le HTML, donc on n'y met jamais de donnée brute.
Le badge panier suit le même pattern : le formulaire « Ajouter au panier » est intercepté en
`fetch` POST (`X-Requested-With`), le serveur répond `{"nb": N}`, le badge se met à jour
**sans recharger la page** — exactement le modèle asynchrone du chapitre 5.

### 4.7 Authentification et rôles
- Inscription : `password_hash($mdp, PASSWORD_DEFAULT)` (algorithme bcrypt, salé
  automatiquement) — on ne stocke jamais le clair, on ne le compare jamais directement :
  `password_verify()` fait la comparaison correctement.
- Connexion : requête préparée par e-mail, `password_verify`, puis
  `$_SESSION['utilisateur']` avec le **rôle lu en base**. Les gardes (`requireAdmin`,
  `requireClient`) revérifient le rôle à chaque action sensible : masquer un bouton dans la
  vue n'est qu'un confort d'interface, la sécurité est serveur.
- Un **administrateur n'est pas un client** : il voit le catalogue comme tout le monde (utile
  pour vérifier le rendu), mais sans lien panier ni boutons d'achat — et le serveur bloque les
  accès directs au panier/valider une commande. Son travail : produits, catégories, suivi.

### 4.8 Disponibilité dérivée + upload de photo
- **Disponibilité** : plus de case à cocher. La règle unique est `disponible = (qte > 0)`,
  appliquée à l'enregistrement **et** recalculée quand une commande vide le stock
  (`IF(qte - ? > 0, 1, 0)` dans le même `UPDATE`). Cohérence garantie par construction.
- **Upload** : le formulaire passe en `multipart/form-data` (obligatoire pour `$_FILES`).
  Validation en trois temps avant tout déplacement : extension blanche
  (jpg/jpeg/png/webp/gif), `getimagesize()` (vraie image, pas un texte renommé), taille ≤ 2 Mo.
  Le fichier est renommé de façon unique (`time()_nomAssaini`) puis `move_uploaded_file()`
  vers `public/uploads/` ; seul le chemin `uploads/<nom>` est stocké. Sans nouveau fichier,
  l'URL saisie (ou l'ancienne photo en modification) est conservée.

### 4.9 Commande → e-mail de confirmation
`valider()` : date de livraison obligatoire et ≥ aujourd'hui → statut `validée` → e-mail du
client relu en base → `Mailer::envoyerConfirmation()` (PHPMailer SMTP, auth, TLS port 587).
Le message flash ne dit « envoyé » que si `send()` a réussi ; sinon avertissement explicite
(la commande reste validée — l'échec mail ne casse pas le métier). Identifiants dans `.env`
(`MAIL_*`), jamais dans le code.

### 4.10 L'assistant IA : contexte = la BD, et seulement la BD
Architecture en deux cerveaux, **même format de sortie** `{message, interpretation, produits}` :
1. **IA (principal)** : à chaque question, le serveur lit le catalogue en BD (désignations,
   **descriptions**, catégories, prix, stock, promotions) et l'envoie comme contexte unique au
   modèle (OpenRouter, `openrouter/free` par défaut), avec l'historique court et les codes du
   panier. Le prompt système interdit d'inventer produit/prix/matière hors contexte et impose
   une réponse JSON stricte. Les codes renvoyés sont **revalidés contre la base** : un code
   inventé ne peut pas apparaître à l'écran.
2. **Règles (secours)** : extraction budget (« moins de 500 »), intention promotion, scoring par
   mots entiers + synonymes (désignation ×3, catégorie ×2), tri par prix si « pas cher ».
   Déclenché **uniquement** sans clé configurée ou sur HTTP 429. Tout autre incident
   (réseau, 5xx, réponse vide) → un nouvel essai après 2 s, puis **erreur explicite** affichée.
Détails techniques qui ont coûté du temps (à citer si on te le demande) :
- WAMP ne fournit pas de bundle CA à PHP (`curl.cainfo` vide) → erreur SSL 60 sur les appels
  HTTPS ; corrigé avec `CURLOPT_CAINFO` pointant sur `config/cacert.pem` (bundle public).
- Les modèles « reasoning » consomment des tokens avant de répondre : à 800 `max_tokens`,
  le contenu revenait **vide** → monté à 2500.
- `curl_close()` est déprécié et sans effet depuis PHP 8.0 ; son warning s'imprimait dans le
  corps JSON et le corrompait → retiré.

---

## 5. Questions probables de l'enseignante — réponses prêtes à dire

**« Montrez-moi où il y a du SQL. »**
→ Uniquement dans `app/Models/`. Les contrôleurs appellent des méthodes, les vues ne contiennent
ni SQL ni `$_POST`. Déplacer un contrôleur ne casse rien : le SQL est isolé et réutilisable.

**« Pourquoi des requêtes préparées ? »**
→ La requête est compilée avant l'ajout des données : impossible d'injecter du SQL via un champ
(testé : `' OR '1'='1` → 0 résultat). Bonus : réutilisation de la compilation si on exécute
plusieurs fois. Formes `?` (positionnelle) et `:nom` (nommée).

**« GET ou POST, et pourquoi ? »**
→ GET pour lire (catalogue, recherche AJAX — rien de sensible, URL partageable, ~2000 caractères).
POST pour modifier (login, panier, CRUD, validation) : données dans le corps de la requête HTTP,
invisibles dans l'URL, taille non limitée. Un mot de passe ne part **jamais** en GET.
Règle du cours appliquée : toute action qui modifie la base est acceptée en POST uniquement
(`requirePost()`).

**« Comment le panier survit-il entre les pages ? »**
→ Il est stocké côté serveur dans `$_SESSION` (tableau indexé par code produit, prix figé à
l'ajout). `session_start()` est fait une fois dans `init.php` via le contrôleur frontal, donc
disponible partout. +/− et saisie modifient la quantité (toujours plafonnée au stock réel,
y compris une vérification finale avant l'enregistrement de la commande).

**« Différence session / cookie ? »**
→ Session : données **côté serveur** (panier, utilisateur connecté, historique chat), le
navigateur ne garde que l'identifiant `PHPSESSID`. Cookie : données **côté client**
(compteur de visites, e-mail « se souvenir de moi » — jamais de mot de passe). Les deux se
déclarent avant tout HTML ; suppression d'un cookie = date d'expiration passée.

**« Pourquoi l'admin ne peut-il pas acheter ? »**
→ C'est du personnel, pas un client. Il voit le site pour contrôler le rendu, mais sans panier :
boutons et lien panier masqués **et** blocage serveur (`requireClient` sur la validation et
« Mes commandes », garde sur toutes les actions panier). Le rôle vient de la base et est
revérifié à chaque action.

**« Comment la disponibilité d'un produit est-elle décidée ? »**
→ Elle n'est plus configurée à la main : `disponible = quantité > 0`, calculée à
l'enregistrement et recalculée après chaque commande. Impossible d'afficher un produit à stock 0.

**« Décrivez le parcours d'une requête. »**
→ §2 ci-dessus (navigateur → front controller → contrôleur → modèle → MySQL → vue).

**« Pourquoi l'autoloading ? »**
→ Évite une liste manuelle de `require_once` dans un ordre précis, à maintenir à chaque classe
ajoutée, avec fatal error en cas d'oubli. PHP appelle notre fonction uniquement pour les classes
effectivement utilisées. Convention : 1 classe/fichier, fichier = nom de la classe.

**« AJAX : HTML ou JSON ? »**
→ JSON (Partie B du cours) : le serveur renvoie des données (`json_encode`), le client construit
l'affichage (template literals). Les données restent réutilisables (chat, tiroir panier,
badge) ; en HTML (Partie A) elles ne serviraient qu'à cette page. Gestion d'erreur des deux
côtés : `response.ok` vérifié + `try/catch`.

**« Le mot de passe est-il stocké en clair ? Et vos clés API ? »**
→ Non : `password_hash`/`password_verify`. Les secrets (Gmail, OpenRouter) vivent dans `.env`,
git-ignoré ; seul `.env.example` (placeholders) est commité. Les anciens `config/mail.php` /
`config/ai.php` restent acceptés en repli le temps de la bascule.

**« Votre chatbot peut inventer des produits ? »**
→ Non, par construction : son seul contexte est le catalogue lu en base à chaque question
(descriptions comprises, éditables par l'admin), le prompt interdit toute invention hors
contexte, et les codes renvoyés sont revalidés contre la base avant affichage. Sans clé ou sur
limite de requêtes (HTTP 429), un moteur de règles répond ; sinon, erreur explicite — jamais
de réponse fabriquée en silence.

**« Pourquoi le port 3308 ? »**
→ Sur ma machine, un service MySQL80 occupe le 3306 ; le MySQL de WAMP écoute donc sur 3308
(visible dans `my.ini`). Le port est une constante unique dans `Config` : changer de machine
= changer cette ligne. Sans la bonne valeur, PDO échoue et le contrôleur affiche
« Impossible de charger les produits » (exception attrapée, pas de page blanche).

**« Pourquoi `php -S localhost:8000 -t public` et pas sans `-t` ? »**
→ `-t` fixe le document root : seul `public/` est atteignable depuis le navigateur.
Sans lui : `GET /` → 404 (pas d'index à la racine) et `/database.sql` serait téléchargeable.
Avec : `/` sert le front controller, et `app/`, `config/`, `.env` restent hors d'accès —
exactement la règle « seul `index.php` reste dans `public/` » du cours.

**« Votre base : schéma et relations ? »**
→ `categorie` 1—n `produit` (FK `code_categorie`) ; `utilisateur` 1—n `commande` (FK
`id_client`) ; `commande` 1—n `ligne_commande` (FK commande + FK produit). Détail des prix et
de la remise stockée sur la commande pour garder l'historique fidèle. Le schéma complet est
dans `database.sql`, les diagrammes dans `docs/UML.md`.

---

## 6. Pièges et limites à assumer (mieux vaut les dire que les subir)

- **E-mail** : envoi SMTP réel (Gmail) via `.env` ; sans configuration complète, l'admin voit
  un avertissement honnête au lieu d'un faux « envoyé ». Sur le poste de démo, il faut le mot
  de passe d'application Gmail (pas le mot de passe du compte).
- **IA** : modèle gratuit OpenRouter = lent (5–20 s) et parfois indisponible → d'où la
  politique retry/429/erreur explicite. Pour une démo fluide, épingler un modèle précis dans
  `.env` (`AI_MODEL=…`) si le routeur gratuit rame au moment de la soutenance.
- **Photos** : celles du catalogue de démo sont des images homycasa téléchargées et
  compressées localement (les liens distants sont fragiles : une URL était passée en 404).
  Les produits créés par l'admin utilisent l'upload (image vérifiée, 2 Mo max).
- **Port MySQL** : `DB_PORT=3308` sur cette machine (3306 sur un WAMP classique).
- **Import SQL sous Windows** : toujours `--default-character-set=utf8mb4`, sinon les accents
  sont corrompus (lu en latin1 par le client CLI).
- **Sécurité présentation** : les clés (Gmail/OpenRouter) ont transité par l'assistant pendant
  le développement → les **régénérer après la soutenance** ; elles ne sont ni dans le code ni
  sur GitHub.
- Le compteur de visites n'est plus affiché (topbar Black Friday) mais tourne toujours
  (DevTools → Application → Cookies → `nbvisites`).

---

## 7. Commandes utiles le jour J

```powershell
```

Déroulé de la vidéo de démo (5–10 min) : voir `docs/DEMO.md`. Diagrammes UML : `docs/UML.md`.
