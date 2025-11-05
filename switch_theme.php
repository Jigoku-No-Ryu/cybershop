<?php
require 'config.php';

// Changer le thème
if (isset($_SESSION['theme'])) {
    $_SESSION['theme'] = $_SESSION['theme'] === 'dark' ? 'light' : 'dark';
} else {
    $_SESSION['theme'] = 'light';
}

// Rediriger vers la page précédente ou l'accueil
$redirect_url = $_SERVER['HTTP_REFERER'] ?? 'index.php';
redirect($redirect_url);
?>