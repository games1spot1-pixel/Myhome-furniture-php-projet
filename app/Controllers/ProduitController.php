<?php
// app/Controllers/ProduitController.php
class ProduitController extends Controller
{
    // GET index.php?controller=produit&action=index
    // Catalogue Front Office : produits lus en PHP au chargement (point de depart de l'exercice AJAX)
    public function index(): void
    {
        $message = null;
        try {
            $categories = (new CategorieModel())->findAll();
            $codeCat    = isset($_GET['categorie']) ? (int) $_GET['categorie'] : 0;
            $promo      = (isset($_GET['promo']) && (int) $_GET['promo'] === 1) ? 1 : 0;
            $produits   = (new ProduitModel())->search($codeCat, '', $promo);
        } catch (PDOException $e) {
            $categories = [];
            $produits   = [];
            $codeCat    = 0;
            $promo      = 0;
            $message    = ['danger', 'Impossible de charger les produits.'];
        }

        $this->render('produits/index', [
            'title'      => 'MyHome - Meubles & Deco',
            'produits'   => $produits,
            'categories' => $categories,
            'codeCat'    => $codeCat,
            'promo'      => $promo,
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
        $produits = [];
        try {
            $produits = (new ProduitModel())->search($codeCat, $mot, $promo);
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
            'prix'           => max(0, (float) ($_POST['prix'] ?? 0)),
            'qte'            => max(0, (int) ($_POST['qte'] ?? 0)),
            'code_categorie' => (int) ($_POST['code_categorie'] ?? 0),
            'photo'          => trim($_POST['photo'] ?? '') ?: 'assets/img/cat-sofa.jpg',
            'disponible'     => isset($_POST['disponible']) ? 1 : 0,
            'promotion'      => isset($_POST['promotion']) ? 1 : 0,
        ];

        if ($data['designation'] === '' || $data['code_categorie'] === 0) {
            $this->flash('danger', 'Designation et categorie sont obligatoires.');
            $this->redirect('index.php?controller=produit&action=form' . ($data['code'] ? '&code=' . $data['code'] : ''));
        }

        try {
            (new ProduitModel())->save($data);
            $this->flash('success', 'Produit enregistre avec succes.');
        } catch (PDOException $e) {
            $this->flash('danger', 'Erreur lors de l enregistrement du produit.');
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
            $this->flash('success', 'Produit supprime.');
        } catch (PDOException $e) {
            $this->flash('danger', 'Impossible de supprimer ce produit (commande liee ?).');
        }
        $this->redirect('index.php?controller=produit&action=index');
    }
}
