<?php
require '../config.php';

if(!is_admin()) {
    redirect('../login.php');
}

// Statistiques avancées
$monthly_revenue = $bdd->query("
    SELECT YEAR(created_at) as year, MONTH(created_at) as month, SUM(total) as revenue
    FROM orders 
    WHERE statut != 'annulée'
    GROUP BY YEAR(created_at), MONTH(created_at) 
    ORDER BY year DESC, month DESC 
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

$top_customers = $bdd->query("
    SELECT u.username, COUNT(o.id) as orders_count, SUM(o.total) as total_spent
    FROM users u
    JOIN orders o ON u.id = o.user_id
    GROUP BY u.id
    ORDER BY total_spent DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

$products_per_category = $bdd->query("
    SELECT c.nom, COUNT(p.id) as products_count, SUM(p.stock) as total_stock
    FROM categories c
    LEFT JOIN products p ON c.id = p.category_id
    GROUP BY c.id
    ORDER BY products_count DESC
")->fetchAll(PDO::FETCH_ASSOC);

$best_selling_products = $bdd->query("
    SELECT p.nom, p.prix, SUM(oi.quantity) as total_sold, SUM(oi.quantity * oi.prix_unitaire) as total_revenue
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    GROUP BY p.id
    ORDER BY total_sold DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Statistiques générales
$total_revenue = $bdd->query("SELECT SUM(total) as total FROM orders WHERE statut != 'annulée'")->fetchColumn() ?: 0;
$total_orders = $bdd->query("SELECT COUNT(*) as total FROM orders")->fetchColumn();
$avg_order_value = $total_orders > 0 ? $total_revenue / $total_orders : 0;
?>

<!DOCTYPE html>
<html>
<head>
    <title>Statistiques détaillées - Admin CyberShop</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="admin-header">
        <h1>📈 Statistiques détaillées</h1>
        <div>
            <a href="../switch_theme.php" class="theme-switch">
                <?= ($_SESSION['theme'] ?? 'dark') === 'dark' ? '☀️' : '🌙' ?>
            </a>
            <a href="dashboard.php" class="cyber-button" style="margin-left: 10px">Retour</a>
        </div>
    </div>

    <div style="max-width: 1400px; margin: 2rem auto">
        <!-- Statistiques générales -->
        <div class="stat-grid">
            <div class="stat-card">
                <h3>💰 Chiffre d'affaires total</h3>
                <p style="font-size: 2rem; color: var(--accent-color)"><?= format_prix($total_revenue) ?></p>
            </div>
            <div class="stat-card">
                <h3>📦 Commandes totales</h3>
                <p style="font-size: 2rem; color: var(--accent-color)"><?= $total_orders ?></p>
            </div>
            <div class="stat-card">
                <h3>🏷️ Panier moyen</h3>
                <p style="font-size: 2rem; color: var(--accent-color)"><?= format_prix($avg_order_value) ?></p>
            </div>
            <div class="stat-card">
                <h3>👥 Clients actifs</h3>
                <p style="font-size: 2rem; color: var(--accent-color)">
                    <?= $bdd->query("SELECT COUNT(DISTINCT user_id) FROM orders")->fetchColumn() ?>
                </p>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-top: 2rem">
            <!-- Revenus mensuels -->
            <div class="dashboard-section">
                <h3 style="color: var(--accent-color); margin-bottom: 1rem">📊 Revenus mensuels</h3>
                <?php if(!empty($monthly_revenue)): ?>
                    <?php foreach(array_reverse($monthly_revenue) as $month): ?>
                        <div style="padding: 0.75rem; border-bottom: 1px solid var(--border-color);">
                            <div style="display: flex; justify-content: space-between; align-items: center">
                                <strong><?= date('M Y', mktime(0, 0, 0, $month['month'], 1, $month['year'])) ?></strong>
                                <span style="color: var(--accent-color); font-weight: bold">
                                    <?= format_prix($month['revenue']) ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align: center; color: var(--text-secondary); padding: 2rem">Aucune donnée de revenus</p>
                <?php endif; ?>
            </div>

            <!-- Meilleurs clients -->
            <div class="dashboard-section">
                <h3 style="color: var(--accent-color); margin-bottom: 1rem">🏆 Top clients</h3>
                <?php if(!empty($top_customers)): ?>
                    <?php foreach($top_customers as $customer): ?>
                        <div style="padding: 0.75rem; border-bottom: 1px solid var(--border-color);">
                            <div style="display: flex; justify-content: space-between; align-items: center">
                                <div>
                                    <strong><?= htmlspecialchars($customer['username']) ?></strong>
                                    <small style="color: var(--text-secondary); display: block">
                                        <?= $customer['orders_count'] ?> commande(s)
                                    </small>
                                </div>
                                <div style="text-align: right">
                                    <div style="color: var(--accent-color); font-weight: bold">
                                        <?= format_prix($customer['total_spent']) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align: center; color: var(--text-secondary); padding: 2rem">Aucun client</p>
                <?php endif; ?>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-top: 2rem">
            <!-- Produits par catégorie -->
            <div class="dashboard-section">
                <h3 style="color: var(--accent-color); margin-bottom: 1rem">📁 Stocks par catégorie</h3>
                <?php if(!empty($products_per_category)): ?>
                    <?php foreach($products_per_category as $category): ?>
                        <div style="padding: 0.75rem; border-bottom: 1px solid var(--border-color);">
                            <div style="display: flex; justify-content: space-between; align-items: center">
                                <div>
                                    <strong><?= htmlspecialchars($category['nom']) ?></strong>
                                    <small style="color: var(--text-secondary); display: block">
                                        <?= $category['products_count'] ?> produit(s)
                                    </small>
                                </div>
                                <div style="text-align: right">
                                    <span style="color: var(--success-color);">
                                        <?= $category['total_stock'] ?> en stock
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align: center; color: var(--text-secondary); padding: 2rem">Aucune catégorie</p>
                <?php endif; ?>
            </div>

            <!-- Produits les plus vendus -->
            <div class="dashboard-section">
                <h3 style="color: var(--accent-color); margin-bottom: 1rem">🔥 Produits les plus vendus</h3>
                <?php if(!empty($best_selling_products)): ?>
                    <?php foreach($best_selling_products as $product): ?>
                        <div style="padding: 0.75rem; border-bottom: 1px solid var(--border-color);">
                            <div style="display: flex; justify-content: space-between; align-items: center">
                                <div>
                                    <strong><?= htmlspecialchars($product['nom']) ?></strong>
                                    <small style="color: var(--text-secondary); display: block">
                                        Vendu : <?= $product['total_sold'] ?> fois
                                    </small>
                                </div>
                                <div style="text-align: right">
                                    <div style="color: var(--accent-color); font-weight: bold">
                                        <?= format_prix($product['total_revenue']) ?>
                                    </div>
                                    <small style="color: var(--text-secondary);">
                                        <?= format_prix($product['prix']) ?> /unité
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align: center; color: var(--text-secondary); padding: 2rem">Aucune vente</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Statistiques avancées -->
        <div class="dashboard-section" style="margin-top: 2rem">
            <h3 style="color: var(--accent-color); margin-bottom: 1rem">📈 Métriques avancées</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem">
                <div style="text-align: center; padding: 1rem; background: var(--card-bg); border-radius: 8px; border: 1px solid var(--border-color);">
                    <h4>Taux de conversion</h4>
                    <p style="color: var(--accent-color); font-size: 1.5rem; font-weight: bold">
                        <?php
                        $total_users = $bdd->query("SELECT COUNT(*) FROM users")->fetchColumn();
                        $buying_users = $bdd->query("SELECT COUNT(DISTINCT user_id) FROM orders")->fetchColumn();
                        $conversion_rate = $total_users > 0 ? round(($buying_users / $total_users) * 100, 1) : 0;
                        echo $conversion_rate . '%';
                        ?>
                    </p>
                </div>
                <div style="text-align: center; padding: 1rem; background: var(--card-bg); border-radius: 8px; border: 1px solid var(--border-color);">
                    <h4>Commandes aujourd'hui</h4>
                    <p style="color: var(--accent-color); font-size: 1.5rem; font-weight: bold">
                        <?= $bdd->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn() ?>
                    </p>
                </div>
                <div style="text-align: center; padding: 1rem; background: var(--card-bg); border-radius: 8px; border: 1px solid var(--border-color);">
                    <h4>Revenu aujourd'hui</h4>
                    <p style="color: var(--accent-color); font-size: 1.5rem; font-weight: bold">
                        <?= format_prix($bdd->query("SELECT SUM(total) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn() ?: 0) ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>