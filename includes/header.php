<?php
/**
 * header.php
 * A inclure apres require_login(). Affiche une navbar adaptee au role,
 * avec une couleur d'accent propre a chaque espace (admin/enseignant/etudiant).
 */
$role = current_role();
$flash = get_flash();

$roleLabels = [
    'admin'      => 'Administrateur',
    'enseignant' => 'Enseignant',
    'etudiant'   => 'Etudiant',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>LMS</title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <script>window.APP_BASE_URL = "<?= BASE_URL ?>";</script>
    <script src="<?= BASE_URL ?>/assets/js/ajax.js" defer></script>
</head>
<body class="role-<?= e($role) ?>">

<nav class="navbar">
    <div class="nav-left">
        <span class="brand"><span class="dot"></span>LMS</span>
        <div class="nav-links">
            <a href="<?= BASE_URL ?>/<?= e($role) ?>/index.php">Tableau de bord</a>

            <?php if ($role === 'enseignant'): ?>
                <a href="<?= BASE_URL ?>/enseignant/cours.php">Mes cours</a>
            <?php elseif ($role === 'etudiant'): ?>
                <a href="<?= BASE_URL ?>/etudiant/modules.php">Modules</a>
                <a href="<?= BASE_URL ?>/etudiant/progression.php">Progression</a>
                <a href="<?= BASE_URL ?>/etudiant/certificats.php">Certificats</a>
            <?php elseif ($role === 'admin'): ?>
                <a href="<?= BASE_URL ?>/admin/enseignants.php">Enseignants</a>
                <a href="<?= BASE_URL ?>/admin/modules.php">Modules</a>
                <a href="<?= BASE_URL ?>/admin/certificats.php">Certificats</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="nav-right">
        <span class="role-tag"><?= e($roleLabels[$role] ?? $role) ?></span>
        <span class="user-name"><?= e($_SESSION['prenom'] ?? '') ?> <?= e($_SESSION['nom'] ?? '') ?></span>
        <a class="logout" href="<?= BASE_URL ?>/auth/logout.php">Deconnexion</a>
    </div>
</nav>

<div class="dashboard-container">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>
