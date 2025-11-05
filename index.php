<?php require 'config.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>CyberShop - E-commerce</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500&family=Roboto:wght@300;500&display=swap" rel="stylesheet">
</head>
<body>
    <nav class="nav-glow">
        <h1>CYBERSHOP</h1>
        
        <div class="nav-container">
            <form method="GET" class="search-form">
                <input type="text" name="q" placeholder="🔍 Rechercher..." 
                       value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                <button type="submit" class="cyber-button">Rechercher</button>
            </form>
            
            <div class="nav-links">
                <a href="cart.php" class="cyber-button">🛒 Panier</a>
                <a href="switch_theme.php" class="theme-switch">
                    <?= ($_SESSION['theme'] ?? 'dark') === 'dark' ? '☀️' : '🌙' ?>
                </a>
                
                <?php if(is_logged_in()): ?>
                    <a href="profile.php" class="cyber-button">Profil</a>
                    <a href="logout.php" class="cyber-button">Déconnexion</a>
                    <?php if(is_admin()): ?>
                        <a href="admin/dashboard.php" class="cyber-button">Admin</a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="login.php" class="cyber-button">Connexion</a>
                    <a href="register.php" class="cyber-button">Inscription</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Filtres par catégorie -->
    <div class="category-filters">
        <?php
        $category_filter = $_GET['category'] ?? '';
        $categories = $bdd->query("SELECT * FROM categories ORDER BY nom")->fetchAll();
        ?>
        <a href="index.php" class="category-filter <?= empty($category_filter) ? 'active' : '' ?>">Toutes les catégories</a>
        <?php foreach($categories as $cat): ?>
            <a href="index.php?category=<?= $cat['id'] ?>" 
               class="category-filter <?= $category_filter == $cat['id'] ? 'active' : '' ?>">
               <?= htmlspecialchars($cat['nom']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="products-grid">
        <?php
        $search = $_GET['q'] ?? '';
        $category_filter = $_GET['category'] ?? '';
        
        $query = "SELECT p.*, c.nom AS categorie_nom 
                  FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id
                  WHERE p.nom LIKE ? 
                  AND (? = '' OR p.category_id = ?)
                  ORDER BY p.created_at DESC";
        
        $stmt = $bdd->prepare($query);
        $stmt->execute(["%$search%", $category_filter, $category_filter]);
        
        if($stmt->rowCount() > 0) {
            while($product = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                <div class="product-card">
                    <a href="product.php?id=<?= $product['id'] ?>" class="product-link">
                        <img src="images/<?= $product['image'] ?>" 
                             alt="<?= $product['nom'] ?>" 
                             class="product-image">
                        <div class="product-info">
                            <h3 class="product-title"><?= htmlspecialchars($product['nom']) ?></h3>
                            <p class="product-price"><?= format_prix($product['prix']) ?></p>
                            <p class="product-category"><?= htmlspecialchars($product['categorie_nom']) ?></p>
                            <div class="product-stock">
                                <span class="stock-status <?= $product['stock'] > 0 ? 'in-stock' : 'out-of-stock' ?>">
                                    <?= $product['stock'] > 0 ? '✓ En stock' : '✗ Rupture' ?>
                                </span>
                                <?php if($product['stock'] > 0): ?>
                                    <form method="POST" action="cart_action.php" class="add-to-cart-form">
                                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                        <input type="hidden" name="action" value="add">
                                        <button type="submit" class="cyber-button">🛒 Ajouter</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endwhile;
        } else {
            echo '<p style="grid-column: 1 / -1; text-align: center; padding: 2rem; color: var(--text-secondary)">Aucun produit trouvé</p>';
        }
        ?>
    </div>
</body>
</html>