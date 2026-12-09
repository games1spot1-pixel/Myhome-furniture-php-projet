<?php
// app/Models/UtilisateurModel.php -- inscription / connexion des clients et de l'admin.
class UtilisateurModel extends Model
{
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM utilisateur WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        return $user === false ? null : $user;
    }

    // Inscription d'un nouveau client (mot de passe deja hache par le controleur : password_hash)
    public function save(string $nom, string $email, string $mdpHash): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO utilisateur (nom, email, mdp, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([$nom, $email, $mdpHash, 'client']);
    }
}
