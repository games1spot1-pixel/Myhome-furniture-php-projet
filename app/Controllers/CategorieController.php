<?php
// app/Controllers/CategorieController.php -- Back Office uniquement (admin)
class CategorieController extends Controller
{
    // GET index.php?controller=categorie&action=index
    public function index(): void
    {
        $this->requireAdmin();
        $this->render('categories/index', [
            'title'      => 'Gestion des catégories',
            'categories' => (new CategorieModel())->findAll(),
        ]);
    }

    // GET index.php?controller=categorie&action=form[&code=1]
    public function form(): void
    {
        $this->requireAdmin();
        $categorie = null;
        if (isset($_GET['code'])) {
            $categorie = (new CategorieModel())->findById((int) $_GET['code']);
        }
        $this->render('categories/form', [
            'title'     => $categorie ? 'Modifier une catégorie' : 'Ajouter une catégorie',
            'categorie' => $categorie,
        ]);
    }

    // POST index.php?controller=categorie&action=save
    public function save(): void
    {
        $this->requireAdmin();
        $this->requirePost();
        $data = [
            'code'        => isset($_POST['code']) ? (int) $_POST['code'] : 0,
            'nom'         => trim($_POST['nom'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
        ];
        if ($data['nom'] === '') {
            $this->flash('danger', 'Le nom de la catégorie est obligatoire.');
            $this->redirect('index.php?controller=categorie&action=form');
        }
        try {
            (new CategorieModel())->save($data);
            $this->flash('success', 'Catégorie enregistrée avec succès.');
        } catch (PDOException $e) {
            $this->flash('danger', "Erreur lors de l'enregistrement.");
        }
        $this->redirect('index.php?controller=categorie&action=index');
    }

    // POST index.php?controller=categorie&action=delete
    public function delete(): void
    {
        $this->requireAdmin();
        $this->requirePost();
        try {
            (new CategorieModel())->delete((int) ($_POST['code'] ?? 0));
            $this->flash('success', 'Catégorie supprimée.');
        } catch (PDOException $e) {
            $this->flash('danger', 'Impossible de supprimer : des produits appartiennent à cette catégorie.');
        }
        $this->redirect('index.php?controller=categorie&action=index');
    }
}
