<?php
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect(current_role() . '/index.php');
}

$errors = [];
$old = ['nom' => '', 'prenom' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expiree, veuillez reessayer.';
    } else {
        $old['nom']    = trim($_POST['nom'] ?? '');
        $old['prenom'] = trim($_POST['prenom'] ?? '');
        $old['email']  = trim($_POST['email'] ?? '');

        $password         = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';

        if ($old['nom'] === '' || $old['prenom'] === '' || $old['email'] === '') {
            $errors[] = 'Tous les champs sont obligatoires.';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Adresse email invalide.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caracteres.';
        }
        if ($password !== $password_confirm) {
            $errors[] = 'Les mots de passe ne correspondent pas.';
        }

        if (empty($errors)) {
            try {
                register_etudiant($old['nom'], $old['prenom'], $old['email'], $password);
                set_flash('success', 'Votre compte a ete cree avec succes. Vous pouvez vous connecter.');
                redirect('auth/login.php');
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription etudiant - LMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-brand-panel">
        <span class="brand"><span class="dot"></span>LMS</span>
        <p>Inscrivez-vous en quelques secondes et commencez a suivre vos modules immediatement.</p>
    </div>

    <div class="auth-form-panel">
        <div class="auth-container">
            <a href="choix_profil.php" class="back-link">&larr; Changer de profil</a>
            <h1>Inscription etudiant</h1>
            <p class="subtitle">Acces immediat apres inscription.</p>

            <?php foreach ($errors as $error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endforeach; ?>

            <form method="POST" action="register.php">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" required value="<?= e($old['nom']) ?>">

                <label for="prenom">Prenom</label>
                <input type="text" id="prenom" name="prenom" required value="<?= e($old['prenom']) ?>">

                <label for="email">Email</label>
                <input type="email" id="email" name="email" required value="<?= e($old['email']) ?>">

                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required minlength="8">

                <label for="password_confirm">Confirmer le mot de passe</label>
                <input type="password" id="password_confirm" name="password_confirm" required minlength="8">

                <button type="submit">Creer mon compte</button>
            </form>

            <p class="switch-link">Deja un compte ? <a href="login.php">Connectez-vous</a></p>
        </div>
    </div>
</div>
</body>
</html>
