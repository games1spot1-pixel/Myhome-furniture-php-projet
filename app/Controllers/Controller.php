<?php
// app/Controllers/Controller.php -- classe mere (abstract) : les outils communs a tous les controleurs.
abstract class Controller
{
    // Affiche une vue entre le header et le footer.
    // ['produits' => [...]] devient la variable $produits dans la vue (extract).
    protected function render(string $view, array $data = []): void
    {
        // Variables toujours disponibles dans les vues (header) sans les repasser partout :
        try {
            $categoriesMenu = (new CategorieModel())->findAll();
        } catch (PDOException $e) {
            $categoriesMenu = [];
        }
        $data += [
            'utilisateur'    => $_SESSION['utilisateur'] ?? null,
            'panierNb'       => $this->nombreArticlesPanier(),
            'nbVisites'      => $GLOBALS['nbVisites'] ?? 1,
            'categoriesMenu' => $categoriesMenu,
            'message'        => $_SESSION['message'] ?? null,
        ];
        unset($_SESSION['message']); // le message flash ne s'affiche qu'une fois

        extract($data);
        require __DIR__ . '/../Views/layouts/header.php';
        require __DIR__ . '/../Views/' . $view . '.php';
        require __DIR__ . '/../Views/layouts/footer.php';
    }

    // Redirige vers une autre URL et arrete le script (regle du cours : exit apres header)
    protected function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    // Message flash affiche par la vue suivante (apres une redirection)
    protected function flash(string $type, string $texte): void
    {
        $_SESSION['message'] = [$type, $texte];
    }

    // Nombre total d'articles dans le panier de session (badge dans le header)
    protected function nombreArticlesPanier(): int
    {
        $nb = 0;
        if (!empty($_SESSION['panier'])) {
            foreach ($_SESSION['panier'] as $ligne) {
                $nb += $ligne['qte'];
            }
        }
        return $nb;
    }

    // Garde : client connecte obligatoire (sino redirection vers le login)
    protected function requireLogin(): void
    {
        if (empty($_SESSION['utilisateur'])) {
            $this->flash('warning', 'Veuillez vous connecter pour continuer.');
            $this->redirect('index.php?controller=auth&action=loginForm');
        }
    }

    // Garde : client connecte obligatoire (Front Office achat).
    // Un administrateur n'est PAS un client : il ne passe pas de commande et n'a pas de "Mes commandes".
    protected function requireClient(): void
    {
        $this->requireLogin();
        if ($_SESSION['utilisateur']['role'] !== 'client') {
            $this->flash('danger', "Cette action est réservée aux comptes clients. L'administrateur gère la boutique depuis le Back Office.");
            $this->redirect('index.php?controller=produit&action=index');
        }
    }

    // Garde : administrateur connecte obligatoire (Back Office)
    protected function requireAdmin(): void
    {
        $this->requireLogin();
        if ($_SESSION['utilisateur']['role'] !== 'admin') {
            $this->flash('danger', "Accès réservé à l'administrateur.");
            $this->redirect('index.php?controller=produit&action=index');
        }
    }

    // Actions qui modifient la base : acceptees seulement en POST (regle du cours)
    protected function requirePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->flash('warning', 'Action non autorisee sans formulaire.');
            $this->redirect('index.php?controller=produit&action=index');
        }
    }
}
