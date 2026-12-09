-- ============================================================
--  MYHOME - Boutique en ligne (recreation inspiree de homycasa.com)
--  Base de donnees MySQL : myhome
--  Nommage = celui du cours (magasin2) :
--    categorie(code, nom, description)
--    produit(code, designation, prix, qte, code_categorie, photo, disponible, promotion)
--  Import : phpMyAdmin > Importer ce fichier   -- OU --
--           mysql --default-character-set=utf8mb4 -u root < database.sql
--  (charset explicite indispensable sous Windows, sinon les accents sont corrompus)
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
    statut         VARCHAR(30) NOT NULL DEFAULT 'en attente',  -- en attente / validée / livrée
    date_livraison DATE NULL,
    total          DECIMAL(10,2) NOT NULL,   -- montant apres remise Black Friday
    remise         DECIMAL(10,2) NOT NULL DEFAULT 0,  -- montant de la remise accordee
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
 ('Canapés & Fauteuils', 'Canapés modulaires, sectionnels et fauteuils pour le salon'),
 ('Salle à manger',      'Chaises, tabourets de bar, îlots de cuisine et ensembles à manger'),
 ('Chambre',             'Cadres de lit, tables de chevet et mobilier de chambre'),
 ('Salle de bain',       'Meubles-lavabos, miroirs et rangements de salle de bain'),
 ('Bureau',              'Chaises de bureau, bureaux et mobilier de bureau'),
 ('Meubles & Déco',      'Meubles TV, buffets, tables gigognes et rangement');

-- ---------------- Produits ----------------
-- prix = prix promo affiche, qte = stock, disponible/promo = 1/0
INSERT INTO produit (designation, prix, qte, code_categorie, photo, disponible, promotion) VALUES
 ('Canapé sectionnel modulaire Racine en velours côtelé avec ottomane', 1099.00, 6, 1,
  'assets/img/produits/p1.jpg', 1, 1),
 ('Canapé sectionnel Tacoma en L avec chaise longue incurvée', 639.00, 8, 1,
  'assets/img/produits/p2.jpg', 1, 1),
 ('Canapé sectionnel modulaire Chelsea en L capitonné en tissu chenille avec ottomane', 729.00, 5, 1,
  'assets/img/produits/p3.jpg', 1, 0),
 ('Chaises de salle à manger Ann capitonnées à dossier haut (jeu de 4)', 129.00, 14, 2,
  'assets/img/produits/p4.jpg', 1, 1),
 ('Tabourets de bar pivotants Haseeb 26" en tissu (jeu de 2)', 169.00, 20, 2,
  'assets/img/produits/p5.jpg', 1, 0),
 ('Tabourets de bar pivotants Charlton 26" aux pieds en métal noyer (jeu de 2)', 169.00, 12, 2,
  'assets/img/produits/p6.jpg', 1, 1),
 ('Îlot de cuisine Alcamo 54" avec placards et porte-épices', 239.00, 4, 2,
  'assets/img/produits/p7.jpg', 1, 0),
 ('Lit double Adelia en bambou massif à lattes avec tête et pied de lit', 279.00, 9, 3,
  'assets/img/produits/p8.jpg', 1, 1),
 ('Lit king size Alise bas capitonné avec tête de lit boutonnée', 449.00, 3, 3,
  'assets/img/produits/p9.jpg', 1, 1),
 ('Table de chevet Aina 22" en rotin avec tiroir et étagère ouverte', 79.00, 25, 3,
  'assets/img/produits/p10.jpg', 1, 0),
 ('Vanité de salle de bain moderne avec miroir ovale', 549.00, 4, 4,
  'assets/img/produits/p11.jpg', 1, 1),
 ('Chaise de bureau Alintoner réglable beige', 89.00, 30, 5,
  'assets/img/produits/p12.jpg', 1, 1),
 ('Meuble TV Amsterdam 78" en bois style mid-century avec placards', 279.00, 7, 6,
  'assets/img/produits/p13.jpg', 1, 1),
 ('Buffet Arona 48" à 6 tiroirs aux façades à motif losange 3D', 289.00, 5, 6,
  'assets/img/produits/p14.jpg', 1, 0);

-- ---------------- Utilisateurs (password_hash) ----------------
INSERT INTO utilisateur (nom, email, mdp, role) VALUES
 ('Administrateur MyHome', 'admin@myhome.tn',  '$2y$12$nRhVVUBBM1/sdnJFIWZF.uVaLrcB767Q/S6q.Q9MlwVmhU3EunDZC', 'admin'),
 ('Client Demo',           'client@myhome.tn', '$2y$12$e0oZoPkZOaStOAQQ9FqWveuH3meIN7xeg0SZnu.D6sITOJMNLDRzi', 'client');
