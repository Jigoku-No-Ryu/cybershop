<?php 
require 'config.php';

if(!is_logged_in()) {
    redirect('login.php');
}

// Récupération commandes utilisateur
$stmt = $bdd->prepare("
    SELECT o.* 
    FROM orders o
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Mon Profil - CyberShop</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        .status-en attente { background: #ffa50020; color: #ffa500; }
        .status-confirmée { background: #4dff4d20; color: #4dff4d; }
        .status-expédiée { background: #4d4dff20; color: #4d4dff; }
        .status-livrée { background: #4dff4d20; color: #4dff4d; }
    </style>
</head>
<body>
    <div style="max-width: 800px; margin: 2rem auto">
        <h1 style="color: #ff4d4d">👤 <?= htmlspecialchars($_SESSION['username']) ?></h1>
        
        <div class="user-info" style="background: #151525; padding: 1.5rem; border-radius: 12px; margin: 2rem 0">
            <h2>Mes commandes</h2>
            
            <?php if(!empty($orders)): ?>
                <?php foreach($orders as $order): ?>
                    <div style="padding: 1rem; border-bottom: 1px solid #2d2d42">
                        <div style="display: flex; justify-content: space-between; align-items: center">
                            <div>
                                <h3>Commande #<?= $order['id'] ?></h3>
                                <p>Date : <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></p>
                                <p>Adresse : <?= nl2br(htmlspecialchars($order['adresse_livraison'])) ?></p>
                            </div>
                            <div style="text-align: right">
                                <p style="color: #ff4d4d; font-weight: bold; font-size: 1.2rem">
                                    <?= format_prix($order['total']) ?>
                                </p>
                                <span class="status-badge status-<?= $order['statut'] ?>">
                                    <?= ucfirst($order['statut']) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; padding: 2rem; color: #888">Aucune commande passée</p>
                <div style="text-align: center">
                    <a href="index.php" class="cyber-button">Découvrir nos produits</a>
                </div>
            <?php endif; ?>
        </div>
        
        <div style="text-align: center">
            <a href="logout.php" class="cyber-button">Déconnexion</a>
        </div>
    </div>
</body>
</html>