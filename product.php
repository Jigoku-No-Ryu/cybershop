<?php 
require 'config.php';

try {
    if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
        throw new Exception("ID produit invalide");
    }
    $product_id = (int)$_GET['id'];

    $stmt_product = $bdd->prepare("
        SELECT p.*, c.nom AS categorie 
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE p.id = ?
    ");
    $stmt_product->execute([$product_id]);
    $product = $stmt_product->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        throw new Exception("Produit non trouvé");
    }

} catch(Exception $e) {
    die("Erreur : " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html>
<head>
    <title><?= htmlspecialchars($product['nom']) ?> - CyberShop</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div style="max-width: 1200px; margin: 2rem auto">
        <a href="index.php" class="cyber-button" style="margin-bottom: 2rem">← Retour à la boutique</a>
        
        <div style="display: grid; grid-template-columns: 400px 1fr; gap: 2rem">
            <img src="images/<?= $product['image'] ?>" 
                 style="border-radius: 12px; border: 2px solid #2d2d42; width: 100%">
            
            <div>
                <h1 style="font-family: 'Orbitron', sans-serif"><?= htmlspecialchars($product['nom']) ?></h1>
                <p style="color: #ff4d4d; font-size: 2rem; font-weight: bold; margin: 1rem 0">
                    <?= format_prix($product['prix']) ?>
                </p>
                
                <div style="background: #151525; padding: 1rem; border-radius: 8px; margin: 1rem 0">
                    <p><?= nl2br(htmlspecialchars($product['description'])) ?></p>
                    <div style="display: flex; gap: 1rem; margin-top: 1rem">
                        <span style="color: #ff4d4d">Catégorie : <?= htmlspecialchars($product['categorie']) ?></span>
                        <span style="color: <?= $product['stock'] > 0 ? '#4dff4d' : '#ff4d4d' ?>">
                            Stock : <?= $product['stock'] ?>
                        </span>
                    </div>
                </div>

                <?php if($product['stock'] > 0): ?>
                    <form method="POST" action="cart_action.php" style="margin-top: 2rem">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                        <input type="hidden" name="action" value="add">
                        <div style="display: flex; gap: 1rem; align-items: center">
                            <label>Quantité :</label>
                            <input type="number" name="quantity" value="1" min="1" max="<?= $product['stock'] ?>" 
                                   style="width: 80px; padding: 10px; background: #0a0a15; border: 1px solid #2d2d42; color: white">
                            <button type="submit" class="cyber-button" style="padding: 12px 24px">
                                🛒 Ajouter au panier
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div style="background: #ff4d4d20; color: #ff4d4d; padding: 1rem; border-radius: 8px; margin-top: 2rem">
                        Produit en rupture de stock
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>