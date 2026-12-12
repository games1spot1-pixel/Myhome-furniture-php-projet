<?php
// app/Controllers/ProduitController.php
class ProduitController extends Controller
{
    // GET index.php?controller=produit&action=index
    // Catalogue Front Office : produits lus en PHP au chargement (point de depart de l'exercice AJAX)
    // L'admin voit le meme site que les clients ; seuls le panier et l'achat lui sont retires.
    public function index(): void
    {
        $message = null;
        try {
            $categories = (new CategorieModel())->findAll();
            $codeCat    = isset($_GET['categorie']) ? (int) $_GET['categorie'] : 0;
            $promo      = (isset($_GET['promo']) && (int) $_GET['promo'] === 1) ? 1 : 0;
            $nouveau    = (isset($_GET['nouveau']) && (int) $_GET['nouveau'] === 1) ? 1 : 0;
            $produits   = (new ProduitModel())->search($codeCat, '', $promo, $nouveau);
        } catch (PDOException $e) {
            $categories = [];
            $produits   = [];
            $codeCat    = 0;
            $promo      = 0;
            $nouveau    = 0;
            $message    = ['danger', 'Impossible de charger les produits.'];
        }

        $this->render('produits/index', [
            'title'      => 'MyHome - Meubles & Décoration',
            'produits'   => $produits,
            'categories' => $categories,
            'codeCat'    => $codeCat,
            'promo'      => $promo,
            'nouveau'    => $nouveau,
            'message'    => $message ?? ($_SESSION['message'] ?? null),
        ]);
    }

    // GET index.php?controller=produit&action=detail&code=1
    public function detail(): void
    {
        $code    = isset($_GET['code']) ? (int) $_GET['code'] : 0;
        $produit = (new ProduitModel())->findById($code);
        if ($produit === null) {
            http_response_code(404);
            exit('Produit introuvable');
        }
        $this->render('produits/detail', [
            'title'   => $produit['designation'],
            'produit' => $produit,
        ]);
    }

    // ============================================================
    //  AJAX Partie B (cours) : le serveur renvoie du JSON.
    //  GET index.php?controller=produit&action=api&categorie=1&q=sofa&promo=1
    // ============================================================
    public function api(): void
    {
        header('Content-Type: application/json');
        $codeCat  = isset($_GET['categorie']) ? (int) $_GET['categorie'] : 0;
        $mot      = isset($_GET['q']) ? trim($_GET['q']) : '';
        // (int) indispensable : le JS envoie toujours promo=0 ou promo=1, isset() seul vaudrait toujours true
        $promo    = (isset($_GET['promo']) && (int) $_GET['promo'] === 1) ? 1 : 0;
        $nouveau  = (isset($_GET['nouveau']) && (int) $_GET['nouveau'] === 1) ? 1 : 0;
        $produits = [];
        try {
            $produits = (new ProduitModel())->search($codeCat, $mot, $promo, $nouveau);
        } catch (PDOException $e) {
            $produits = [];
        }
        echo json_encode($produits);
    }

    // ---------- Back Office (admin seulement) ----------

    // GET index.php?controller=produit&action=form[&code=1]
    public function form(): void
    {
        $this->requireAdmin();
        $produit = null;
        if (isset($_GET['code'])) {
            $produit = (new ProduitModel())->findById((int) $_GET['code']);
        }
        $this->render('produits/form', [
            'title'      => $produit ? 'Modifier un produit' : 'Ajouter un produit',
            'produit'    => $produit,
            'categories' => (new CategorieModel())->findAll(),
        ]);
    }

    // POST index.php?controller=produit&action=save
    public function save(): void
    {
        $this->requireAdmin();
        $this->requirePost();

        $data = [
            'code'           => isset($_POST['code']) ? (int) $_POST['code'] : 0,
            'designation'    => trim($_POST['designation'] ?? ''),
            'description'    => trim($_POST['description'] ?? ''),
            'prix'           => max(0, (float) ($_POST['prix'] ?? 0)),
            'prix_barre'     => max(0, (float) ($_POST['prix_barre'] ?? 0)) ?: null,
            'qte'            => max(0, (int) ($_POST['qte'] ?? 0)),
            'code_categorie' => (int) ($_POST['code_categorie'] ?? 0),
            'photo'          => trim($_POST['photo'] ?? ''),
            // Disponibilite DERIVEE de la quantite : plus de case a cocher cote admin.
            'disponible'     => ((int) ($_POST['qte'] ?? 0)) > 0 ? 1 : 0,
            'promotion'      => isset($_POST['promotion']) ? 1 : 0,
            'est_nouveau'    => isset($_POST['est_nouveau']) ? 1 : 0,
        ];

        // Photo chargee par l'admin (formulaire multipart) : on la valide puis on la range
        // dans public/uploads/ ; le chemin enregistre est "uploads/<nom>".
        // Sans fichier, on garde l'URL fournie (ou l'ancienne photo si le champ la contient).
        if (!empty($_FILES['photo_fichier']) && $_FILES['photo_fichier']['error'] !== UPLOAD_ERR_NO_FILE) {
            $fichier = $_FILES['photo_fichier'];
            $extension = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
            $extensionsOk = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if ($fichier['error'] !== UPLOAD_ERR_OK
                || !in_array($extension, $extensionsOk)
                || getimagesize($fichier['tmp_name']) === false
                || $fichier['size'] > 2000000) {
                $this->flash('danger', 'Photo invalide : image JPG/PNG/WebP/GIF de 2 Mo maximum.');
                $this->redirect('index.php?controller=produit&action=form' . ($data['code'] ? '&code=' . $data['code'] : ''));
            }
            $nomFichier = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', basename($fichier['name']));
            $destination = __DIR__ . '/../../public/uploads/' . $nomFichier;
            if (!move_uploaded_file($fichier['tmp_name'], $destination)) {
                $this->flash('danger', "Erreur lors du chargement de la photo.");
                $this->redirect('index.php?controller=produit&action=form' . ($data['code'] ? '&code=' . $data['code'] : ''));
            }
            $data['photo'] = 'uploads/' . $nomFichier;
        }
        if ($data['photo'] === '') {
            $data['photo'] = 'assets/img/cat-sofa.jpg';
        }

        if ($data['designation'] === '' || $data['code_categorie'] === 0) {
            $this->flash('danger', 'Désignation et catégorie sont obligatoires.');
            $this->redirect('index.php?controller=produit&action=form' . ($data['code'] ? '&code=' . $data['code'] : ''));
        }

        try {
            (new ProduitModel())->save($data);
            $this->flash('success', 'Produit enregistré avec succès.');
        } catch (PDOException $e) {
            $this->flash('danger', "Erreur lors de l'enregistrement du produit.");
        }
        $this->redirect('index.php?controller=produit&action=index');
    }

    // POST index.php?controller=produit&action=delete
    public function delete(): void
    {
        $this->requireAdmin();
        $this->requirePost();
        try {
            (new ProduitModel())->delete((int) ($_POST['code'] ?? 0));
            $this->flash('success', 'Produit supprimé.');
        } catch (PDOException $e) {
            $this->flash('danger', 'Impossible de supprimer ce produit (commande liée ?).');
        }
        $this->redirect('index.php?controller=produit&action=index');
    }
}
