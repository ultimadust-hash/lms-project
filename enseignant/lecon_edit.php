<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['enseignant']);

$pdo = Database::getConnection();
$errors = [];

$leconId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$coursId = filter_input(INPUT_GET, 'cours_id', FILTER_VALIDATE_INT);

$lecon = ['titre' => '', 'description' => '', 'type_contenu' => 'pdf', 'source_type' => 'upload', 'chemin_fichier' => '', 'ordre' => 0];
$found = null;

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
        $lecon['source_type']  = $_POST['source_type'] ?? 'upload';
        $lecon['ordre']        = filter_input(INPUT_POST, 'ordre', FILTER_VALIDATE_INT) ?: 0;
        $lienExterne           = trim($_POST['lien_externe'] ?? '');

        if ($lecon['titre'] === '') {
            $errors[] = 'Le titre de la lecon est obligatoire.';
        }
        if (!in_array($lecon['type_contenu'], ['pdf', 'video'], true)) {
            $errors[] = 'Type de contenu invalide.';
        }
        if (!in_array($lecon['source_type'], ['upload', 'lien'], true)) {
            $errors[] = 'Source de contenu invalide.';
        }

        $cheminFichier = $lecon['chemin_fichier'] ?: null;

        if ($lecon['source_type'] === 'lien') {
            // --- Support fourni via un lien externe ---
            if ($lienExterne === '') {
                $errors[] = 'Veuillez indiquer un lien.';
            } elseif (!filter_var($lienExterne, FILTER_VALIDATE_URL)) {
                $errors[] = "Le lien fourni n'est pas une URL valide (elle doit commencer par http:// ou https://).";
            } else {
                $cheminFichier = $lienExterne;
            }
        } else {
            // --- Support fourni via un fichier uploade ---
            $fileUploaded = isset($_FILES['fichier']) && $_FILES['fichier']['error'] !== UPLOAD_ERR_NO_FILE;

            // Un fichier est obligatoire a la creation, ou si on bascule d'un lien vers un upload.
            // En modification (sans changer de source), l'enseignant peut ne pas re-uploader.
            $sourceOrigine = $found['source_type'] ?? null;

            if (!$fileUploaded && ($sourceOrigine !== 'upload')) {
                $errors[] = 'Veuillez selectionner un fichier (PDF ou video).';
            }

            if ($fileUploaded && empty($errors)) {
                try {
                    $cheminFichier = handle_upload($_FILES['fichier'], $lecon['type_contenu']);
                } catch (RuntimeException $e) {
                    $errors[] = $e->getMessage();
                }
            }
        }

        if (empty($errors)) {
            if ($leconId) {
                $stmt = $pdo->prepare(
                    'UPDATE lecons SET titre = :titre, description = :description,
                     type_contenu = :type_contenu, source_type = :source_type,
                     chemin_fichier = :chemin_fichier, ordre = :ordre
                     WHERE id = :id'
                );
                $stmt->execute([
                    'titre'          => $lecon['titre'],
                    'description'    => $lecon['description'],
                    'type_contenu'   => $lecon['type_contenu'],
                    'source_type'    => $lecon['source_type'],
                    'chemin_fichier' => $cheminFichier,
                    'ordre'          => $lecon['ordre'],
                    'id'             => $leconId,
                ]);
                set_flash('success', 'Lecon mise a jour avec succes.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO lecons (cours_id, titre, description, type_contenu, source_type, chemin_fichier, ordre)
                     VALUES (:cours_id, :titre, :description, :type_contenu, :source_type, :chemin_fichier, :ordre)'
                );
                $stmt->execute([
                    'cours_id'       => $coursId,
                    'titre'          => $lecon['titre'],
                    'description'    => $lecon['description'],
                    'type_contenu'   => $lecon['type_contenu'],
                    'source_type'    => $lecon['source_type'],
                    'chemin_fichier' => $cheminFichier,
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

<p><a class="back-link" href="lecons.php?cours_id=<?= (int) $coursId ?>">&larr; Retour aux lecons</a></p>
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
            <option value="video" <?= $lecon['type_contenu'] === 'video' ? 'selected' : '' ?>>Video</option>
        </select>

        <label>Support du contenu</label>
        <div class="source-toggle">
            <label class="source-option">
                <input type="radio" name="source_type" value="upload" <?= $lecon['source_type'] === 'upload' ? 'checked' : '' ?>>
                Fichier a uploader
            </label>
            <label class="source-option">
                <input type="radio" name="source_type" value="lien" <?= $lecon['source_type'] === 'lien' ? 'checked' : '' ?>>
                Lien externe (URL)
            </label>
        </div>

        <div id="bloc-upload" style="<?= $lecon['source_type'] === 'lien' ? 'display:none;' : '' ?>">
            <label for="fichier">
                Fichier
                <?php if ($leconId && $lecon['source_type'] === 'upload'): ?>
                    <small>(laisser vide pour conserver le fichier actuel : <?= e($lecon['chemin_fichier']) ?>)</small>
                <?php endif; ?>
            </label>
            <input type="file" id="fichier" name="fichier" accept=".pdf,.mp4,.webm,.ogg">
        </div>

        <div id="bloc-lien" style="<?= $lecon['source_type'] === 'upload' ? 'display:none;' : '' ?>">
            <label for="lien_externe">Lien vers le support</label>
            <input type="url" id="lien_externe" name="lien_externe"
                   placeholder="https://exemple.com/mon-document.pdf ou https://youtube.com/watch?v=..."
                   value="<?= $lecon['source_type'] === 'lien' ? e($lecon['chemin_fichier']) : '' ?>">
            <small>PDF : lien direct vers le fichier (Google Drive en partage public, etc.). Video : lien YouTube/Vimeo ou fichier video direct.</small>
        </div>

        <label for="ordre">Position dans le cours</label>
        <input type="number" id="ordre" name="ordre" min="0" value="<?= (int) $lecon['ordre'] ?>">

        <button type="submit"><?= $leconId ? 'Enregistrer les modifications' : 'Ajouter la lecon' ?></button>
    </form>
</section>

<style>
.source-toggle { display: flex; gap: 20px; margin-top: 6px; }
.source-option { display: flex !important; align-items: center; gap: 6px; font-weight: 400 !important; margin-top: 0 !important; }
.source-option input { width: auto !important; margin: 0 !important; }
</style>

<script>
const radios = document.querySelectorAll('input[name="source_type"]');
const blocUpload = document.getElementById('bloc-upload');
const blocLien = document.getElementById('bloc-lien');

radios.forEach(radio => {
    radio.addEventListener('change', () => {
        if (radio.value === 'lien' && radio.checked) {
            blocUpload.style.display = 'none';
            blocLien.style.display = 'block';
        } else if (radio.value === 'upload' && radio.checked) {
            blocLien.style.display = 'none';
            blocUpload.style.display = 'block';
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
