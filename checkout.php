<?php
require 'config.php';

if(!is_logged_in()) {
    redirect('login.php');
}

// Vérifier panier non vide
$stmt = $bdd->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
if($stmt->fetchColumn() == 0) {
    redirect('cart.php');
}

// Traitement commande
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $bdd->beginTransaction();
        
        // Récupérer articles panier
        $stmt = $bdd->prepare("
            SELECT c.*, p.prix, p.stock, p.nom 
            FROM cart c 
            JOIN products p ON c.product_id = p.id 
            WHERE c.user_id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculer total
        $total = 0;
        foreach($cart_items as $item) {
            if($item['quantity'] > $item['stock']) {
                throw new Exception("Stock insuffisant pour : " . $item['nom']);
            }
            $total += $item['prix'] * $item['quantity'];
        }
        
        // Créer commande
        $stmt = $bdd->prepare("INSERT INTO orders (user_id, total, adresse_livraison) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $total, $_POST['adresse']]);
        $order_id = $bdd->lastInsertId();
        
        // Ajouter articles commande et mettre à jour stock
        foreach($cart_items as $item) {
            $bdd->prepare("INSERT INTO order_items (order_id, product_id, quantity, prix_unitaire) VALUES (?, ?, ?, ?)")
               ->execute([$order_id, $item['product_id'], $item['quantity'], $item['prix']]);
            
            $bdd->prepare("UPDATE products SET stock = stock - ? WHERE id = ?")
               ->execute([$item['quantity'], $item['product_id']]);
        }
        
        // Vider panier
        $bdd->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$_SESSION['user_id']]);
        
        $bdd->commit();
        $success = "Commande validée ! Numéro de commande : #" . $order_id;
        
    } catch(Exception $e) {
        $bdd->rollBack();
        $error = $e->getMessage();
    }
}

// Récupération articles pour affichage
$stmt = $bdd->prepare("
    SELECT c.*, p.nom, p.prix, p.image 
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
    <title>Commande - CyberShop</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div style="max-width: 1000px; margin: 2rem auto">
        <h1 style="color: #ff4d4d">✅ Finaliser la commande</h1>
        
        <?php if(isset($success)): ?>
            <div style="background: #4dff4d20; color: #4dff4d; padding: 2rem; border-radius: 8px; margin: 2rem 0; text-align: center">
                <h2>Commande confirmée !</h2>
                <p>Votre commande #<?= $order_id ?> a été validée.</p>
                <p>Un email de confirmation vous a été envoyé.</p>
                <a href="index.php" class="cyber-button" style="margin-top: 1rem">Retour à la boutique</a>
            </div>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem">
                <!-- Récapitulatif commande -->
                <div style="background: #151525; padding: 1.5rem; border-radius: 12px">
                    <h3 style="color: #ff4d4d; margin-bottom: 1rem">Récapitulatif</h3>
                    <?php foreach($cart_items as $item): ?>
                        <div style="display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #2d2d42">
                            <div>
                                <p><?= htmlspecialchars($item['nom']) ?></p>
                                <small style="color: #888">Quantité: <?= $item['quantity'] ?></small>
                            </div>
                            <p style="color: #ff4d4d"><?= format_prix($item['prix'] * $item['quantity']) ?></p>
                        </div>
                    <?php endforeach; ?>
                    <div style="border-top: 2px solid #2d2d42; margin-top: 1rem; padding-top: 1rem">
                        <div style="display: flex; justify-content: space-between; font-size: 1.2rem; font-weight: bold">
                            <span>Total:</span>
                            <span style="color: #ff4d4d"><?= format_prix($total) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Formulaire livraison -->
                <form method="post" style="background: #151525; padding: 1.5rem; border-radius: 12px">
                    <h3 style="color: #ff4d4d; margin-bottom: 1rem">Informations de livraison</h3>
                    
                    <div style="margin-bottom: 1rem">
                        <label>Adresse complète :</label>
                        <textarea name="adresse" required 
                                  placeholder="Nom, prénom, rue, code postal, ville, pays"
                                  style="width: 100%; padding: 10px; background: #0a0a15; border: 1px solid #2d2d42; color: white; margin-top: 0.5rem; height: 120px"></textarea>
                    </div>
                    
                    <button type="submit" class="cyber-button" style="padding: 12px 24px; width: 100%">
                        Confirmer et payer
                    </button>
                </form>
            </div>
            
            <?php if(isset($error)): ?>
                <div style="background: #ff4d4d20; color: #ff4d4d; padding: 1rem; border-radius: 8px; margin-top: 2rem">
                    <?= $error ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>