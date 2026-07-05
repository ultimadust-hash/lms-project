<?php
/**
 * create_admin.php
 * -----------------------------------------------------------------
 * Script a usage unique pour creer le premier compte administrateur.
 *
 * UTILISATION :
 *   1. Placez ce fichier a la racine du projet (deja fait)
 *   2. Ouvrez http://localhost/lms/create_admin.php dans le navigateur
 *   3. Remplissez le formulaire pour creer votre compte admin
 *   4. SUPPRIMEZ CE FICHIER immediatement apres usage (securite)
 * -----------------------------------------------------------------
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

$pdo = Database::getConnection();

// Securite minimale : si un admin existe deja, on bloque l'acces au script
$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
$adminExiste = (int) $stmt->fetchColumn() > 0;

$message = '';
$success = false;

if ($adminExiste) {
    $message = "Un compte administrateur existe deja. Ce script est desactive par securite. Supprimez ce fichier.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($nom === '' || $prenom === '' || $email === '' || strlen($password) < 8) {
        $message = "Veuillez remplir tous les champs (mot de passe : 8 caracteres minimum).";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Email invalide.";
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO users (nom, prenom, email, mot_de_passe, role, statut)
             VALUES (:nom, :prenom, :email, :password, 'admin', 'valide')"
        );
        $stmt->execute([
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        $success = true;
        $message = "Compte administrateur cree avec succes ! Vous pouvez maintenant vous connecter, puis SUPPRIMER ce fichier.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Creation du compte admin - LMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-container">
    <h1>Creer le compte administrateur</h1>

    <?php if ($message): ?>
        <div class="alert alert-<?= $success ? 'success' : 'warning' ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if (!$adminExiste && !$success): ?>
    <form method="POST">
        <label for="nom">Nom</label>
        <input type="text" id="nom" name="nom" required>

        <label for="prenom">Prenom</label>
        <input type="text" id="prenom" name="prenom" required>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" required>

        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" required minlength="8">

        <button type="submit">Creer le compte admin</button>
    </form>
    <?php endif; ?>

    <?php if ($success): ?>
        <p><a href="auth/login.php">Aller a la page de connexion</a></p>
    <?php endif; ?>
</div>
</body>
</html>
