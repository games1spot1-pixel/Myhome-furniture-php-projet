<?php
// app/Controllers/PanierController.php -- le panier en SESSION (Exercice 4 du cours)
//
// Structure gardee dans $_SESSION['panier'] : tableau associatif par code produit
//   $_SESSION['panier'][code] = ['code'=>.., 'designation'=>.., 'prix'=>.., 'qte'=>..]
class PanierController extends Controller
{
    public function __construct()
    {
        if (empty($_SESSION['panier'])) {
            $_SESSION['panier'] = [];
        }
    }

    // GET index.php?controller=panier&action=index : contenu detaille + total
    public function index(): void
    {
        $total = 0;
        foreach ($_SESSION['panier'] as $ligne) {
            $total += $ligne['prix'] * $ligne['qte'];
        }
        $this->render('panier/index', [
            'title' => 'Mon panier',
            'lignes' => $_SESSION['panier'],
            'total'  => $total,
        ]);
    }

    // POST index.php?controller=panier&action=add  (champ hidden "code")
    // Reste sur la meme page (Exercice 4). En AJAX (fetch), repond en JSON avec le nouveau nombre.
    public function add(): void
    {
        $this->requirePost();
        $code    = (int) ($_POST['code'] ?? 0);
        $produit = (new ProduitModel())->findById($code);
        if ($produit === null) {
            $this->flash('danger', 'Produit introuvable.');
            $this->redirect('index.php?controller=produit&action=index');
        }

        // Controle du stock : on ne peut pas commander plus que la quantite disponible
        $dejaDansLePanier = $_SESSION['panier'][$code]['qte'] ?? 0;
        if ($dejaDansLePanier >= (int) $produit['qte']) {
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                header('Content-Type: application/json');
                echo json_encode(['nb' => $this->nombreArticlesPanier(), 'stockMax' => true]);
                return;
            }
            $this->flash('warning', 'Stock maximum atteint pour ce produit.');
            $this->redirect('index.php?controller=produit&action=index');
        }

        if (isset($_SESSION['panier'][$code])) {
            $_SESSION['panier'][$code]['qte']++;
        } else {
            $_SESSION['panier'][$code] = [
                'code'        => $produit['code'],
                'designation' => $produit['designation'],
                'prix'        => (float) $produit['prix'],
                'qte'         => 1,
            ];
        }

        // Reponse AJAX : le badge du panier se met a jour sans recharger la page
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header('Content-Type: application/json');
            echo json_encode(['nb' => $this->nombreArticlesPanier()]);
            return;
        }

        $this->flash('success', 'Produit ajoute au panier.');
        $this->redirect('index.php?controller=produit&action=index');
    }

    // POST index.php?controller=panier&action=update
    // Deux boutons +/- (hidden "op") OU saisie directe de la quantite (champ "qte")
    public function update(): void
    {
        $this->requirePost();
        $code = (int) ($_POST['code'] ?? 0);
        if (!isset($_SESSION['panier'][$code])) {
            $this->redirect('index.php?controller=panier&action=index');
        }

        // Plafond = stock reel en base
        $produit = (new ProduitModel())->findById($code);
        $stockMax = $produit ? (int) $produit['qte'] : 0;

        if (isset($_POST['op'])) {
            if ($_POST['op'] === 'plus') {
                $_SESSION['panier'][$code]['qte']++;
            } elseif ($_POST['op'] === 'moins') {
                $_SESSION['panier'][$code]['qte']--;
            }
        } elseif (isset($_POST['qte'])) {
            $_SESSION['panier'][$code]['qte'] = (int) $_POST['qte'];
        }
        if ($_SESSION['panier'][$code]['qte'] > $stockMax) {
            $_SESSION['panier'][$code]['qte'] = $stockMax;
        }

        if ($_SESSION['panier'][$code]['qte'] <= 0) {
            unset($_SESSION['panier'][$code]);
        }
        $this->redirect('index.php?controller=panier&action=index');
    }

    // POST index.php?controller=panier&action=remove
    public function remove(): void
    {
        $this->requirePost();
        unset($_SESSION['panier'][(int) ($_POST['code'] ?? 0)]);
        $this->redirect('index.php?controller=panier&action=index');
    }

    // Vider le panier puis revenir au catalogue (Exercice 4, question 2)
    public function clear(): void
    {
        $_SESSION['panier'] = [];
        $this->flash('success', 'Panier vide.');
        $this->redirect('index.php?controller=produit&action=index');
    }

    // POST index.php?controller=panier&action=valider : passer la commande (client connecte)
    public function valider(): void
    {
        $this->requireLogin();
        $this->requirePost();

        if (empty($_SESSION['panier'])) {
            $this->flash('warning', 'Votre panier est vide.');
            $this->redirect('index.php?controller=produit&action=index');
        }

        // Verification finale du stock avant d'enregistrer la commande
        foreach ($_SESSION['panier'] as $ligne) {
            $produit = (new ProduitModel())->findById((int) $ligne['code']);
            if ($produit === null || $ligne['qte'] > (int) $produit['qte']) {
                $this->flash('danger', 'Stock insuffisant pour : ' . $ligne['designation']);
                $this->redirect('index.php?controller=panier&action=index');
            }
        }

        $total = 0;
        foreach ($_SESSION['panier'] as $ligne) {
            $total += $ligne['prix'] * $ligne['qte'];
        }

        try {
            $idCommande = (new CommandeModel())->saveCommande(
                (int) $_SESSION['utilisateur']['id'],
                $_SESSION['panier'],
                $total
            );
        } catch (PDOException $e) {
            $this->flash('danger', 'Erreur lors de l enregistrement de la commande.');
            $this->redirect('index.php?controller=panier&action=index');
        }

        $_SESSION['panier'] = [];
        $this->render('commandes/confirmation', [
            'title'      => 'Commande confirmee',
            'idCommande' => $idCommande,
            'total'      => $total,
        ]);
    }
}
