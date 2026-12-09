<?php
// app/Controllers/AuthController.php -- inscription / connexion / deconnexion (sessions + cookies)
class AuthController extends Controller
{
    // GET index.php?controller=auth&action=loginForm
    public function loginForm(): void
    {
        // Cookie "email_souvenir" (case "se souvenir de moi") : on pre-remplit l'email
        $emailSouvenir = $_COOKIE['email_souvenir'] ?? '';
        $this->render('auth/login', [
            'title'         => 'Connexion',
            'emailSouvenir' => $emailSouvenir,
        ]);
    }

    // POST index.php?controller=auth&action=login
    public function login(): void
    {
        $this->requirePost();
        $email = trim($_POST['email'] ?? '');
        $mdp   = $_POST['mdp'] ?? '';

        $user = (new UtilisateurModel())->findByEmail($email);

        // password_verify compare le mot de passe saisi avec le hash stocke en base
        if ($user === null || !password_verify($mdp, $user['mdp'])) {
            $this->flash('danger', 'Email ou mot de passe incorrect.');
            $this->redirect('index.php?controller=auth&action=loginForm');
        }

        // Session : l'utilisateur connecte, disponible sur toutes les pages
        $_SESSION['utilisateur'] = [
            'id'    => $user['id'],
            'nom'   => $user['nom'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ];

        // Cookie "se souvenir de moi" : 30 jours, sinon on le supprime (date passee)
        if (isset($_POST['remember'])) {
            setcookie('email_souvenir', $email, time() + (86400 * 30), '/');
        } else {
            setcookie('email_souvenir', '', time() - 3600, '/');
        }

        $this->flash('success', 'Bienvenue, ' . $user['nom'] . ' !');

        if ($user['role'] === 'admin') {
            $this->redirect('index.php?controller=commande&action=index');
        }
        $this->redirect('index.php?controller=produit&action=index');
    }

    // GET index.php?controller=auth&action=registerForm
    public function registerForm(): void
    {
        $this->render('auth/register', ['title' => 'Inscription']);
    }

    // POST index.php?controller=auth&action=register
    public function register(): void
    {
        $this->requirePost();
        $nom   = trim($_POST['nom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $mdp   = $_POST['mdp'] ?? '';

        if ($nom === '' || $email === '' || strlen($mdp) < 4) {
            $this->flash('danger', 'Nom, e-mail et mot de passe (4 caractères min.) sont obligatoires.');
            $this->redirect('index.php?controller=auth&action=registerForm');
        }
        if ((new UtilisateurModel())->findByEmail($email) !== null) {
            $this->flash('warning', 'Un compte existe déjà avec cet e-mail. Connectez-vous.');
            $this->redirect('index.php?controller=auth&action=loginForm');
        }

        (new UtilisateurModel())->save($nom, $email, password_hash($mdp, PASSWORD_DEFAULT));

        $_SESSION['utilisateur'] = [
            'id'    => (new UtilisateurModel())->findByEmail($email)['id'],
            'nom'   => $nom,
            'email' => $email,
            'role'  => 'client',
        ];
        $this->flash('success', 'Compte créé ! Bienvenue chez MyHome, ' . $nom . '.');
        $this->redirect('index.php?controller=produit&action=index');
    }

    // GET index.php?controller=auth&action=logout
    public function logout(): void
    {
        session_unset();   // supprime les variables de session
        session_destroy(); // detruit la session (cours : Sessions)
        $this->redirect('index.php?controller=produit&action=index');
    }
}
