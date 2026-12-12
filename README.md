# MyHome — Boutique en ligne (PHP / MySQL)

Recreation d'une boutique de meubles **inspiree de homycasa.com**, realisee
**uniquement avec le pattern enseigne au cours** (MVC + PDO + requetes preparees),
pour le projet GI2 « Techniques et Langages Internet 2 » (ENIS, 2026/2027).

> Demarche (skill Reverse-Engineer-anything appliquee manuellement sur le site public) :
> **Observe** sur homycasa.com : barre d'annonce promo, navigation par categories,
> hero « Home for Christmas… », tuiles categories, cartes produits (photo, badge promo,
> categorie, prix barre + prix, bouton « Add to cart »), sections « Clearance / Sectionals ».
> **Inferes** : panier = etat serveur par visiteur, catalogue filtrable sans rechargement.
> **Inconnus** : le backend de homycasa.com (Shopify) n'a pas ete analyse et **aucun code
> source n'a ete copie** — tout le code ci-dessous est ecrit dans le style du cours.
> Les photos produits viennent du CDN homycasa mais sont **localisees et compressees**
> dans `public/assets/img/produits/` (~53 Ko/image, total ~746 Ko au lieu de ~1,6 Mo
> en distant — une URL distante etait meme passee en 404). Le hero est la video
> fournie (`awDZcGAj.mp4`, compressee dans `public/assets/video/myhome.mp4`),
> lue en autoplay muet en boucle avec l'image du salon en poster.

## Installation (WAMP)

1. Demarrer **WAMP** (Apache + MySQL).
2. phpMyAdmin → **Importer** → `database.sql` (cree la base `myhome`, 6 categories,
   14 produits, comptes demo). Ou en ligne de commande :
   `mysql --default-character-set=utf8mb4 -u root < database.sql`
   (le `--default-character-set=utf8mb4` est **indispensable** : sans lui, le client
   MySQL sous Windows lit le fichier en latin1 et les accents sont corrompus en base)
3. Verifier `config/config.php` : `DB_HOST=127.0.0.1`, **`DB_PORT=3308` sur cette
   machine** (WAMP ecoute sur 3308 car un service MySQL80 occupe le 3306).
   Sur un WAMP classique : `3306`. C'est LA seule constante a adapter.
4. Lancer le site, **au choix** :
   - **Serveur PHP integre (le plus simple)** : depuis la racine du projet
     `php -S localhost:8000 -t public` puis http://localhost:8000/
   - **WAMP/Apache** : copier le projet dans `C:\wamp64\www\myhome`, puis
     http://localhost/myhome/public/

### Comptes de demonstration

| Role   | Email             | Mot de passe |
|--------|-------------------|--------------|
| Admin  | admin@myhome.tn   | admin123     |
| Client | client@myhome.tn  | client123    |

## Architecture (le pattern du cours, Chapitre 4)

```
config/config.php            class Config (constantes DB)          [v1 : parametres centralises]
database.sql                 schema MySQL + donnees de demo
public/index.php             CONTROLEUR FRONTAL (unique point d'entree)
public/assets/css/style.css  theme bordeaux/creme + Bootstrap 5 (CDN)
app/init.php                 session_start() + cookie nbvisites + autoloading (spl_autoload_register)
app/Database.php             PDO Singleton (connexion unique)
app/Mailer.php + app/mailer/ envoi SMTP reel (PHPMailer) via .env (gitignore)
app/Models/Model.php         classe mere (PDO preparee une fois)
app/Models/ProduitModel.php     findAllWithCategorie(), findById(), search(), save(), delete()
app/Models/CategorieModel.php   findAll(), findById(), save(), delete()
app/Models/UtilisateurModel.php findByEmail(), save()
app/Models/CommandeModel.php    saveCommande(), findAllWithClient(), findByClient(), updateStatut()
app/Controllers/Controller.php  abstract : render() (+ extract), redirect(), gardes requireLogin/requireAdmin/requirePost
app/Controllers/ProduitController.php   index, detail, api (JSON), form, save, delete
app/Controllers/CategorieController.php index, form, save, delete
app/Controllers/AuthController.php      loginForm, login, registerForm, register, logout
app/Controllers/PanierController.php    index, add, update (+/-), remove, clear, valider
app/Controllers/CommandeController.php  index (suivi admin), valider (+ e-mail), mesCommandes
app/Views/layouts/header.php / footer.php
app/Views/produits/{index,detail,form}.php | categories/{index,form}.php | auth/{login,register}.php
app/Views/panier/index.php | commandes/{index,mes,confirmation}.php
docs/UML.md  (diagrammes de classes + MCD)   docs/DEMO.md (script video 5-10 min)
```

URL homogenes : `index.php?controller=produit&action=index`
(`controller` → classe, `action` → methode, defauts `produit/index`).

## Les piliers du cours — ou les trouver, quoi dire a l'oral

