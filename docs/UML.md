# UML + conception de la base de donnees — MyHome

## 1. Diagramme de classes (code)

```mermaid
classDiagram
    class Config {
        +DB_HOST
        +DB_PORT
        +DB_NAME
        +dsn() string$
    }
    class Database {
        -pdo$
        +getConnection() PDO$
    }
    class Model {
        #pdo
    }
    class ProduitModel {
        +findAllWithCategorie() array
        +findById(code) array
        +search(categorie, mot, promo) array
        +save(data)
        +delete(code)
    }
    class CategorieModel {
        +findAll() array
        +save(data)
        +delete(code)
    }
    class UtilisateurModel {
        +findByEmail(email) array
        +save(nom, email, mdpHash)
    }
    class CommandeModel {
        +saveCommande(idClient, lignes, total) int
        +findAllWithClient() array
        +updateStatut(id, statut, dateLivraison)
    }
    class Controller {
        <<abstract>>
        #render(view, data)
        #redirect(url)
        #requireAdmin()
    }
    class ProduitController { +index() +detail() +api() +form() +save() +delete() }
    class PanierController { +index() +add() +update() +valider() }
    class AuthController { +login() +register() +logout() }
    class CommandeController { +index() +valider() +mesCommandes() }
    class CategorieController { +index() +form() +save() +delete() }

    Model <|-- ProduitModel
    Model <|-- CategorieModel
    Model <|-- UtilisateurModel
    Model <|-- CommandeModel
    Database --> Model : fournit la connexion PDO unique
    Config --> Database : parametres
    Controller <|-- ProduitController
    Controller <|-- PanierController
    Controller <|-- AuthController
    Controller <|-- CommandeController
    Controller <|-- CategorieController
    ProduitController --> ProduitModel
    PanierController --> ProduitModel
    CommandeController --> CommandeModel
    AuthController --> UtilisateurModel
```

Relations metier : un **Produit** appartient a une **Categorie** ; un **Client**
passe des **Commandes** composees de **Lignes** (produit + quantite + prix).

## 2. MCD / modele relationnel (MySQL, `database.sql`)

```mermaid
erDiagram
    CATEGORIE ||--o{ PRODUIT : "contient"
    UTILISATEUR ||--o{ COMMANDE : "passe"
    COMMANDE ||--|{ LIGNE_COMMANDE : "contient"
    PRODUIT ||--o{ LIGNE_COMMANDE : "commande dans"

    CATEGORIE {
        int code PK
        varchar nom
        varchar description
    }
    PRODUIT {
        int code PK
        varchar designation
        decimal prix
        int qte
        int code_categorie FK
        varchar photo
        tinyint disponible
        tinyint promotion
    }
    UTILISATEUR {
        int id PK
        varchar nom
        varchar email UK
        varchar mdp "password_hash"
        varchar role "client|admin"
    }
    COMMANDE {
        int id_commande PK
        int id_client FK
        date date_commande
        varchar statut "en attente|validee"
        date date_livraison
        decimal total
    }
    LIGNE_COMMANDE {
        int id PK
        int id_commande FK
        int code_produit FK
        int quantite
        decimal prix
    }
```

Nommage volontairement identique au cours (`magasin2`) : `categorie(code, nom)`,
`produit(code, designation, prix, qte, code_categorie)` + les champs de l'enonce
(`photo`, `disponible`, `promotion`, `description`).

## 3. Cas d'utilisation (resume)

- **Visiteur** : consulter le catalogue, filtrer (AJAX), voir le detail, s'inscrire.
- **Client connecte** : ajouter au panier (session), modifier les quantites,
  vider le panier, valider une commande, suivre ses commandes.
- **Administrateur** : login back-office, CRUD produits, CRUD categories,
  valider les commandes (date de livraison + e-mail au client).
