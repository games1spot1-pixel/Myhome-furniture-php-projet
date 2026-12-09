-- ============================================================
--  MYHOME - Boutique en ligne (recreation inspiree de homycasa.com)
--  Base de donnees MySQL : myhome
--  Nommage = celui du cours (magasin2) :
--    categorie(code, nom, description)
--    produit(code, designation, prix, qte, code_categorie, photo, disponible, promotion)
--  Import : phpMyAdmin > Importer ce fichier   -- OU --
--           mysql -u root < database.sql
--  Comptes de demonstration :
--    admin  : admin@myhome.tn  / admin123   (Back Office)
--    client : client@myhome.tn / client123  (Front Office)
-- ============================================================

CREATE DATABASE IF NOT EXISTS myhome CHARACTER SET utf8mb4;
USE myhome;

DROP TABLE IF EXISTS ligne_commande;
DROP TABLE IF EXISTS commande;
DROP TABLE IF EXISTS produit;
DROP TABLE IF EXISTS utilisateur;
DROP TABLE IF EXISTS categorie;

CREATE TABLE categorie (
    code        INT AUTO_INCREMENT PRIMARY KEY,
    nom         VARCHAR(80)  NOT NULL,
    description VARCHAR(250) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE produit (
    code           INT AUTO_INCREMENT PRIMARY KEY,
    designation    VARCHAR(250) NOT NULL,
    prix           DECIMAL(10,2) NOT NULL,
    qte            INT NOT NULL DEFAULT 0,
    code_categorie INT NOT NULL,
    photo          VARCHAR(500) NOT NULL DEFAULT '',
    disponible     TINYINT(1) NOT NULL DEFAULT 1,
    promotion      TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_produit_categorie FOREIGN KEY (code_categorie)
        REFERENCES categorie(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE utilisateur (
    id    INT AUTO_INCREMENT PRIMARY KEY,
    nom   VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mdp   VARCHAR(255) NOT NULL,
    role  VARCHAR(20)  NOT NULL DEFAULT 'client'   -- 'client' ou 'admin'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE commande (
    id_commande    INT AUTO_INCREMENT PRIMARY KEY,
    id_client      INT NOT NULL,
    date_commande  DATE NOT NULL,
    statut         VARCHAR(30) NOT NULL DEFAULT 'en attente',  -- en attente / validee / livree
    date_livraison DATE NULL,
    total          DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_commande_client FOREIGN KEY (id_client)
        REFERENCES utilisateur(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE ligne_commande (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    id_commande INT NOT NULL,
    code_produit INT NOT NULL,
    quantite    INT NOT NULL,
    prix        DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_ligne_commande FOREIGN KEY (id_commande)
        REFERENCES commande(id_commande),
    CONSTRAINT fk_ligne_produit FOREIGN KEY (code_produit)
        REFERENCES produit(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------- Categories ----------------
INSERT INTO categorie (nom, description) VALUES
 ('Canapes & Fauteuils', 'Sectionals, modular sofas and armchairs for the living room'),
 ('Salle a manger',      'Dining chairs, bar stools, kitchen islands and dining sets'),
 ('Chambre',             'Bed frames, nightstands and bedroom furniture'),
 ('Salle de bain',       'Vanities, mirrors and bathroom cabinets'),
 ('Bureau',              'Office chairs, desks and home-office furniture'),
 ('Meuble & Deco',       'TV stands, sideboards, nesting tables and storage');

-- ---------------- Produits ----------------
-- prix = prix promo affiche, qte = stock, disponible/promo = 1/0
INSERT INTO produit (designation, prix, qte, code_categorie, photo, disponible, promotion) VALUES
 ('Racine 116" Corduroy Modular Sectional Sofa with Ottoman', 1099.00, 6, 1,
  'assets/img/produits/p1.jpg', 1, 1),
 ('Tacoma 99" L-Shape Sectional Sofa with Curved Chaise', 639.00, 8, 1,
  'assets/img/produits/p2.jpg', 1, 1),
 ('Chelsea 107" Tufted Chenille L-Shaped Modular Sofa with Ottoman', 729.00, 5, 1,
  'assets/img/produits/p3.jpg', 1, 0),
 ('Ann High Back Upholstered Dining Chairs Set of 4', 129.00, 14, 2,
  'assets/img/produits/p4.jpg', 1, 1),
 ('HASEEB 26" Swivel Counter Height Bar Stools Set of 2', 169.00, 20, 2,
  'assets/img/produits/p5.jpg', 1, 0),
 ('Charlton 26" Swivel Bar Stools with Walnut Legs Set of 2', 169.00, 12, 2,
  'assets/img/produits/p6.jpg', 1, 1),
 ('Alcamo 54" Kitchen Island with Storage Cabinets and Spice Rack', 239.00, 4, 2,
  'assets/img/produits/p7.jpg', 1, 0),
 ('Adelia Queen Solid Bamboo Platform Bed with Slatted Headboard', 279.00, 9, 3,
  'assets/img/produits/p8.jpg', 1, 1),
 ('Alise King Low-Profile Upholstered Platform Bed', 449.00, 3, 3,
  'assets/img/produits/p9.jpg', 1, 1),
 ('Aina 22" Rattan Nightstand with Drawer and Open Shelf', 79.00, 25, 3,
  'assets/img/produits/p10.jpg', 1, 0),
 ('Vanite salle de bain moderne avec miroir oval', 549.00, 4, 4,
  'assets/img/produits/p11.jpg', 1, 1),
 ('Alintoner 25.6" Adjustable Beige Office Chair', 89.00, 30, 5,
  'assets/img/produits/p12.jpg', 1, 1),
 ('Amsterdam 78" Wood Mid-Century Modern TV Stand', 279.00, 7, 6,
  'assets/img/produits/p13.jpg', 1, 1),
 ('Arona 48" 6-Drawer Sideboard with 3D Diamond Pattern Fronts', 289.00, 5, 6,
  'assets/img/produits/p14.jpg', 1, 0);

-- ---------------- Utilisateurs (password_hash) ----------------
INSERT INTO utilisateur (nom, email, mdp, role) VALUES
 ('Administrateur MyHome', 'admin@myhome.tn',  '$2y$12$nRhVVUBBM1/sdnJFIWZF.uVaLrcB767Q/S6q.Q9MlwVmhU3EunDZC', 'admin'),
 ('Client Demo',           'client@myhome.tn', '$2y$12$e0oZoPkZOaStOAQQ9FqWveuH3meIN7xeg0SZnu.D6sITOJMNLDRzi', 'client');
