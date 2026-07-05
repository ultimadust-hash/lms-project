<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['enseignant']);

$pdo = Database::getConnection();
$errors = [];

$leconId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$coursId = filter_input(INPUT_GET, 'cours_id', FILTER_VALIDATE_INT);

$lecon = ['titre' => '', 'description' => '', 'type_contenu' => 'pdf', 'ordre' => 0];

// --- Mode edition : charger la lecon existante ---
if ($leconId) {
    $stmt = $pdo->prepare(
        'SELECT l.* FROM lecons l
         JOIN cours c ON c.id = l.cours_id
         WHERE l.id = :id AND c.enseignant_id = :ens_id'
    );
    $stmt->execute(['id' => $leconId, 'ens_id' => current_user_id()]);
    $found = $stmt->fetch();

    if (!$found) {
        set_flash('danger', 'Lecon introuvable.');
        redirect('enseignant/cours.php');
    }
    $lecon = $found;
    $coursId = (int) $lecon['cours_id'];
}

if (!$coursId) {
    redirect('enseignant/cours.php');
}

// Verifier que le cours appartient bien a l'enseignant
$stmt = $pdo->prepare('SELECT * FROM cours WHERE id = :id AND enseignant_id = :ens_id');
$stmt->execute(['id' => $coursId, 'ens_id' => current_user_id()]);
$cours = $stmt->fetch();

if (!$cours) {
    set_flash('danger', 'Cours introuvable.');
    redirect('enseignant/cours.php');
}

// --- Traitement du formulaire ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expiree, veuillez reessayer.';
    } else {
        $lecon['titre']        = trim($_POST['titre'] ?? '');
        $lecon['description']  = trim($_POST['description'] ?? '');
        $lecon['type_contenu'] = $_POST['type_contenu'] ?? 'pdf';
        $lecon['ordre']        = filter_input(INPUT_POST, 'ordre', FILTER_VALIDATE_INT) ?: 0;

        if ($lecon['titre'] === '') {
            $errors[] = 'Le titre de la lecon est obligatoire.';
        }
        if (!in_array($lecon['type_contenu'], ['pdf', 'video'], true)) {
            $errors[] = 'Type de contenu invalide.';
        }

        $filename = $lecon['chemin_fichier'] ?? null;

        // Un fichier est obligatoire a la creation ; optionnel a la modification
        // (si l'enseignant ne remplace pas le fichier existant)
        $fileUploaded = isset($_FILES['fichier']) && $_FILES['fichier']['error'] !== UPLOAD_ERR_NO_FILE;

        if (!$leconId && !$fileUploaded) {
            $errors[] = 'Veuillez selectionner un fichier (PDF ou video).';
        }

        if ($fileUploaded && empty($errors)) {
            try {
                $filename = handle_upload($_FILES['fichier'], $lecon['type_contenu']);
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }

        if (empty($errors)) {
            if ($leconId) {
                $stmt = $pdo->prepare(
                    'UPDATE lecons SET titre = :titre, description = :description,
                     type_contenu = :type_contenu, chemin_fichier = :chemin_fichier, ordre = :ordre
                     WHERE id = :id'
                );
                $stmt->execute([
                    'titre'          => $lecon['titre'],
                    'description'    => $lecon['description'],
                    'type_contenu'   => $lecon['type_contenu'],
                    'chemin_fichier' => $filename,
                    'ordre'          => $lecon['ordre'],
                    'id'             => $leconId,
                ]);
                set_flash('success', 'Lecon mise a jour avec succes.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO lecons (cours_id, titre, description, type_contenu, chemin_fichier, ordre)
                     VALUES (:cours_id, :titre, :description, :type_contenu, :chemin_fichier, :ordre)'
                );
                $stmt->execute([
                    'cours_id'       => $coursId,
                    'titre'          => $lecon['titre'],
                    'description'    => $lecon['description'],
                    'type_contenu'   => $lecon['type_contenu'],
                    'chemin_fichier' => $filename,
                    'ordre'          => $lecon['ordre'],
                ]);
                set_flash('success', 'Lecon ajoutee avec succes. Vous pouvez maintenant y associer une evaluation.');
            }
            redirect('enseignant/lecons.php?cours_id=' . $coursId);
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<p><a href="lecons.php?cours_id=<?= (int) $coursId ?>">&larr; Retour aux lecons</a></p>
<h1><?= $leconId ? 'Modifier la lecon' : 'Ajouter une lecon' ?> — <?= e($cours['titre']) ?></h1>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endforeach; ?>

<section class="card">
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <label for="titre">Titre de la lecon</label>
        <input type="text" id="titre" name="titre" required value="<?= e($lecon['titre']) ?>">

        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3"><?= e($lecon['description']) ?></textarea>

        <label for="type_contenu">Type de contenu</label>
        <select id="type_contenu" name="type_contenu">
            <option value="pdf" <?= $lecon['type_contenu'] === 'pdf' ? 'selected' : '' ?>>Document PDF</option>
            <option value="video" <?= $lecon['type_contenu'] === 'video' ? 'selected' : '' ?>>Video (mp4, webm, ogg)</option>
        </select>

        <label for="fichier">
            Fichier
            <?php if ($leconId): ?>
                <small>(laisser vide pour conserver le fichier actuel : <?= e($lecon['chemin_fichier']) ?>)</small>
            <?php endif; ?>
        </label>
        <input type="file" id="fichier" name="fichier" accept=".pdf,.mp4,.webm,.ogg">

        <label for="ordre">Position dans le cours</label>
        <input type="number" id="ordre" name="ordre" min="0" value="<?= (int) $lecon['ordre'] ?>">

        <button type="submit"><?= $leconId ? 'Enregistrer les modifications' : 'Ajouter la lecon' ?></button>
    </form>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
