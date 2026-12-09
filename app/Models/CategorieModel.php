<?php
// app/Models/CategorieModel.php -- SQL des categories, rien d'autre.
class CategorieModel extends Model
{
    public function findAll(): array
    {
        return $this->pdo->query('SELECT * FROM categorie ORDER BY code')->fetchAll();
    }

    public function findById(int $code): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM categorie WHERE code = ?');
        $stmt->execute([$code]);
        $categorie = $stmt->fetch();
        return $categorie === false ? null : $categorie;
    }

    // $data cles : nom, description (+ code si modification)
    public function save(array $data): void
    {
        if (!empty($data['code'])) {
            $stmt = $this->pdo->prepare('UPDATE categorie SET nom = ?, description = ? WHERE code = ?');
            $stmt->execute([$data['nom'], $data['description'], $data['code']]);
        } else {
            $stmt = $this->pdo->prepare('INSERT INTO categorie (nom, description) VALUES (?, ?)');
            $stmt->execute([$data['nom'], $data['description']]);
        }
    }

    public function delete(int $code): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM categorie WHERE code = ?');
        $stmt->execute([$code]);
    }
}
