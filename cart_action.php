<?php
require 'config.php';

if(!is_logged_in()) {
    redirect('login.php');
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$product_id = $_POST['product_id'] ?? $_GET['product_id'] ?? '';

if(!$action || !$product_id) {
    redirect('cart.php');
}

try {
    switch($action) {
        case 'add':
            $quantity = $_POST['quantity'] ?? 1;
            
            // Vérifier si produit existe et stock disponible
            $check_product = $bdd->prepare("SELECT stock FROM products WHERE id = ?");
            $check_product->execute([$product_id]);
            $product = $check_product->fetch();
            
            if(!$product) {
                throw new Exception("Produit non trouvé");
            }
            
            if($product['stock'] < $quantity) {
                throw new Exception("Stock insuffisant");
            }
            
            // Vérifier si produit déjà dans panier
            $check = $bdd->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
            $check->execute([$_SESSION['user_id'], $product_id]);
            
            if($existing = $check->fetch()) {
                $new_quantity = $existing['quantity'] + $quantity;
                if($new_quantity > $product['stock']) {
                    throw new Exception("Quantité demandée dépasse le stock disponible");
                }
                
                $bdd->prepare("UPDATE cart SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?")
                   ->execute([$quantity, $_SESSION['user_id'], $product_id]);
            } else {
                $bdd->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)")
                   ->execute([$_SESSION['user_id'], $product_id, $quantity]);
            }
            break;
            
        case 'update':
            $quantity = $_POST['quantity'] ?? 1;
            
            // Vérifier stock
            $check_product = $bdd->prepare("SELECT stock FROM products WHERE id = ?");
            $check_product->execute([$product_id]);
            $product = $check_product->fetch();
            
            if($quantity > $product['stock']) {
                throw new Exception("Stock insuffisant");
            }
            
            $bdd->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?")
               ->execute([$quantity, $_SESSION['user_id'], $product_id]);
            break;
            
        case 'remove':
            $bdd->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?")
               ->execute([$_SESSION['user_id'], $product_id]);
            break;
    }
    
    redirect('cart.php');
    
} catch(Exception $e) {
    die("Erreur : " . $e->getMessage());
}
?>