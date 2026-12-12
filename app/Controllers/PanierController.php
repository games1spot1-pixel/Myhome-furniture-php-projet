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

    // L'administrateur voit le site comme tout le monde, mais sans panier :
    // les boutons sont retires de l'interface, et ceci bloque tout acces direct.
    private function refuserAdmin(): void
    {
        if (!empty($_SESSION['utilisateur']) && $_SESSION['utilisateur']['role'] === 'admin') {
            $this->flash('warning', "Les achats sont réservés aux comptes clients.");
            $this->redirect('index.php?controller=produit&action=index');
        }
    }

    // GET index.php?controller=panier&action=index : contenu detaille + total
    public function index(): void
    {
        $this->refuserAdmin();
        $sousTotal = 0;
        foreach ($_SESSION['panier'] as $ligne) {
            $sousTotal += $ligne['prix'] * $ligne['qte'];
        }
        $remiseInfo = $this->palierRemise($sousTotal);
        $this->render('panier/index', [
            'title'       => 'Mon panier',
            'lignes'      => $_SESSION['panier'],
            'sousTotal'   => $sousTotal,
            'remiseInfo'  => $remiseInfo,
            'totalAPayer' => $remiseInfo['total'],
        ]);
    }

    // Remise Black Friday progressive : plus le sous-total du panier grimpe,
    // plus le pourcentage augmente. Seuils (DT) : 150->10%, 400->20%, 800->30%, 1500->50%, 2500->70%.
    //   remise = sous-total * pourcentage / 100   ;   total a payer = sous-total - remise
    // Retourne aussi le prochain palier (reste a depenser + progression en %) pour l'affichage.
    private function palierRemise(float $sousTotal): array
    {
        $seuils = [400 => 10, 800 => 20, 1200 => 30, 3000 => 50, 4500 => 70];
        $pourcentage = 0;
        $prochainSeuil = null;
        $prochainPourcentage = null;
        foreach ($seuils as $seuil => $pct) {
            if ($sousTotal >= $seuil) {
                $pourcentage = $pct;
            } elseif ($prochainSeuil === null) {
                $prochainSeuil = $seuil;
                $prochainPourcentage = $pct;
            }
        }
        $remise = round($sousTotal * $pourcentage / 100, 2);
        return [
            'pourcentage'         => $pourcentage,
            'remise'              => $remise,
            'total'               => $sousTotal - $remise,
            'prochainSeuil'       => $prochainSeuil,
            'prochainPourcentage' => $prochainPourcentage,
            'reste'               => $prochainSeuil === null ? 0 : $prochainSeuil - $sousTotal,
            'progression'         => $prochainSeuil === null ? 100
                : ($sousTotal > 0 ? round($sousTotal / $prochainSeuil * 100) : 0),
        ];
    }

    // GET index.php?controller=panier&action=resume -- JSON pour le tiroir panier de l'assistant
    public function resume(): void
    {
        header('Content-Type: application/json');
        $this->refuserAdmin();
        $sousTotal = 0;
        $lignes = [];
        foreach ($_SESSION['panier'] as $ligne) {
            $produit = (new ProduitModel())->findById((int) $ligne['code']);
            $montant = $ligne['prix'] * $ligne['qte'];
            $sousTotal += $montant;
            $lignes[] = [
                'code'        => $ligne['code'],
                'designation' => $ligne['designation'],
                'prix'        => $ligne['prix'],
                'qte'         => $ligne['qte'],
                'montant'     => $montant,
                'photo'       => $produit['photo'] ?? '',
            ];
        }
        $remiseInfo = $this->palierRemise($sousTotal);
        echo json_encode([
            'lignes'      => $lignes,
            'nb'          => $this->nombreArticlesPanier(),
            'sousTotal'   => $sousTotal,
            'pourcentage' => $remiseInfo['pourcentage'],
            'remise'      => $remiseInfo['remise'],
            'totalAPayer' => $remiseInfo['total'],
        ]);
    }

    // POST index.php?controller=panier&action=add  (champ hidden "code")
    // Reste sur la meme page (Exercice 4). En AJAX (fetch), repond en JSON avec le nouveau nombre.
    public function add(): void
    {
        $this->refuserAdmin();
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

        $this->flash('success', 'Produit ajouté au panier.');
        $this->redirect('index.php?controller=produit&action=index');
    }

    // POST index.php?controller=panier&action=update
    // Deux boutons +/- (hidden "op") OU saisie directe de la quantite (champ "qte")
    public function update(): void
    {
        $this->refuserAdmin();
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
        $this->refuserAdmin();
        $this->requirePost();
        unset($_SESSION['panier'][(int) ($_POST['code'] ?? 0)]);
        $this->redirect('index.php?controller=panier&action=index');
    }

    // Vider le panier puis revenir au catalogue (Exercice 4, question 2)
    public function clear(): void
    {
        $this->refuserAdmin();
        $_SESSION['panier'] = [];
        $this->flash('success', 'Panier vide.');
        $this->redirect('index.php?controller=produit&action=index');
    }

    // POST index.php?controller=panier&action=valider : passer la commande (client connecte uniquement)
    public function valider(): void
    {
        $this->requireClient();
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

        $sousTotal = 0;
        foreach ($_SESSION['panier'] as $ligne) {
            $sousTotal += $ligne['prix'] * $ligne['qte'];
        }
        $remiseInfo  = $this->palierRemise($sousTotal);
        $totalAPayer = $remiseInfo['total'];

        try {
            $idCommande = (new CommandeModel())->saveCommande(
                (int) $_SESSION['utilisateur']['id'],
                $_SESSION['panier'],
                $totalAPayer,
                $remiseInfo['remise']
            );
        } catch (PDOException $e) {
            $this->flash('danger', "Erreur lors de l'enregistrement de la commande.");
            $this->redirect('index.php?controller=panier&action=index');
        }

        $_SESSION['panier'] = [];
        $this->render('commandes/confirmation', [
            'title'       => 'Commande confirmée',
            'idCommande'  => $idCommande,
            'sousTotal'   => $sousTotal,
            'pourcentage' => $remiseInfo['pourcentage'],
            'remise'      => $remiseInfo['remise'],
            'total'       => $totalAPayer,
        ]);
    }
}
