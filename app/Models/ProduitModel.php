<?php
// app/Models/ProduitModel.php -- TOUT le SQL des produits est ici (jamais dans les vues).
// Requetes preparees (prepare/execute) partout ou il y a une donnee utilisateur : anti-injection SQL.
class ProduitModel extends Model
{
    // Liste complete, avec le nom de la categorie (JOIN) -- meme nom que dans le cours
    public function findAllWithCategorie(): array
    {
        $sql = 'SELECT p.*, c.nom AS nom_categorie
                FROM produit p
                JOIN categorie c ON c.code = p.code_categorie
                WHERE p.disponible = 1
                ORDER BY p.code';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function findById(int $code): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, c.nom AS nom_categorie
             FROM produit p JOIN categorie c ON c.code = p.code_categorie
             WHERE p.code = ?'
        );
        $stmt->execute([$code]);
        $produit = $stmt->fetch();
        return $produit === false ? null : $produit;
    }

    // Recherche AJAX : par categorie + mot-cle + promotions seulement.
    // Les criteres vides (0 / '') sont ignores.
    public function search(int $codeCategorie = 0, string $mot = '', int $promoOnly = 0): array
    {
        $sql = 'SELECT p.*, c.nom AS nom_categorie
                FROM produit p JOIN categorie c ON c.code = p.code_categorie
                WHERE p.disponible = 1';
        $params = [];

        if ($codeCategorie > 0) {
            $sql .= ' AND p.code_categorie = :categorie';
            $params['categorie'] = $codeCategorie;
        }
        if ($mot !== '') {
            $sql .= ' AND p.designation LIKE :mot';
            $params['mot'] = '%' . $mot . '%';
        }
        if ($promoOnly === 1) {
            $sql .= ' AND p.promotion = 1';
        }
        $sql .= ' ORDER BY p.code';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ---- Back Office : creation / modification ----
    // $data cles : designation, description, prix, qte, code_categorie, photo, disponible, promotion (+ code si modification)
    public function save(array $data): void
    {
        if (!empty($data['code'])) {
            $stmt = $this->pdo->prepare(
                'UPDATE produit SET designation = ?, description = ?, prix = ?, qte = ?, code_categorie = ?,
                 photo = ?, disponible = ?, promotion = ? WHERE code = ?'
            );
            $stmt->execute([
                $data['designation'], $data['description'] ?? '', $data['prix'], $data['qte'], $data['code_categorie'],
                $data['photo'], $data['disponible'], $data['promotion'], $data['code'],
            ]);
        } else {
            $stmt = $this->pdo->prepare(
                'INSERT INTO produit (designation, description, prix, qte, code_categorie, photo, disponible, promotion)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $data['designation'], $data['description'] ?? '', $data['prix'], $data['qte'], $data['code_categorie'],
                $data['photo'], $data['disponible'], $data['promotion'],
            ]);
        }
    }

    public function delete(int $code): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM produit WHERE code = ?');
        $stmt->execute([$code]);
    }
}
