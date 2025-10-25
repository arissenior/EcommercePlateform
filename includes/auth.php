<?php
/**
 * Système d'authentification des clients
 */

// Vérifier si l'utilisateur est connecté
function is_client_logged_in() {
    return isset($_SESSION['client_id']) && !empty($_SESSION['client_id']);
}

// Connecter un client
function login_client($email, $password) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE email = ?");
    $stmt->execute([$email]);
    $client = $stmt->fetch();
    
    if ($client && password_verify($password, $client['mot_de_passe'])) {
        $_SESSION['client_id'] = $client['id'];
        $_SESSION['client_nom'] = $client['nom'];
        $_SESSION['client_email'] = $client['email'];
        
        log_activity("Connexion client", $client['id']);
        return true;
    }
    
    return false;
}

// Inscrire un nouveau client
function register_client($nom, $email, $password, $telephone = null, $adresse = null) {
    global $pdo;
    
    // Vérifier si l'email existe déjà
    $stmt = $pdo->prepare("SELECT id FROM clients WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->fetch()) {
        return "Cette adresse email est déjà utilisée.";
    }
    
    // Hasher le mot de passe
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Insérer le nouveau client
    $stmt = $pdo->prepare("INSERT INTO clients (nom, email, telephone, adresse, mot_de_passe) VALUES (?, ?, ?, ?, ?)");
    
    try {
        $stmt->execute([$nom, $email, $telephone, $adresse, $password_hash]);
        $client_id = $pdo->lastInsertId();
        
        // Connecter automatiquement le client
        $_SESSION['client_id'] = $client_id;
        $_SESSION['client_nom'] = $nom;
        $_SESSION['client_email'] = $email;
        
        log_activity("Inscription client", $client_id);
        return true;
    } catch (PDOException $e) {
        error_log("Erreur inscription: " . $e->getMessage());
        return "Une erreur est survenue lors de l'inscription.";
    }
}

// Déconnecter le client
function logout_client() {
    if (isset($_SESSION['client_id'])) {
        log_activity("Déconnexion client", $_SESSION['client_id']);
    }
    
    unset($_SESSION['client_id']);
    unset($_SESSION['client_nom']);
    unset($_SESSION['client_email']);
    
    session_destroy();
}

// Obtenir les informations du client connecté
function get_current_client() {
    if (!is_client_logged_in()) {
        return null;
    }
    
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt->execute([$_SESSION['client_id']]);
    return $stmt->fetch();
}

/**
 * Journaliser les activités des clients
 */
function log_activity($action, $client_id) {
    global $pdo;

    $stmt = $pdo->prepare("INSERT INTO activites (client_id, action, date) VALUES (?, ?, NOW())");
    $stmt->execute([$client_id, $action]);
}
?>