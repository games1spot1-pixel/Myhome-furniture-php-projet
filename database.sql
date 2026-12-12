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
    description    TEXT NOT NULL,
    prix           DECIMAL(10,2) NOT NULL,   -- prix actuel (prix promo si promotion = 1)
    prix_barre     DECIMAL(10,2) NULL,       -- prix d'origine barre, affiche crossed-out quand promotion = 1
    qte            INT NOT NULL DEFAULT 0,
    code_categorie INT NOT NULL,
    photo          VARCHAR(500) NOT NULL DEFAULT '',
    disponible     TINYINT(1) NOT NULL DEFAULT 1,
    promotion      TINYINT(1) NOT NULL DEFAULT 0,
    est_nouveau    TINYINT(1) NOT NULL DEFAULT 0,  -- force le badge "Nouveau" (en plus de la regle 30 jours)
    cree_le        DATE NOT NULL DEFAULT (CURDATE()),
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
INSERT INTO produit (designation, description, prix, prix_barre, qte, code_categorie, photo, disponible, promotion, est_nouveau, cree_le) VALUES
 ('Canapé sectionnel modulaire Racine en velours côtelé avec ottomane',
  'Canapé sectionnel modulaire en L composé de plusieurs modules et livré avec une ottomane assortie. Revêtement en velours côtelé doux, assise profonde et dossier incliné, pensé pour se détendre à plusieurs dans le salon, télévision ou discussion. Style contemporain chaleureux, modules réarrangeables selon la pièce.',
  1099.00, 1499.00, 6, 1, 'assets/img/produits/p1.jpg', 1, 1, 0, CURDATE() - INTERVAL 60 DAY),
 ('Canapé sectionnel Tacoma en L avec chaise longue incurvée',
  'Canapé sectionnel en L avec chaise longue incurvée intégrée permettant de s''allonger confortablement pour regarder la télévision ou se reposer à deux. Revêtement en tissu, lignes arrondies, esprit cocooning adapté au salon familial, bon compromis entre place assise et détente prolongée.',
  639.00, 899.00, 8, 1, 'assets/img/produits/p2.jpg', 1, 1, 0, CURDATE() - INTERVAL 60 DAY),
 ('Canapé sectionnel modulaire Chelsea en L capitonné en tissu chenille avec ottomane',
  'Canapé sectionnel modulaire en L au tissu chenille capitonné, livré avec ottomane. Assises et dossiers généreux pour les grands salons et les familles, toucher doux du chenille, silhouette tuftée élégante qui convient aux intérieurs modernes comme classiques.',
  729.00, NULL, 5, 1, 'assets/img/produits/p3.jpg', 1, 0, 1, CURDATE() - INTERVAL 60 DAY),
 ('Chaises de salle à manger Ann capitonnées à dossier haut (jeu de 4)',
  'Jeu de 4 chaises de salle à manger à dossier haut capitonné et pieds en métal noir. Assise rembourrée confortable pour les repas longs, finition effet daim qui s''accorde avec les tables en bois et les salles à manger contemporaines.',
  129.00, 239.00, 14, 2, 'assets/img/produits/p4.jpg', 1, 1, 0, CURDATE() - INTERVAL 60 DAY),
 ('Tabourets de bar pivotants Haseeb 26" en tissu (jeu de 2)',
  'Jeu de 2 tabourets de bar pivotants hauteur comptoir (26 pouces) en tissu, assise rembourrée et dossier enveloppant. Idéals pour un îlot de cuisine ou un coin repas informel, pivotement pratique au quotidien.',
  169.00, NULL, 20, 2, 'assets/img/produits/p5.jpg', 1, 0, 0, CURDATE() - INTERVAL 60 DAY),
 ('Tabourets de bar pivotants Charlton 26" aux pieds en métal noyer (jeu de 2)',
  'Jeu de 2 tabourets de bar pivotants hauteur comptoir (26 pouces) aux pieds en métal effet noyer. Tissu rembourré brun vintage, assise pivotante pratique autour d''un îlot ou d''un bar.',
  169.00, 249.00, 12, 2, 'assets/img/produits/p6.jpg', 1, 1, 0, CURDATE() - INTERVAL 60 DAY),
 ('Îlot de cuisine Alcamo 54" avec placards et porte-épices',
  'Îlot de cuisine de 54 pouces avec placards de rangement fermés et porte-épices intégré. Apporte un plan de travail supplémentaire et du rangement organisé pour cuisiner à plusieurs, dans une cuisine ouverte sur le séjour.',
  239.00, NULL, 4, 2, 'assets/img/produits/p7.jpg', 1, 0, 1, CURDATE() - INTERVAL 60 DAY),
 ('Lit double Adelia en bambou massif à lattes avec tête et pied de lit',
  'Cadre de lit double en bambou massif avec tête et pied de lit à lattes. Structure en bois naturel au style apaisant, sommier à lattes intégré, adapté aux chambres sobres et lumineuses, montage simple.',
  279.00, 459.00, 9, 3, 'assets/img/produits/p8.jpg', 1, 1, 0, CURDATE() - INTERVAL 60 DAY),
 ('Lit king size Alise bas capitonné avec tête de lit boutonnée',
  'Cadre de lit king size au profil bas, tête de lit capitonnée et boutonnée en tissu. Silhouette épurée et confortable pour une chambre parentale moderne, espace de couchage généreux pour deux personnes.',
  449.00, 739.00, 3, 3, 'assets/img/produits/p9.jpg', 1, 1, 0, CURDATE() - INTERVAL 60 DAY),
 ('Table de chevet Aina 22" en rotin avec tiroir et étagère ouverte',
  'Table de chevet en rotin de 22 pouces avec un tiroir et une étagère ouverte. Format compact pour les petites chambres, esprit naturel et léger, pratique pour poser livre, lampe et téléphone près du lit.',
  79.00, NULL, 25, 3, 'assets/img/produits/p10.jpg', 1, 0, 0, CURDATE() - INTERVAL 60 DAY),
 ('Vanité de salle de bain moderne avec miroir ovale',
  'Meuble de salle de bain moderne avec miroir ovale et vasque intégrée au design marbré. Apporte du rangement pour les produits de toilette et un point focal lumineux, adapté aux salles de bain contemporaines.',
  549.00, 799.00, 4, 4, 'assets/img/produits/p11.jpg', 1, 1, 1, CURDATE() - INTERVAL 60 DAY),
 ('Chaise de bureau Alintoner réglable beige',
  'Chaise de bureau réglable en tissu beige, assise rembourrée pensée pour les longues sessions de télétravail. Hauteur ajustable, teinte douce qui s''intègre aux bureaux clairs et aux espaces de travail à domicile.',
  89.00, 159.00, 30, 5, 'assets/img/produits/p12.jpg', 1, 1, 0, CURDATE() - INTERVAL 60 DAY),
 ('Meuble TV Amsterdam 78" en bois style mid-century avec placards',
  'Meuble TV long de 78 pouces en bois au style mid-century, avec placards de rangement fermés. Longueur adaptée aux grands écrans, esthétique chaleureuse qui structure le mur du salon tout en cachant câbles et accessoires.',
  279.00, 429.00, 7, 6, 'assets/img/produits/p13.jpg', 1, 1, 0, CURDATE() - INTERVAL 60 DAY),
 ('Buffet Arona 48" à 6 tiroirs aux façades à motif losange 3D',
  'Buffet de 48 pouces à six tiroirs aux façades à motif losange en relief. Grand volume de rangement pour la salle à manger ou l''entrée, pièce statement qui sert aussi de support pour vaisselle ou décoration.',
  289.00, NULL, 5, 6, 'assets/img/produits/p14.jpg', 1, 0, 0, CURDATE() - INTERVAL 60 DAY);

-- ---------------- Utilisateurs (password_hash) ----------------
INSERT INTO utilisateur (nom, email, mdp, role) VALUES
 ('Administrateur MyHome', 'admin@myhome.tn',  '$2y$12$nRhVVUBBM1/sdnJFIWZF.uVaLrcB767Q/S6q.Q9MlwVmhU3EunDZC', 'admin'),
 ('Client Demo',           'client@myhome.tn', '$2y$12$e0oZoPkZOaStOAQQ9FqWveuH3meIN7xeg0SZnu.D6sITOJMNLDRzi', 'client');
