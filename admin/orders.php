<?php
require '../config.php';

if(!is_admin()) {
    redirect('../login.php');
}

// Gestion statut commande
if(isset($_GET['update_status'])) {
    $order_id = (int)$_GET['order_id'];
    $new_status = $_GET['status'];
    
    $bdd->prepare("UPDATE orders SET statut = ? WHERE id = ?")
       ->execute([$new_status, $order_id]);
    $success = "Statut de la commande #$order_id mis à jour";
}

// Récupération commandes
$orders = $bdd->query("
    SELECT o.*, u.username 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Gestion Commandes</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        .status-pending { background: #ffa50020; color: #ffa500; }
        .status-confirmed { background: #4dff4d20; color: #4dff4d; }
        .status-shipped { background: #4d4dff20; color: #4d4dff; }
        .status-delivered { background: #4dff4d20; color: #4dff4d; }
    </style>
</head>
<body>
    <div class="admin-header">
        <h1>📋 Gestion Commandes</h1>
        <a href="dashboard.php" class="cyber-button">Retour</a>
    </div>

    <div style="max-width: 1200px; margin: 2rem auto">
        <?php if(isset($success)): ?>
            <div style="background: #4dff4d20; color: #4dff4d; padding: 1rem; border-radius: 8px; margin-bottom: 2rem">
                <?= $success ?>
            </div>
        <?php endif; ?>

        <div style="background: #151525; padding: 2rem; border-radius: 12px">
            <h2 style="color: #ff4d4d; margin-bottom: 1.5rem">Liste des commandes</h2>
            
            <table style="width: 100%; border-collapse: collapse">
                <thead>
                    <tr style="background: #0a0a15">
                        <th style="padding: 1rem; text-align: left">ID</th>
                        <th style="padding: 1rem; text-align: left">Client</th>
                        <th style="padding: 1rem; text-align: left">Total</th>
                        <th style="padding: 1rem; text-align: left">Statut</th>
                        <th style="padding: 1rem; text-align: left">Date</th>
                        <th style="padding: 1rem; text-align: left">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($orders as $order): ?>
                        <tr style="border-bottom: 1px solid #2d2d42">
                            <td style="padding: 1rem">#<?= $order['id'] ?></td>
                            <td style="padding: 1rem"><?= htmlspecialchars($order['username']) ?></td>
                            <td style="padding: 1rem; color: #ff4d4d; font-weight: bold">
                                <?= format_prix($order['total']) ?>
                            </td>
                            <td style="padding: 1rem">
                                <span class="status-badge status-<?= $order['statut'] ?>">
                                    <?= ucfirst($order['statut']) ?>
                                </span>
                            </td>
                            <td style="padding: 1rem">
                                <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?>
                            </td>
                            <td style="padding: 1rem">
                                <select onchange="updateOrderStatus(<?= $order['id'] ?>, this.value)" 
                                        style="background: #0a0a15; color: white; border: 1px solid #2d2d42; padding: 5px">
                                    <option value="en attente" <?= $order['statut'] == 'en attente' ? 'selected' : '' ?>>En attente</option>
                                    <option value="confirmée" <?= $order['statut'] == 'confirmée' ? 'selected' : '' ?>>Confirmée</option>
                                    <option value="expédiée" <?= $order['statut'] == 'expédiée' ? 'selected' : '' ?>>Expédiée</option>
                                    <option value="livrée" <?= $order['statut'] == 'livrée' ? 'selected' : '' ?>>Livrée</option>
                                </select>
                                <a href="order_details.php?id=<?= $order['id'] ?>" style="color: #4d4dff; margin-left: 10px">Détails</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    function updateOrderStatus(orderId, status) {
        if(confirm('Changer le statut de la commande #' + orderId + ' ?')) {
            window.location.href = 'orders.php?update_status=1&order_id=' + orderId + '&status=' + status;
        }
    }
    </script>
</body>
</html>