| Pilier (chapitre) | Fichier(s) | Phrase a dire |
|---|---|---|
| Syntaxe de base, `$_GET`/`$_POST`, formulaires (Ch.1) | toutes les vues + controleurs (`trim($_POST[...])`, `empty()`/`isset()`, `<form action method>`, `select`, cases a cocher, champs `hidden`) | « GET pour lire/filtrer, POST pour modifier : un mot de passe ou un ajout panier ne part jamais en GET. » |
| Sessions + panier (Ch.1, Exercice 4) | `app/init.php` (`session_start()`), `PanierController` (`$_SESSION['panier'][code] = [...]`), `AuthController` (`$_SESSION['utilisateur']`) | « Le panier vit cote serveur dans la session ; `+`/`-` modifient la quantite, « Vider » remet `$_SESSION['panier'] = [] » |
| Cookies (Ch.1) | `app/init.php` (compteur `nbvisites`, exemple du cours), `AuthController::login` (cookie `email_souvenir` 30 j si « se souvenir de moi », suppression par date passee au logout) | « `setcookie()` avant tout HTML, lecture par `$_COOKIE` + `isset()`. » |
| POO (Ch.2) | `Model` → `ProduitModel extends Model`, `Controller` abstract → chaque controleur `extends Controller`, `Config`/`Database` (constantes, methode statique), attributs prives + getters via le constructeur | « Encapsulation : le PDO est `protected` dans `Model`, les vues ne touchent jamais la base. » |
| Exceptions / bonnes pratiques (Ch.2) | `try/catch (PDOException)` dans les controleurs, `PDO::ERRMODE_EXCEPTION` dans `Database` | « Les erreurs SQL deviennent des exceptions capturees, jamais un `die()` affiche. » |
| Requetes preparees (Ch.3) | `ProduitModel::search/findById/save`, `UtilisateurModel::findByEmail`, … (`prepare()` + `execute([...])`, `?` ou `:nom`) | « La requete est compilee avant l'ajout des donnees : impossible d'injecter du SQL. » |
| MVC + controleur frontal + autoloading (Ch.4) | `public/index.php`, `app/init.php` (`spl_autoload_register`), `Controller::render()` (`extract`) | « Un seul point d'entree, liste blanche des controleurs, vues = affichage seulement. » |
| AJAX / API JSON (Ch.5, Partie B) | `ProduitController::api()` (`header('Content-Type: application/json')` + `echo json_encode(...)`), script dans `Views/produits/index.php` (`fetch`, `await`, `response.ok`, `response.json()`, template literals, `innerHTML`) | « Filtre categorie + recherche + promo sans recharger la page ; le badge panier se met a jour en AJAX aussi. » |
| Back Office | `requireAdmin()` + `produit/form`, `categorie/*`, `commande/index` + `valider()` | « Valider une commande = statut + date de livraison + e-mail SMTP reel au client (`Mailer::envoyerConfirmation`). » |

## Fonctions realisees (grille d'evaluation)

- **Back Office (admin)** : login admin, gestion produits (CRUD, photo uploadée ou par URL, disponibilité dérivée du stock : `qte > 0`),
  promotion reelle (`prix_barre` affiche barre a cote du prix) et badge « Nouveau »
  force (ou automatique < 30 jours) en cases a cocher, gestion categories (CRUD), suivi des
  commandes + validation avec date de livraison et envoi e-mail.
- **Front Office** : inscription/connexion, catalogue + detail produit, recherche
  AJAX (categorie / mot-cle / promotions / nouveautes), panier complet (quantites `+`/`-`/saisie,
  montants, total, vider), passage de commande, historique « Mes commandes ».
  Assistant d'achat (chatbot « Assistant MyHome » plein écran façon Kekari AI :
  accueil → conversation + produits correspondants → tiroir panier). Cerveau IA
  via OpenRouter (`.env` local, gitignore) dont le **seul contexte est le
  catalogue lu en BD** (désignations + descriptions des produits, éditées par
  l'admin) ; les codes produits choisis sont revalidés en base. Secours par mots-clés/
  budget/promotions uniquement sans clé ou si OpenRouter refuse (HTTP 429) ; toute
  autre erreur IA est affichée explicitement, jamais masquée.
  Remise Black Friday progressive sur le sous-total du panier (dès 400 DT : -10 %,
  800 DT : -20 %, 1 200 DT : -30 %, 3 000 DT : -50 %, 4 500 DT : -70 %), présentée
  en détail dans le panier (sous-total − remise = total à payer + barre de
  progression vers le palier suivant) et stockée sur la commande (`remise`).
- **Code (3 pts)** : MVC strict, PDO requetes preparees, sessions, cookies, AJAX/JSON.
- **Plus** : UML dans `docs/UML.md`, script de demo dans `docs/DEMO.md`,
  design homycasa-like (hero video, badges promo).

## Limites connues (a assumer a l'oral)

- **E-mail (SMTP reel)** : a la validation, `app/Mailer.php` (PHPMailer dans
  `app/mailer/`) envoie un vrai e-mail via le SMTP configure dans
  `.env` — **fichier local ignore par git** (copier `.env.example` en `.env`,
  remplir `MAIL_*` avec un **mot de passe d'application** SMTP de l'expediteur ;
  `AI_*` contient la clé OpenRouter de l'assistant).
  Sans configuration complete, la commande est validee mais l'admin voit un
  avertissement « e-mail NON envoye » (aucun faux succes affiche).
- **Photos produits** : images du CDN homycasa telechargees, compressees en JPEG
  700px et stockees dans `public/assets/img/produits/p{code}.jpg` (champ `photo`,
  chargees en `loading="lazy"`). Pour la version finale, utilisez vos propres
  photos au meme endroit.
- **Mot de passe MySQL** : `root`/vide dans `Config` = standard WAMP local.

## Archive a rendre (rappel de l'enonce)

`section-projet_id.zip` contenant : le projet web + presentation PPT + video demo.
La video de demonstration `Demo-MyHome.mp4` (4 min 47, interactive : clics/saisies reels
enregistres dans le navigateur, fondus entre scenes, bandeaux titres, narree en francais, 21 sequences)
est a la racine du projet ; script de demo dans `docs/DEMO.md`, guide de soutenance
detaille dans `docs/GUIDE_DETAILED.md` (+ PDF). Les secrets (`.env`, `config/mail.php`,
`config/ai.php`) sont volontairement **absents** de l'archive : copier `.env.example`
en `.env` et remplir `MAIL_*` / `AI_*` si besoin — sans eux, le site fonctionne
(e-mail non envoye signale par un avertissement, assistant en mode secours par mots-cles).
