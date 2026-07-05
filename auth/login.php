<?php
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect(current_role() . '/index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expiree, veuillez reessayer.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $errors[] = 'Veuillez renseigner votre email et votre mot de passe.';
        } elseif (login($email, $password)) {
            redirect(current_role() . '/index.php');
        } else {
            if (empty($_SESSION['flash'])) {
                $errors[] = 'Email ou mot de passe incorrect.';
            }
        }
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion - LMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-brand-panel">
        <span class="brand"><span class="dot"></span>LMS</span>
        <p>Une plateforme pensee pour suivre chaque etape de l'apprentissage : des lecons a l'evaluation, jusqu'au certificat.</p>
    </div>

    <div class="auth-form-panel">
        <div class="auth-container">
            <h1>Connexion</h1>
            <p class="subtitle">Accedez a votre espace enseignant, etudiant ou administrateur.</p>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>

            <?php foreach ($errors as $error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endforeach; ?>

            <form method="POST" action="login.php">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <label for="email">Email</label>
                <input type="email" id="email" name="email" required
                       value="<?= e($_POST['email'] ?? '') ?>">

                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required>

                <button type="submit">Se connecter</button>
            </form>

            <p class="switch-link">Pas encore de compte ? <a href="choix_profil.php">Rejoindre le LMS</a></p>
        </div>
    </div>
</div>
</body>
</html>
