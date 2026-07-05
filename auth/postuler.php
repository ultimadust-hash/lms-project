<?php
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect(current_role() . '/index.php');
}

$errors = [];
$old = ['nom' => '', 'prenom' => '', 'email' => '', 'domaine_expertise' => '', 'motivation' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expiree, veuillez reessayer.';
    } else {
        $old['nom']               = trim($_POST['nom'] ?? '');
        $old['prenom']            = trim($_POST['prenom'] ?? '');
        $old['email']             = trim($_POST['email'] ?? '');
        $old['domaine_expertise'] = trim($_POST['domaine_expertise'] ?? '');
        $old['motivation']        = trim($_POST['motivation'] ?? '');

        $password         = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';

        if ($old['nom'] === '' || $old['prenom'] === '' || $old['email'] === '') {
            $errors[] = 'Les informations personnelles sont obligatoires.';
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
        if ($old['domaine_expertise'] === '') {
            $errors[] = "Veuillez indiquer votre domaine d'expertise.";
        }
        if (mb_strlen($old['motivation']) < 30) {
            $errors[] = 'Votre lettre de motivation doit contenir au moins 30 caracteres.';
        }

        $cvFichier = null;
        $cvFourni = isset($_FILES['cv']) && $_FILES['cv']['error'] !== UPLOAD_ERR_NO_FILE;

        if ($cvFourni && empty($errors)) {
            try {
                $cvFichier = handle_upload($_FILES['cv'], 'cv');
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }

        if (empty($errors)) {
            try {
                submit_candidature_enseignant(
                    $old['nom'], $old['prenom'], $old['email'], $password,
                    $old['domaine_expertise'], $old['motivation'], $cvFichier
                );
                set_flash('info', 'Votre candidature a ete recue. Un administrateur va l\'examiner ; vous serez notifie par email une fois votre compte active.');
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
    <title>Postuler comme enseignant - LMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-brand-panel">
        <span class="brand"><span class="dot"></span>LMS</span>
        <p>Partagez votre expertise. Chaque candidature est examinee individuellement par un administrateur avant activation du compte.</p>
    </div>

    <div class="auth-form-panel">
        <div class="auth-container" style="max-width:480px;">
            <a href="choix_profil.php" class="back-link">&larr; Changer de profil</a>
            <h1>Postuler comme enseignant</h1>
            <p class="subtitle">Votre compte sera active apres examen de votre candidature.</p>

            <?php foreach ($errors as $error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endforeach; ?>

            <form method="POST" action="postuler.php" enctype="multipart/form-data">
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

                <label for="domaine_expertise">Domaine d'expertise</label>
                <input type="text" id="domaine_expertise" name="domaine_expertise" required
                       placeholder="Ex : Mathematiques, Developpement web, Comptabilite..."
                       value="<?= e($old['domaine_expertise']) ?>">

                <label for="motivation">Lettre de motivation</label>
                <textarea id="motivation" name="motivation" rows="5" required
                          placeholder="Presentez votre parcours et ce que vous souhaitez enseigner sur la plateforme."><?= e($old['motivation']) ?></textarea>

                <label for="cv">CV (PDF, optionnel)</label>
                <input type="file" id="cv" name="cv" accept=".pdf">
                <small>Un CV renforce votre candidature mais n'est pas obligatoire.</small>

                <button type="submit">Envoyer ma candidature</button>
            </form>

            <p class="switch-link">Deja un compte ? <a href="login.php">Connectez-vous</a></p>
        </div>
    </div>
</div>
</body>
</html>
