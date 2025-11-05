<?php
require '../config.php';

if(!is_admin()) {
    redirect('../login.php');
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('orders.php');
}

$order_id = (int)$_GET['id'];

// Récupération commande
$stmt_order = $bdd->prepare("
    SELECT o.*, u.username, u.email 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    WHERE o.id = ?
");
$stmt_order->execute([$order_id]);
$order = $stmt_order->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    redirect('orders.php');
}

// Récupération articles commande
$stmt_items = $bdd->prepare("
    SELECT oi.*, p.nom, p.image 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$stmt_items->execute([$order_id]);
$items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Détails Commande #<?= $order_id ?></title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="admin-header">
        <h1>📋 Commande #<?= $order_id ?></h1>
        <a href="orders.php" class="cyber-button">Retour</a>
    </div>

    <div style="max-width: 1000px; margin: 2rem auto">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem">
            <!-- Informations client -->
            <div style="background: #151525; padding: 1.5rem; border-radius: 12px">
                <h3 style="color: #ff4d4d; margin-bottom: 1rem">Informations client</h3>
                <p><strong>Nom :</strong> <?= htmlspecialchars($order['username']) ?></p>
                <p><strong>Email :</strong> <?= htmlspecialchars($order['email']) ?></p>
                <p><strong>Adresse :</strong><br><?= nl2br(htmlspecialchars($order['adresse_livraison'])) ?></p>
            </div>

            <!-- Informations commande -->
            <div style="background: #151525; padding: 1.5rem; border-radius: 12px">
                <h3 style="color: #ff4d4d; margin-bottom: 1rem">Informations commande</h3>
                <p><strong>Date :</strong> <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></p>
                <p><strong>Statut :</strong> 
                    <span style="color: 
                        <?= $order['statut'] == 'en attente' ? '#ffa500' : 
                          ($order['statut'] == 'confirmée' ? '#4dff4d' : 
                          ($order['statut'] == 'expédiée' ? '#4d4dff' : '#4dff4d')) ?>">
                        <?= ucfirst($order['statut']) ?>
                    </span>
                </p>
                <p><strong>Total :</strong> <span style="color: #ff4d4d; font-weight: bold"><?= format_prix($order['total']) ?></span></p>
            </div>
        </div>

        <!-- Articles commande -->
        <div style="background: #151525; padding: 1.5rem; border-radius: 12px">
            <h3 style="color: #ff4d4d; margin-bottom: 1rem">Articles commandés</h3>
            
            <table style="width: 100%; border-collapse: collapse">
                <thead>
                    <tr style="background: #0a0a15">
                        <th style="padding: 1rem; text-align: left">Produit</th>
                        <th style="padding: 1rem; text-align: left">Prix unitaire</th>
                        <th style="padding: 1rem; text-align: left">Quantité</th>
                        <th style="padding: 1rem; text-align: left">Sous-total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($items as $item): ?>
                        <tr style="border-bottom: 1px solid #2d2d42">
                            <td style="padding: 1rem">
                                <div style="display: flex; align-items: center; gap: 1rem">
                                    <img src="../images/<?= $item['image'] ?>" 
                                         style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px">
                                    <span><?= htmlspecialchars($item['nom']) ?></span>
                                </div>
                            </td>
                            <td style="padding: 1rem"><?= format_prix($item['prix_unitaire']) ?></td>
                            <td style="padding: 1rem"><?= $item['quantity'] ?></td>
                            <td style="padding: 1rem; color: #ff4d4d; font-weight: bold">
                                <?= format_prix($item['prix_unitaire'] * $item['quantity']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td colspan="3" style="padding: 1rem; text-align: right; font-weight: bold">Total :</td>
                        <td style="padding: 1rem; color: #ff4d4d; font-weight: bold; font-size: 1.2rem">
                            <?= format_prix($order['total']) ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>