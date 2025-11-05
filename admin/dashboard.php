<?php 
require '../config.php';

if(!is_admin()) {
    redirect('../login.php');
}

// Vérifier qu'il y a au moins un administrateur
$check_admin = $bdd->query("SELECT COUNT(*) FROM users WHERE is_admin = 1");
if($check_admin->fetchColumn() == 0) {
    echo '
    <div class="alert-error" style="margin: 2rem; text-align: center">
        <h3>⚠️ Aucun administrateur configuré</h3>
        <p>Exécutez la requête SQL suivante dans votre base de données :</p>
        <code style="background: var(--card-bg); padding: 1rem; display: block; margin: 1rem auto; max-width: 600px">
            UPDATE users SET is_admin = 1 WHERE id = [ID_UTILISATEUR];
        </code>
        <p>Remplacez [ID_UTILISATEUR] par l\'ID d\'un utilisateur existant</p>
    </div>';
    exit;
}

// Statistiques e-commerce
$stats = [
    'products' => $bdd->query("SELECT COUNT(*) FROM products")->fetchColumn(),
    'orders' => $bdd->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'users' => $bdd->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'revenue' => $bdd->query("SELECT SUM(total) FROM orders WHERE statut != 'annulée'")->fetchColumn() ?: 0,
    'pending_orders' => $bdd->query("SELECT COUNT(*) FROM orders WHERE statut = 'en attente'")->fetchColumn(),
    'low_stock' => $bdd->query("SELECT COUNT(*) FROM products WHERE stock < 10 AND stock > 0")->fetchColumn(),
    'out_of_stock' => $bdd->query("SELECT COUNT(*) FROM products WHERE stock = 0")->fetchColumn()
];

