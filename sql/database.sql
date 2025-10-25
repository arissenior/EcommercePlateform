-- Base de données ecommerce_chaussures
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Création de la base de données
DROP DATABASE IF EXISTS ecommerce_chaussures;
CREATE DATABASE ecommerce_chaussures CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecommerce_chaussures;

-- Table des clients
CREATE TABLE clients (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR (100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    date_naissance DATE,
    genre ENUM('homme', 'femme', 'autre'),
    newsletter BOOLEAN DEFAULT false,
    statut ENUM('actif', 'inactif', 'suspendu') DEFAULT 'actif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_statut (statut)
);

-- Table des tokens "remember me"
CREATE TABLE remember_tokens (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL,
    token VARCHAR(64) UNIQUE NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_expires (expires_at)
);

-- Table des catégories
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(50) NOT NULL,
    slug VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    image VARCHAR(255),
    ordre INT DEFAULT 0,
    statut ENUM('actif', 'inactif') DEFAULT 'actif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_slug (slug),
    INDEX idx_statut (statut)
);

-- Table des produits
CREATE TABLE produits (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    description_courte TEXT,
    prix DECIMAL(10,2) NOT NULL,
    prix_promo DECIMAL(10,2),
    categorie_id INT NOT NULL,
    marque VARCHAR(50),
    sku VARCHAR(50) UNIQUE NOT NULL,
    stock INT DEFAULT 0,
    stock_alerte INT DEFAULT 5,
    couleurs JSON,
    tailles JSON,
    images JSON,
    caracteristiques JSON,
    statut ENUM('actif', 'inactif', 'rupture') DEFAULT 'actif',
    featured BOOLEAN DEFAULT false,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id),
    INDEX idx_slug (slug),
    INDEX idx_categorie (categorie_id),
    INDEX idx_prix (prix),
    INDEX idx_statut (statut),
    INDEX idx_featured (featured)
);

-- Table des avis produits
CREATE TABLE avis (
    id INT PRIMARY KEY AUTO_INCREMENT,
    produit_id INT NOT NULL,
    client_id INT NOT NULL,
    note TINYINT CHECK (note >= 1 AND note <= 5),
    commentaire TEXT,
    statut ENUM('en_attente', 'approuve', 'rejete') DEFAULT 'en_attente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    UNIQUE KEY unique_avis (produit_id, client_id),
    INDEX idx_produit (produit_id),
    INDEX idx_client (client_id),
    INDEX idx_statut (statut)
);

-- Table des wishlists
CREATE TABLE wishlists (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL,
    produit_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist (client_id, produit_id),
    INDEX idx_client (client_id)
);

-- Table des adresses
CREATE TABLE adresses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL,
    type ENUM('livraison', 'facturation') NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    nom VARCHAR(50) NOT NULL,
    adresse TEXT NOT NULL,
    complement TEXT,
    code_postal VARCHAR(10) NOT NULL,
    ville VARCHAR(50) NOT NULL,
    pays VARCHAR(50) DEFAULT 'Cameroun',
    telephone VARCHAR(20),
    principale BOOLEAN DEFAULT false,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    INDEX idx_client (client_id),
    INDEX idx_type (type),
    INDEX idx_principale (principale)
);

-- Table des commandes
CREATE TABLE commandes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    numero_commande VARCHAR(20) UNIQUE NOT NULL,
    client_id INT NOT NULL,
    adresse_livraison_id INT NOT NULL,
    adresse_facturation_id INT NOT NULL,
    statut ENUM('en_attente', 'confirmee', 'en_preparation', 'expediee', 'livree', 'annulee') DEFAULT 'en_attente',
    total DECIMAL(10,2) NOT NULL,
    frais_livraison DECIMAL(10,2) DEFAULT 0,
    methode_paiement ENUM('carte', 'paypal', 'orange_money', 'mtn_money', 'livraison'),
    statut_paiement ENUM('en_attente', 'paye', 'echec', 'rembourse') DEFAULT 'en_attente',
    transaction_id VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id),
    FOREIGN KEY (adresse_livraison_id) REFERENCES adresses(id),
    FOREIGN KEY (adresse_facturation_id) REFERENCES adresses(id),
    INDEX idx_numero (numero_commande),
    INDEX idx_client (client_id),
    INDEX idx_statut (statut),
    INDEX idx_created (created_at)
);

-- Table des lignes de commande
CREATE TABLE lignes_commande (
    id INT PRIMARY KEY AUTO_INCREMENT,
    commande_id INT NOT NULL,
    produit_id INT NOT NULL,
    quantite INT NOT NULL,
    prix_unitaire DECIMAL(10,2) NOT NULL,
    total_ligne DECIMAL(10,2) NOT NULL,
    couleur VARCHAR(30),
    taille VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id),
    INDEX idx_commande (commande_id)
);

-- Table du panier
CREATE TABLE paniers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL,
    produit_id INT NOT NULL,
    quantite INT NOT NULL DEFAULT 1,
    couleur VARCHAR(30),
    taille VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE,
    UNIQUE KEY unique_panier (client_id, produit_id, couleur, taille),
    INDEX idx_client (client_id)
);

-- Table des logs d'activité
CREATE TABLE activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL,
    INDEX idx_client (client_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
);

-- Table des administrateurs
CREATE TABLE administrateurs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('superadmin', 'admin', 'moderateur') DEFAULT 'admin',
    statut ENUM('actif', 'inactif') DEFAULT 'actif',
    derniere_connexion TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role)
);

-- Table des paramètres
CREATE TABLE parametres (
    id INT PRIMARY KEY AUTO_INCREMENT,
    cle VARCHAR(50) UNIQUE NOT NULL,
    valeur TEXT,
    type VARCHAR(20) DEFAULT 'string',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_cle (cle)
);

-- Insertion des données de base

-- Catégories
INSERT INTO categories (nom, slug, description, ordre) VALUES
('Homme', 'homme', 'Chaussures pour homme', 1),
('Femme', 'femme', 'Chaussures pour femme', 2),
('Enfant', 'enfant', 'Chaussures pour enfant', 3);

-- Sous-catégories pour homme
INSERT INTO categories (nom, slug, description, ordre) VALUES
('Sport Homme', 'sport-homme', 'Chaussures de sport pour homme', 4),
('Ville Homme', 'ville-homme', 'Chaussures de ville pour homme', 5),
('Luxe Homme', 'luxe-homme', 'Chaussures de luxe pour homme', 6);

-- Sous-catégories pour femme
INSERT INTO categories (nom, slug, description, ordre) VALUES
('Talons', 'talons', 'Chaussures à talons', 7),
('Plates', 'plates', 'Chaussures plates', 8),
('Sport Femme', 'sport-femme', 'Chaussures de sport pour femme', 9);

-- Administrateur par défaut
INSERT INTO administrateurs (nom, email, password, role) VALUES
('Administrateur', 'admin@chaussuresstore.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin');

-- Paramètres du site
INSERT INTO parametres (cle, valeur, type, description) VALUES
('site_nom', 'ChaussuresStore', 'string', 'Nom du site e-commerce'),
('site_email', 'contact@chaussuresstore.com', 'string', 'Email de contact'),
('devise', 'FCFA', 'string', 'Devise utilisée'),
('frais_livraison', '2000', 'number', 'Frais de livraison standard'),
('seuil_livraison_gratuite', '50000', 'number', 'Seuil pour la livraison gratuite'),
('tva', '19.25', 'number', 'Taux de TVA');

SET FOREIGN_KEY_CHECKS = 1;