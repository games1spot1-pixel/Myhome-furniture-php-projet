<?php
// app/Models/Model.php -- classe mere des modeles : la connexion PDO est preparee ici, une fois.
class Model
{
    protected $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }
}
