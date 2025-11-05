<?php
require '../config.php';

if(!is_admin()) {
    redirect('../login.php');
}

// Traitement formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if(isset($_POST['add_product'])) {
            $image = uniqid() . '_' . basename($_FILES['image']['name']);
            move_uploaded_file($_FILES['image']['tmp_name'], '../images/' . $image);

            $bdd->prepare("INSERT INTO products (nom, description, prix, stock, image, category_id) VALUES (?,?,?,?,?,?)")
               ->execute([
                   $_POST['nom'],
                   $_POST['description'],
                   $_POST['prix'],
                   $_POST['stock'],
                   $image,
                   $_POST['category_id']
               ]);
            $success = "Produit ajouté avec succès !";
        }

        if(isset($_POST['update_product'])) {
            $product_id = $_POST['product_id'];
            
            if(!empty($_FILES['image']['name'])) {
                // Nouvelle image uploadée
                $image = uniqid() . '_' . basename($_FILES['image']['name']);
                move_uploaded_file($_FILES['image']['tmp_name'], '../images/' . $image);
                
                $bdd->prepare("UPDATE products SET nom = ?, description = ?, prix = ?, stock = ?, image = ?, category_id = ? WHERE id = ?")
                   ->execute([
                       $_POST['nom'],
                       $_POST['description'],
                       $_POST['prix'],
                       $_POST['stock'],
                       $image,
                       $_POST['category_id'],
                       $product_id
                   ]);
            } else {
                // Garder l'ancienne image
                $bdd->prepare("UPDATE products SET nom = ?, description = ?, prix = ?, stock = ?, category_id = ? WHERE id = ?")
                   ->execute([
                       $_POST['nom'],
                       $_POST['description'],
                       $_POST['prix'],
                       $_POST['stock'],
                       $_POST['category_id'],
                       $product_id
                   ]);
            }
            $success = "Produit modifié avec succès !";
        }

    } catch(Exception $e) {
        $error = "Erreur : " . $e->getMessage();
    }
}

// Suppression produit
if(isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Vérifier si le produit est dans des commandes
    $check_orders = $bdd->prepare("SELECT COUNT(*) FROM order_items WHERE product_id = ?");
    $check_orders->execute([$id]);
    
    if($check_orders->fetchColumn() == 0) {
        // Récupérer le nom de l'image pour suppression
        $product = $bdd->prepare("SELECT image FROM products WHERE id = ?");
        $product->execute([$id]);
        $product_data = $product->fetch();
        
        // Supprimer le produit
        $bdd->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
        
        // Supprimer l'image du serveur
        if($product_data && file_exists('../images/' . $product_data['image'])) {
            unlink('../images/' . $product_data['image']);
        }
        
        $success = "Produit supprimé avec succès";
    } else {
        $error = "Impossible de supprimer : ce produit est présent dans des commandes";
    }
}

// Récupération données
$categories = $bdd->query("SELECT * FROM categories")->fetchAll();
$products = $bdd->query("SELECT p.*, c.nom AS categorie FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC")->fetchAll();

