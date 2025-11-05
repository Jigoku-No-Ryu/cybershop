<?php
require '../config.php';

if(!is_admin()) {
    redirect('../login.php');
}

// Ajout catégorie
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $nom = trim($_POST['nom']);
    
    if(!empty($nom)) {
        // Vérifier si la catégorie existe déjà
        $check = $bdd->prepare("SELECT COUNT(*) FROM categories WHERE nom = ?");
        $check->execute([$nom]);
        
        if($check->fetchColumn() == 0) {
            $bdd->prepare("INSERT INTO categories (nom) VALUES (?)")->execute([$nom]);
            $success = "Catégorie ajoutée avec succès";
        } else {
            $error = "Cette catégorie existe déjà";
        }
    } else {
        $error = "Le nom de la catégorie ne peut pas être vide";
    }
}

// Modification catégorie
if(isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $bdd->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    $edit_category = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Mise à jour catégorie
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_category'])) {
    $id = (int)$_POST['category_id'];
    $nom = trim($_POST['nom']);
    
    if(!empty($nom)) {
        $bdd->prepare("UPDATE categories SET nom = ? WHERE id = ?")->execute([$nom, $id]);
        $success = "Catégorie modifiée avec succès";
        $edit_category = null; // Quitter le mode édition
    } else {
        $error = "Le nom de la catégorie ne peut pas être vide";
    }
}

// Suppression catégorie
if(isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Vérifier si catégorie utilisée
    $check = $bdd->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
    $check->execute([$id]);
    
    if($check->fetchColumn() == 0) {
        $bdd->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
        $success = "Catégorie supprimée";
    } else {
        $error = "Impossible de supprimer : catégorie utilisée par des produits";
    }
}

// Récupération catégories avec statistiques
$categories = $bdd->query("
    SELECT c.*, COUNT(p.id) AS product_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id 
    GROUP BY c.id 
    ORDER BY c.nom
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Gestion Catégories</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="admin-header">
        <h1>📁 Gestion Catégories</h1>
        <a href="dashboard.php" class="cyber-button">Retour</a>
    </div>

    <div style="max-width: 800px; margin: 2rem auto">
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
            <!-- Formulaire ajout/modification -->
            <form method="post" style="background: var(--card-bg); padding: 2rem; border-radius: 12px; border: 1px solid var(--border-color);">
                <h2 style="color: var(--accent-color); margin-bottom: 1.5rem">
                    <?= isset($edit_category) ? '✏️ Modifier la catégorie' : '➕ Nouvelle catégorie' ?>
                </h2>
                
                <?php if(isset($edit_category)): ?>
                    <input type="hidden" name="category_id" value="<?= $edit_category['id'] ?>">
                <?php endif; ?>
                
                <div style="margin-bottom: 1.5rem">
                    <label>Nom de la catégorie</label>
                    <input type="text" name="nom" value="<?= isset($edit_category) ? htmlspecialchars($edit_category['nom']) : '' ?>" required style="width: 100%">
                </div>
                
                <?php if(isset($edit_category)): ?>
                    <button type="submit" name="update_category" class="cyber-button">💾 Modifier</button>
                    <a href="categories.php" class="cyber-button" style="background: var(--text-secondary); margin-left: 10px">❌ Annuler</a>
                <?php else: ?>
                    <button type="submit" name="add_category" class="cyber-button">Ajouter</button>
                <?php endif; ?>
            </form>

            <!-- Liste catégories -->
            <div style="background: var(--card-bg); padding: 2rem; border-radius: 12px; border: 1px solid var(--border-color);">
                <h2 style="color: var(--accent-color); margin-bottom: 1.5rem">Catégories existantes</h2>
                
                <?php if(empty($categories)): ?>
                    <p style="color: var(--text-secondary); text-align: center">Aucune catégorie</p>
                <?php else: ?>
                    <?php foreach($categories as $cat): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 1rem; border-bottom: 1px solid var(--border-color);">
                            <div>
                                <h4><?= htmlspecialchars($cat['nom']) ?></h4>
                                <p style="color: var(--text-secondary); font-size: 0.9rem">
                                    <?= $cat['product_count'] ?> produit(s)
                                </p>
                            </div>
                            <div>
                                <a href="?edit=<?= $cat['id'] ?>" style="color: var(--accent-color); margin-right: 10px">✏️</a>
                                <?php if($cat['product_count'] == 0): ?>
                                    <a href="?delete=<?= $cat['id'] ?>" 
                                       style="color: var(--accent-color);"
                                       onclick="return confirm('Supprimer cette catégorie ?')">🗑️</a>
                                <?php else: ?>
                                    <span style="color: var(--text-secondary); font-size: 0.9rem">Utilisée</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>