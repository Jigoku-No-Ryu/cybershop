<?php
session_start();

$host = 'localhost';
$dbname = 'ecommerce_db';
$user = 'root';
$pass = '';

try {
    $bdd = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $bdd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur : " . $e->getMessage());
}

// Gestion du thème
if (!isset($_SESSION['theme'])) {
    $_SESSION['theme'] = 'dark';
}

// Fonction de redirection
function redirect($url) {
    header("Location: $url");
    exit;
}

// Vérification admin
function is_admin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'];
}

// Vérification connexion
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Format prix en XAF
function format_prix($prix) {
    return number_format($prix, 0, ',', ' ') . ' XAF';
}

// Fonction pour obtenir la classe du thème
function get_theme_class() {
    return $_SESSION['theme'] ?? 'dark';
}

// Application du thème via CSS
$theme_class = get_theme_class();
?>

<!DOCTYPE html>
<html lang="fr" class="<?= $theme_class ?>">
<head>
    <meta charset="UTF-8">
    <style>
        /* Variables pour le thème sombre */
        .dark {
            --main-bg: #000000;
            --card-bg: #0a0a0a;
            --accent-color: #D2042D;
            --accent-hover: #ff0033;
            --text-primary: #ffffff;
            --text-secondary: #cccccc;
            --border-color: #333333;
            --success-color: #00ff00;
            --warning-color: #ffa500;
            --info-color: #4d4dff;
        }

        /* Variables pour le thème clair */
        .light {
            --main-bg: #ffffff;
            --card-bg: #f8f9fa;
            --accent-color: #20B2AA;
            --accent-hover: #008B8B;
            --text-primary: #000000;
            --text-secondary: #666666;
            --border-color: #dee2e6;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --info-color: #17a2b8;
        }

        /* Styles de base qui utilisent les variables CSS */
        body {
            background: var(--main-bg);
            color: var(--text-primary);
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 0;
            transition: all 0.3s ease;
        }
        
        /* Styles globaux pour les boutons avec variables */
        .cyber-button {
            background: var(--accent-color);
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            clip-path: polygon(10% 0, 100% 0, 90% 100%, 0 100%);
            transition: all 0.3s;
            color: white;
            text-decoration: none;
            display: inline-block;
            cursor: pointer;
            font-weight: bold;
            font-family: 'Orbitron', sans-serif;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .cyber-button:hover {
            background: var(--accent-hover);
            transform: scale(1.05);
        }
        
        .cyber-button.secondary {
            background: var(--text-secondary);
        }
        
        .cyber-button.secondary:hover {
            background: var(--text-primary);
            color: var(--main-bg);
        }
    </style>
</head>
<body>