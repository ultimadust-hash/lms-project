<?php
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect(current_role() . '/index.php');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rejoindre le LMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-brand-panel">
        <span class="brand"><span class="dot"></span>LMS</span>
        <p>Deux facons de rejoindre la plateforme : apprendre, ou enseigner.</p>
    </div>

    <div class="auth-form-panel">
        <div class="auth-container" style="max-width:440px;">
            <h1>Comment souhaitez-vous rejoindre le LMS ?</h1>
            <p class="subtitle">Choisissez votre profil pour continuer.</p>

            <a href="register.php" class="profile-choice">
                <span class="profile-choice-title">Je suis etudiant</span>
                <span class="profile-choice-desc">Inscription immediate. Acces direct aux modules et cours.</span>
            </a>

            <a href="postuler.php" class="profile-choice">
                <span class="profile-choice-title">Je veux enseigner</span>
                <span class="profile-choice-desc">Deposez une candidature (domaine d'expertise, motivation, CV). Votre compte sera active apres examen par un administrateur.</span>
            </a>

            <p class="switch-link">Deja un compte ? <a href="login.php">Connectez-vous</a></p>
        </div>
    </div>
</div>

<style>
.profile-choice {
    display: block;
    text-decoration: none;
    border: 1px solid var(--color-border);
    border-radius: var(--radius);
    padding: 16px 18px;
    margin-top: 16px;
    transition: border-color 0.15s, transform 0.1s;
}
.profile-choice:hover { border-color: var(--color-admin); transform: translateY(-1px); }
.profile-choice-title {
    display: block;
    font-family: var(--font-display);
    font-weight: 600;
    font-size: 17px;
    color: var(--color-ink);
    margin-bottom: 4px;
}
.profile-choice-desc {
    display: block;
    font-size: 13px;
    color: var(--color-ink-soft);
    line-height: 1.5;
}
</style>
</body>
</html>
