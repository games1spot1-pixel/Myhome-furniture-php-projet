<?php
// app/Controllers/CommandeController.php -- suivi des commandes (Back) + mes commandes (Front)
class CommandeController extends Controller
{
    // GET index.php?controller=commande&action=index -- Back Office (admin)
    public function index(): void
    {
        $this->requireAdmin();
        $this->render('commandes/index', [
            'title'     => 'Suivi des commandes',
            'commandes' => (new CommandeModel())->findAllWithClient(),
        ]);
    }

    // POST index.php?controller=commande&action=valider
    // Une commande validee par l'admin => e-mail au client avec la date de livraison
    public function valider(): void
    {
        $this->requireAdmin();
        $this->requirePost();

        $idCommande    = (int) ($_POST['id_commande'] ?? 0);
        $dateLivraison = trim($_POST['date_livraison'] ?? '');
        if ($dateLivraison === '' || $dateLivraison < date('Y-m-d')) {
            $this->flash('danger', 'Choisissez une date de livraison.');
            $this->redirect('index.php?controller=commande&action=index');
        }

        try {
            $model = new CommandeModel();
            $model->updateStatut($idCommande, 'validee', $dateLivraison);
            $commande    = $model->findById($idCommande);
            $emailClient = $model->findWithClient($idCommande)['email_client'] ?? '';
        } catch (PDOException $e) {
            $this->flash('danger', 'Erreur lors de la validation.');
            $this->redirect('index.php?controller=commande&action=index');
        }

        $sujet  = 'MyHome - Votre commande #' . $idCommande . ' est validee';
        $corps  = "Bonjour,\n\nVotre commande #" . $idCommande . " (total : " . $commande['total'] . " DT) "
                . "est validee. Livraison prevue le " . $dateLivraison . ".\n\nMerci de votre confiance !\nMyHome Furniture & Decor";
        @mail($emailClient, $sujet, $corps); // sur WAMP sans serveur mail, le message s'affiche a l'admin (voir README)

        $this->flash('success', 'Commande #' . $idCommande . ' validee. E-mail envoye a ' . $emailClient
            . ' : livraison le ' . $dateLivraison . '.');
        $this->redirect('index.php?controller=commande&action=index');
    }

    // GET index.php?controller=commande&action=mesCommandes -- Front (client connecte)
    public function mesCommandes(): void
    {
        $this->requireLogin();
        $this->render('commandes/mes', [
            'title'     => 'Mes commandes',
            'commandes' => (new CommandeModel())->findByClient((int) $_SESSION['utilisateur']['id']),
        ]);
    }
}
