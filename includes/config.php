<?php
session_start();
ob_start();

// Configuration de l'environnement
define('ENVIRONMENT', 'development'); // development ou production

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'ecommerce_chaussures');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Configuration du site
define('SITE_NAME', 'ChaussuresStore');
define('SITE_URL', 'http://localhost/ecommerce-chaussures');
define('SITE_EMAIL', 'contact@chaussuresstore.com');
define('ADMIN_EMAIL', 'admin@chaussuresstore.com');

// Configuration des frais
define('FRAIS_LIVRAISON', 2000); // 2000 FCFA
define('SEUIL_LIVRAISON_GRATUITE', 50000); // 50,000 FCFA

// Configuration des notifications
define('SEND_SMS', false); // Activer les SMS (nécessite une API)
define('SEND_EMAIL', true);

// Timezone
date_default_timezone_set('Africa/Douala');

// Gestion des erreurs
if (ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Connexion à la base de données avec PDO
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    error_log("Erreur de connexion: " . $e->getMessage());
    die("Erreur de connexion à la base de données");
}

// Fonction de sécurisation des données
function secure_data($data) {
    if (is_array($data)) {
        return array_map('secure_data', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Auto-chargement des classes (si utilisation future)
spl_autoload_register(function ($class_name) {
    $file = __DIR__ . '/../classes/' . $class_name . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});
?>