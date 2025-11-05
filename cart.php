<?php 
require 'config.php';

if(!is_logged_in()) {
    redirect('login.php');
}

// Récupération panier
$stmt = $bdd->prepare("
    SELECT c.*, p.nom, p.prix, p.image, p.stock 
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = 0;
foreach($cart_items as $item) {
    $total += $item['prix'] * $item['quantity'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Mon Panier - CyberShop</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div style="max-width: 1000px; margin: 2rem auto">
        <h1 style="color: #ff4d4d">🛒 Mon Panier</h1>
        
        <?php if(empty($cart_items)): ?>
            <div style="text-align: center; padding: 3rem">
                <p style="font-size: 1.2rem">Votre panier est vide</p>
                <a href="index.php" class="cyber-button" style="margin-top: 1rem">Continuer les achats</a>
            </div>
        <?php else: ?>
            <div style="background: #151525; padding: 1.5rem; border-radius: 12px; margin: 2rem 0">
                <?php foreach($cart_items as $item): ?>
                    <div style="display: grid; grid-template-columns: 100px 1fr auto auto; gap: 1rem; padding: 1rem; border-bottom: 1px solid #2d2d42; align-items: center">
                        <img src="images/<?= $item['image'] ?>" style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px">
                        
                        <div>
                            <h3><?= htmlspecialchars($item['nom']) ?></h3>
                            <p style="color: #ff4d4d; font-weight: bold"><?= format_prix($item['prix']) ?></p>
                        </div>
                        
                        <div style="display: flex; align-items: center; gap: 0.5rem">
                            <form method="POST" action="cart_action.php" style="display: inline">
                                <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                <input type="hidden" name="action" value="update">
                                <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" max="<?= $item['stock'] ?>"
                                       style="width: 60px; padding: 5px; background: #0a0a15; border: 1px solid #2d2d42; color: white"
                                       onchange="this.form.submit()">
                            </form>
                        </div>
                        
                        <div style="text-align: right">
                            <p style="font-weight: bold"><?= format_prix($item['prix'] * $item['quantity']) ?></p>
                            <a href="cart_action.php?action=remove&product_id=<?= $item['product_id'] ?>" 
                               style="color: #ff4d4d; text-decoration: none"
                               onclick="return confirm('Supprimer ce produit du panier ?')">Supprimer</a>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <div style="text-align: right; padding: 1rem; border-top: 2px solid #2d2d42; margin-top: 1rem">
                    <h2 style="color: #ff4d4d">Total : <?= format_prix($total) ?></h2>
                    <a href="checkout.php" class="cyber-button" style="padding: 12px 24px; margin-top: 1rem">
                        ✅ Commander
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>