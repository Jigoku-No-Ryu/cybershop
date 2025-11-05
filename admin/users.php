<?php
require '../config.php';

if(!is_admin()) {
    redirect('../login.php');
}

// Gestion actions
if(isset($_GET['promote'])) {
    $id = (int)$_GET['promote'];
    if($id !== $_SESSION['user_id']) {
        $bdd->prepare("UPDATE users SET is_admin = 1 WHERE id = ?")->execute([$id]);
        $success = "Utilisateur promu administrateur";
    } else {
        $error = "Vous ne pouvez pas modifier votre propre statut";
    }
}

if(isset($_GET['demote'])) {
    $id = (int)$_GET['demote'];
    if($id !== $_SESSION['user_id']) {
        $bdd->prepare("UPDATE users SET is_admin = 0 WHERE id = ?")->execute([$id]);
        $success = "Administrateur rétrogradé";
    } else {
        $error = "Vous ne pouvez pas modifier votre propre statut";
    }
}

if(isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if($id !== $_SESSION['user_id']) {
        // Supprimer d'abord les données liées
        $bdd->beginTransaction();
        try {
            $bdd->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$id]);
            $bdd->prepare("DELETE FROM orders WHERE user_id = ?")->execute([$id]);
            $bdd->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
            $bdd->commit();
            $success = "Utilisateur supprimé avec succès";
        } catch(Exception $e) {
            $bdd->rollBack();
            $error = "Erreur lors de la suppression : " . $e->getMessage();
        }
    } else {
        $error = "Vous ne pouvez pas supprimer votre propre compte";
    }
}

// Récupération utilisateurs avec statistiques
$users = $bdd->query("
    SELECT u.*, 
           COUNT(o.id) AS total_orders,
           COALESCE(SUM(o.total), 0) AS total_spent
    FROM users u 
    LEFT JOIN orders o ON u.id = o.user_id 
    GROUP BY u.id 
    ORDER BY u.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Gestion Utilisateurs</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .admin-badge {
            background: #ff4d4d20;
            color: #ff4d4d;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <h1>👥 Gestion Utilisateurs</h1>
        <a href="dashboard.php" class="cyber-button">Retour</a>
    </div>

    <div style="max-width: 1200px; margin: 2rem auto">
        <?php if(isset($success)): ?>
            <div style="background: #4dff4d20; color: #4dff4d; padding: 1rem; border-radius: 8px; margin-bottom: 2rem">
                <?= $success ?>
            </div>
        <?php endif; ?>

        <?php if(isset($error)): ?>
            <div style="background: #ff4d4d20; color: #ff4d4d; padding: 1rem; border-radius: 8px; margin-bottom: 2rem">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <div style="background: #151525; padding: 2rem; border-radius: 12px">
            <h2 style="color: #ff4d4d; margin-bottom: 1.5rem">Liste des utilisateurs</h2>
            
            <table style="width: 100%; border-collapse: collapse">
                <thead>
                    <tr style="background: #0a0a15">
                        <th style="padding: 1rem; text-align: left">ID</th>
                        <th style="padding: 1rem; text-align: left">Nom</th>
                        <th style="padding: 1rem; text-align: left">Email</th>
                        <th style="padding: 1rem; text-align: left">Commandes</th>
                        <th style="padding: 1rem; text-align: left">Total dépensé</th>
                        <th style="padding: 1rem; text-align: left">Inscription</th>
                        <th style="padding: 1rem; text-align: left">Statut</th>
                        <th style="padding: 1rem; text-align: left">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($users as $user): ?>
                        <tr style="border-bottom: 1px solid #2d2d42">
                            <td style="padding: 1rem"><?= $user['id'] ?></td>
                            <td style="padding: 1rem">
                                <?= htmlspecialchars($user['username']) ?>
                                <?php if($user['id'] == $_SESSION['user_id']): ?>
                                    <span style="color: #4dff4d">(Vous)</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 1rem"><?= htmlspecialchars($user['email']) ?></td>
                            <td style="padding: 1rem"><?= $user['total_orders'] ?></td>
                            <td style="padding: 1rem; color: #ff4d4d">
                                <?= format_prix($user['total_spent']) ?>
                            </td>
                            <td style="padding: 1rem">
                                <?= date('d/m/Y', strtotime($user['created_at'])) ?>
                            </td>
                            <td style="padding: 1rem">
                                <?php if($user['is_admin']): ?>
                                    <span class="admin-badge">Admin</span>
                                <?php else: ?>
                                    <span style="color: #888">Utilisateur</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 1rem">
                                <?php if($user['id'] !== $_SESSION['user_id']): ?>
                                    <?php if($user['is_admin']): ?>
                                        <a href="?demote=<?= $user['id'] ?>" 
                                           style="color: #ffa500; margin-right: 10px"
                                           onclick="return confirm('Rétrograder cet administrateur ?')">
                                            Rétrograder
                                        </a>
                                    <?php else: ?>
                                        <a href="?promote=<?= $user['id'] ?>" 
                                           style="color: #4dff4d; margin-right: 10px"
                                           onclick="return confirm('Promouvoir cet utilisateur en administrateur ?')">
                                            Promouvoir
                                        </a>
                                    <?php endif; ?>
                                    <a href="?delete=<?= $user['id'] ?>" 
                                       style="color: #ff4d4d"
                                       onclick="return confirm('Supprimer définitivement cet utilisateur ?')">
                                        Supprimer
                                    </a>
                                <?php else: ?>
                                    <em style="color: #888">Compte actuel</em>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Statistiques utilisateurs -->
            <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #2d2d42">
                <h3 style="color: #ff4d4d; margin-bottom: 1rem">Statistiques</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem">
                    <div style="background: #0a0a15; padding: 1rem; border-radius: 8px; text-align: center">
                        <h4>Total utilisateurs</h4>
                        <p style="font-size: 1.5rem; color: #ff4d4d"><?= count($users) ?></p>
                    </div>
                    <div style="background: #0a0a15; padding: 1rem; border-radius: 8px; text-align: center">
                        <h4>Administrateurs</h4>
                        <p style="font-size: 1.5rem; color: #ff4d4d">
                            <?= count(array_filter($users, fn($u) => $u['is_admin'])) ?>
                        </p>
                    </div>
                    <div style="background: #0a0a15; padding: 1rem; border-radius: 8px; text-align: center">
                        <h4>Utilisateurs actifs</h4>
                        <p style="font-size: 1.5rem; color: #ff4d4d">
                            <?= count(array_filter($users, fn($u) => $u['total_orders'] > 0)) ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>