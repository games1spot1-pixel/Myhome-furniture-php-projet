<?php
// app/Models/CommandeModel.php -- passer une commande (Front) + suivi des commandes (Back).
class CommandeModel extends Model
{
    // Enregistre la commande + ses lignes, puis diminue le stock. $lignes = le panier de session.
    // $total = montant REELLEMENT paye (apres remise Black Friday), $remise = montant de la remise.
    public function saveCommande(int $idClient, array $lignes, float $total, float $remise = 0): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO commande (id_client, date_commande, statut, total, remise) VALUES (?, CURDATE(), ?, ?, ?)'
        );
        $stmt->execute([$idClient, 'en attente', $total, $remise]);
        $idCommande = (int) $this->pdo->lastInsertId();

        $stmtLigne = $this->pdo->prepare(
            'INSERT INTO ligne_commande (id_commande, code_produit, quantite, prix) VALUES (?, ?, ?, ?)'
        );
        // Stock diminue, et disponibilite recalculee : qte > 0 sinon produit indisponible.
        $stmtStock = $this->pdo->prepare(
            'UPDATE produit SET qte = qte - ?, disponible = IF(qte - ? > 0, 1, 0) WHERE code = ?'
        );

        foreach ($lignes as $ligne) {
            $stmtLigne->execute([$idCommande, $ligne['code'], $ligne['qte'], $ligne['prix']]);
            $stmtStock->execute([$ligne['qte'], $ligne['qte'], $ligne['code']]);
        }
        return $idCommande;
    }

    // Back Office : toutes les commandes avec le nom du client
    public function findAllWithClient(): array
    {
        return $this->pdo->query(
            'SELECT c.*, u.nom AS nom_client, u.email AS email_client
             FROM commande c JOIN utilisateur u ON u.id = c.id_client
             ORDER BY c.id_commande DESC'
        )->fetchAll();
    }

    // Front Office : les commandes d'UN client connecte
    public function findByClient(int $idClient): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM commande WHERE id_client = ? ORDER BY id_commande DESC'
        );
        $stmt->execute([$idClient]);
        return $stmt->fetchAll();
    }

    public function findById(int $idCommande): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM commande WHERE id_commande = ?');
        $stmt->execute([$idCommande]);
        $commande = $stmt->fetch();
        return $commande === false ? null : $commande;
    }

    // Une commande + l'email de son client (pour lui envoyer l'e-mail de validation)
    public function findWithClient(int $idCommande): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.*, u.nom AS nom_client, u.email AS email_client
             FROM commande c JOIN utilisateur u ON u.id = c.id_client
             WHERE c.id_commande = ?'
        );
        $stmt->execute([$idCommande]);
        $commande = $stmt->fetch();
        return $commande === false ? null : $commande;
    }

    // Validation par l'admin : nouveau statut + date de livraison
    public function updateStatut(int $idCommande, string $statut, ?string $dateLivraison): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE commande SET statut = ?, date_livraison = ? WHERE id_commande = ?'
        );
        $stmt->execute([$statut, $dateLivraison, $idCommande]);
    }
}