// Commandes récentes
$recent_orders = $bdd->query("
    SELECT o.*, u.username 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Produits populaires
$popular_products = $bdd->query("
    SELECT p.nom, p.stock, COUNT(oi.product_id) as sales
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    GROUP BY oi.product_id
    ORDER BY sales DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - CyberShop</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="admin-header">
        <h1>🛡️ Tableau de bord Admin</h1>
        <div>
            <span style="color: var(--accent-color); margin-right: 1rem">👤 <?= htmlspecialchars($_SESSION['username']) ?></span>
            <a href="../switch_theme.php" class="theme-switch">
                <?= ($_SESSION['theme'] ?? 'dark') === 'dark' ? '☀️' : '🌙' ?>
            </a>
            <a href="../index.php" class="cyber-button" style="margin-left: 10px">Boutique</a>
            <a href="../logout.php" class="cyber-button" style="margin-left: 10px">Déconnexion</a>
        </div>
    </div>

    <!-- Alertes -->
    <?php if($stats['pending_orders'] > 0 || $stats['low_stock'] > 0 || $stats['out_of_stock'] > 0): ?>
    <div style="margin: 1rem 2rem">
        <?php if($stats['pending_orders'] > 0): ?>
            <div class="alert-warning">
                ⚠️ <?= $stats['pending_orders'] ?> commande(s) en attente de traitement
            </div>
        <?php endif; ?>
        <?php if($stats['low_stock'] > 0): ?>
            <div class="alert-warning">
                📦 <?= $stats['low_stock'] ?> produit(s) en stock faible
            </div>
        <?php endif; ?>
        <?php if($stats['out_of_stock'] > 0): ?>
            <div class="alert-error">
                ❌ <?= $stats['out_of_stock'] ?> produit(s) en rupture de stock
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="stat-grid">
        <div class="stat-card">
            <h3>📦 Produits</h3>
            <p style="font-size: 2rem; color: var(--accent-color)"><?= $stats['products'] ?></p>
            <small>
                <span style="color: var(--warning-color)"><?= $stats['low_stock'] ?> faible</span> • 
                <span style="color: var(--accent-color)"><?= $stats['out_of_stock'] ?> rupture</span>
            </small>
        </div>
        <div class="stat-card">
            <h3>📋 Commandes</h3>
            <p style="font-size: 2rem; color: var(--accent-color)"><?= $stats['orders'] ?></p>
            <small><?= $stats['pending_orders'] ?> en attente</small>
        </div>
        <div class="stat-card">
            <h3>👥 Utilisateurs</h3>
            <p style="font-size: 2rem; color: var(--accent-color)"><?= $stats['users'] ?></p>
            <small>
                <?= $bdd->query("SELECT COUNT(*) FROM users WHERE is_admin = 1")->fetchColumn() ?> admin(s)
            </small>
        </div>
        <div class="stat-card">
            <h3>💰 Chiffre d'affaires</h3>
            <p style="font-size: 2rem; color: var(--accent-color)"><?= format_prix($stats['revenue']) ?></p>
            <small>Total des ventes</small>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin: 0 2rem">
        <!-- Commandes récentes -->
        <div class="dashboard-section">
            <h3 style="color: var(--accent-color); margin-bottom: 1rem">📋 Commandes récentes</h3>
            <?php if(!empty($recent_orders)): ?>
                <?php foreach($recent_orders as $order): ?>
                    <div style="padding: 0.75rem; border-bottom: 1px solid var(--border-color)">
                        <div style="display: flex; justify-content: space-between; align-items: center">
                            <div>
                                <strong>#<?= $order['id'] ?></strong>
                                <small style="color: var(--text-secondary); display: block"><?= htmlspecialchars($order['username']) ?></small>
                            </div>
                            <div style="text-align: right">
                                <div style="color: var(--accent-color); font-weight: bold"><?= format_prix($order['total']) ?></div>
                                <span class="status-badge status-<?= str_replace(' ', '_', $order['statut']) ?>">
                                    <?= ucfirst($order['statut']) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div style="text-align: center; margin-top: 1rem">
                    <a href="orders.php" class="cyber-button" style="padding: 8px 16px">Voir toutes les commandes</a>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: var(--text-secondary); padding: 2rem">Aucune commande récente</p>
            <?php endif; ?>
        </div>

        <!-- Produits populaires -->
        <div class="dashboard-section">
            <h3 style="color: var(--accent-color); margin-bottom: 1rem">🔥 Produits populaires</h3>
            <?php if(!empty($popular_products)): ?>
                <?php foreach($popular_products as $product): ?>
                    <div style="padding: 0.75rem; border-bottom: 1px solid var(--border-color)">
                        <div style="display: flex; justify-content: space-between; align-items: center">
                            <div>
                                <strong><?= htmlspecialchars($product['nom']) ?></strong>
                                <small style="color: var(--text-secondary); display: block">
                                    Ventes: <?= $product['sales'] ?>
                                </small>
                            </div>
                            <div style="text-align: right">
                                <span style="color: <?= $product['stock'] > 10 ? 'var(--success-color)' : ($product['stock'] > 0 ? 'var(--warning-color)' : 'var(--accent-color)') ?>">
                                    Stock: <?= $product['stock'] ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div style="text-align: center; margin-top: 1rem">
                    <a href="products.php" class="cyber-button" style="padding: 8px 16px">Gérer les produits</a>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: var(--text-secondary); padding: 2rem">Aucune vente encore</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="admin-grid">
        <a href="products.php" class="admin-card">
            <h2>📦 Gestion produits</h2>
            <p>Ajouter, modifier et supprimer des produits</p>
            <small style="color: var(--text-secondary)"><?= $stats['products'] ?> produit(s)</small>
        </a>
        
        <a href="orders.php" class="admin-card">
            <h2>📋 Gestion commandes</h2>
            <p>Voir et gérer les commandes clients</p>
            <small style="color: var(--text-secondary)"><?= $stats['orders'] ?> commande(s)</small>
        </a>
        
        <a href="users.php" class="admin-card">
            <h2>👥 Gestion utilisateurs</h2>
            <p>Gérer les comptes et permissions</p>
            <small style="color: var(--text-secondary)"><?= $stats['users'] ?> utilisateur(s)</small>
        </a>
        
        <a href="categories.php" class="admin-card">
            <h2>📁 Gestion catégories</h2>
            <p>Organiser les catégories de produits</p>
            <small style="color: var(--text-secondary)"><?= $bdd->query("SELECT COUNT(*) FROM categories")->fetchColumn() ?> catégorie(s)</small>
        </a>
        
        <a href="stats.php" class="admin-card">
            <h2>📈 Statistiques détaillées</h2>
            <p>Analyses et rapports de vente</p>
            <small style="color: var(--text-secondary)">Vue d'ensemble des performances</small>
        </a>
        
        <a href="../index.php" class="admin-card">
            <h2>🏪 Voir la boutique</h2>
            <p>Accéder au site public</p>
            <small style="color: var(--text-secondary)">Expérience client</small>
        </a>
    </div>

    <!-- Pied de page admin -->
    <div style="text-align: center; padding: 2rem; color: var(--text-secondary); border-top: 1px solid var(--border-color); margin-top: 2rem">
        <p>CyberShop Admin Panel • <?= date('Y') ?> • 
           <strong style="color: var(--accent-color)"><?= $bdd->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn() ?></strong> commande(s) aujourd'hui
        </p>
    </div>
</body>
</html>