// Récupération produit pour modification
$edit_product = null;
if(isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $bdd->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$edit_product) {
        $error = "Produit non trouvé";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Gestion Produits - Admin CyberShop</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="admin-header">
        <h1>📦 Gestion Produits</h1>
        <div>
            <a href="../switch_theme.php" class="theme-switch">
                <?= ($_SESSION['theme'] ?? 'dark') === 'dark' ? '☀️' : '🌙' ?>
            </a>
            <a href="dashboard.php" class="cyber-button" style="margin-left: 10px">Retour</a>
        </div>
    </div>

    <div style="max-width: 1200px; margin: 2rem auto">
        <?php if(isset($success)): ?>
            <div class="alert-success">
                <?= $success ?>
            </div>
        <?php endif; ?>

        <?php if(isset($error)): ?>
            <div class="alert-error">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem">
            <!-- Formulaire ajout/modification produit -->
            <form method="post" enctype="multipart/form-data" style="background: var(--card-bg); padding: 2rem; border-radius: 12px; border: 1px solid var(--border-color);">
                <h2 style="color: var(--accent-color); margin-bottom: 1.5rem">
                    <?= $edit_product ? '✏️ Modifier le produit' : '📤 Nouveau produit' ?>
                </h2>
                
                <?php if($edit_product): ?>
                    <input type="hidden" name="product_id" value="<?= $edit_product['id'] ?>">
                <?php endif; ?>
                
                <div style="margin-bottom: 1rem">
                    <label>Nom du produit</label>
                    <input type="text" name="nom" value="<?= $edit_product ? htmlspecialchars($edit_product['nom']) : '' ?>" required style="width: 100%">
                </div>
                
                <div style="margin-bottom: 1rem">
                    <label>Description</label>
                    <textarea name="description" rows="3" style="width: 100%"><?= $edit_product ? htmlspecialchars($edit_product['description']) : '' ?></textarea>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem">
                    <div>
                        <label>Prix (XAF)</label>
                        <input type="number" name="prix" step="1" min="0" value="<?= $edit_product ? $edit_product['prix'] : '' ?>" required style="width: 100%">
                    </div>
                    <div>
                        <label>Stock</label>
                        <input type="number" name="stock" value="<?= $edit_product ? $edit_product['stock'] : '' ?>" required style="width: 100%">
                    </div>
                </div>
                
                <div style="margin-bottom: 1rem">
                    <label>Catégorie</label>
                    <select name="category_id" required style="width: 100%">
                        <option value="">Sélectionnez une catégorie</option>
                        <?php foreach($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" 
                                <?= ($edit_product && $edit_product['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div style="margin-bottom: 1.5rem">
                    <label>Image du produit</label>
                    <input type="file" name="image" accept="image/*" <?= !$edit_product ? 'required' : '' ?> style="width: 100%">
                    <?php if($edit_product): ?>
                        <small style="color: var(--text-secondary); display: block; margin-top: 0.5rem;">
                            Image actuelle : <?= htmlspecialchars($edit_product['image']) ?>
                        </small>
                        <img src="../images/<?= $edit_product['image'] ?>" style="max-width: 100px; margin-top: 0.5rem; border-radius: 4px;">
                        <small style="color: var(--text-secondary); display: block; margin-top: 0.5rem;">
                            Laissez vide pour conserver l'image actuelle
                        </small>
                    <?php endif; ?>
                </div>
                
                <div style="display: flex; gap: 1rem;">
                    <?php if($edit_product): ?>
                        <button type="submit" name="update_product" class="cyber-button">💾 Modifier le produit</button>
                        <a href="products.php" class="cyber-button secondary">❌ Annuler</a>
                    <?php else: ?>
                        <button type="submit" name="add_product" class="cyber-button">➕ Ajouter le produit</button>
                    <?php endif; ?>
                </div>
            </form>

            <!-- Liste produits -->
            <div style="background: var(--card-bg); padding: 2rem; border-radius: 12px; border: 1px solid var(--border-color);">
                <h2 style="color: var(--accent-color); margin-bottom: 1.5rem">Liste des produits (<?= count($products) ?>)</h2>
                
                <?php if(empty($products)): ?>
                    <p style="text-align: center; color: var(--text-secondary); padding: 2rem">Aucun produit</p>
                <?php else: ?>
                    <?php foreach($products as $product): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 1rem; border-bottom: 1px solid var(--border-color);">
                            <div style="display: flex; align-items: center; gap: 1rem; flex: 1;">
                                <img src="../images/<?= $product['image'] ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px">
                                <div style="flex: 1;">
                                    <h4 style="margin: 0;"><?= htmlspecialchars($product['nom']) ?></h4>
                                    <p style="color: var(--accent-color); font-weight: bold; margin: 0.25rem 0;"><?= format_prix($product['prix']) ?></p>
                                    <small style="color: var(--text-secondary);"><?= htmlspecialchars($product['categorie']) ?></small>
                                </div>
                            </div>
                            <div style="text-align: right; min-width: 120px;">
                                <span style="color: <?= $product['stock'] > 10 ? 'var(--success-color)' : ($product['stock'] > 0 ? 'var(--warning-color)' : 'var(--accent-color)') ?>; display: block;">
                                    Stock: <?= $product['stock'] ?>
                                </span>
                                <div style="margin-top: 0.5rem; display: flex; gap: 0.5rem; justify-content: flex-end;">
                                    <a href="?edit=<?= $product['id'] ?>" style="color: var(--accent-color); text-decoration: none;" title="Modifier">
                                        ✏️
                                    </a>
                                    <a href="?delete=<?= $product['id'] ?>" 
                                       style="color: var(--accent-color); text-decoration: none;"
                                       onclick="return confirm('Supprimer définitivement le produit \"<?= addslashes($product['nom']) ?>\" ?')"
                                       title="Supprimer">
                                        🗑️
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>