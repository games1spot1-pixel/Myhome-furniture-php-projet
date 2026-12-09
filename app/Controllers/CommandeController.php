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
            $model->updateStatut($idCommande, 'validée', $dateLivraison);
            $commande    = $model->findById($idCommande);
            $clientInfos = $model->findWithClient($idCommande);
            $emailClient = $clientInfos['email_client'] ?? '';
            $nomClient   = $clientInfos['nom_client'] ?? '';
        } catch (PDOException $e) {
            $this->flash('danger', 'Erreur lors de la validation.');
            $this->redirect('index.php?controller=commande&action=index');
        }

        // Envoi SMTP reel (config/mail.php). Si le SMTP refuse ou n'est pas configure,
        // la commande reste validee mais l'admin voit un avertissement honnete.
        $envoye = Mailer::envoyerConfirmation(
            $emailClient, $nomClient, $idCommande, (string) ($commande['total'] ?? ''), $dateLivraison
        );
        if ($envoye) {
            $this->flash('success', 'Commande #' . $idCommande . ' validée. E-mail de confirmation envoyé à '
                . $emailClient . ' : livraison le ' . $dateLivraison . '.');
        } else {
            $this->flash('warning', 'Commande #' . $idCommande . ' validée, mais e-mail NON envoyé à '
                . $emailClient . ' (SMTP absent ou refusé : vérifiez config/mail.php). Livraison le '
                . $dateLivraison . '.');
        }
        $this->redirect('index.php?controller=commande&action=index');
    }

    // GET index.php?controller=commande&action=mesCommandes -- Front (client connecte uniquement, pas l'admin)
    public function mesCommandes(): void
    {
        $this->requireClient();
        $this->render('commandes/mes', [
            'title'     => 'Mes commandes',
            'commandes' => (new CommandeModel())->findByClient((int) $_SESSION['utilisateur']['id']),
        ]);
    }
}
