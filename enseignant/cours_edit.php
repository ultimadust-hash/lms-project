<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['enseignant']);

$pdo = Database::getConnection();
$errors = [];

$coursId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$cours = ['titre' => '', 'description' => '', 'module_id' => '', 'statut' => 'brouillon'];

// --- Mode edition : on charge le cours existant (et on verifie qu'il appartient bien a l'enseignant) ---
if ($coursId) {
    $stmt = $pdo->prepare('SELECT * FROM cours WHERE id = :id AND enseignant_id = :ens_id');
    $stmt->execute(['id' => $coursId, 'ens_id' => current_user_id()]);
    $found = $stmt->fetch();

    if (!$found) {
        set_flash('danger', 'Cours introuvable.');
        redirect('enseignant/cours.php');
    }
    $cours = $found;
}

// --- Liste des modules disponibles (crees par l'admin) ---
$modules = $pdo->query("SELECT id, titre FROM modules WHERE statut = 'actif' ORDER BY titre")->fetchAll();

// --- Traitement du formulaire ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expiree, veuillez reessayer.';
    } else {
        $cours['titre']       = trim($_POST['titre'] ?? '');
        $cours['description'] = trim($_POST['description'] ?? '');
        $cours['module_id']   = filter_input(INPUT_POST, 'module_id', FILTER_VALIDATE_INT);
        $cours['statut']      = $_POST['statut'] ?? 'brouillon';

        if ($cours['titre'] === '') {
            $errors[] = 'Le titre du cours est obligatoire.';
        }
        if (!$cours['module_id']) {
            $errors[] = 'Veuillez selectionner un module.';
        }
        if (!in_array($cours['statut'], ['brouillon', 'publie', 'archive'], true)) {
            $errors[] = 'Statut invalide.';
        }

        if (empty($errors)) {
            if ($coursId) {
                $stmt = $pdo->prepare(
                    'UPDATE cours SET titre = :titre, description = :description,
                     module_id = :module_id, statut = :statut
                     WHERE id = :id AND enseignant_id = :ens_id'
                );
                $stmt->execute([
                    'titre'       => $cours['titre'],
                    'description' => $cours['description'],
                    'module_id'   => $cours['module_id'],
                    'statut'      => $cours['statut'],
                    'id'          => $coursId,
                    'ens_id'      => current_user_id(),
                ]);
                set_flash('success', 'Cours mis a jour avec succes.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO cours (titre, description, module_id, enseignant_id, statut)
                     VALUES (:titre, :description, :module_id, :enseignant_id, :statut)'
                );
                $stmt->execute([
                    'titre'         => $cours['titre'],
                    'description'   => $cours['description'],
                    'module_id'     => $cours['module_id'],
                    'enseignant_id' => current_user_id(),
                    'statut'        => $cours['statut'],
                ]);
                set_flash('success', 'Cours cree avec succes. Vous pouvez maintenant y ajouter des lecons.');
            }
            redirect('enseignant/cours.php');
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<p><a href="cours.php">&larr; Retour a mes cours</a></p>
<h1><?= $coursId ? 'Modifier le cours' : 'Creer un nouveau cours' ?></h1>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endforeach; ?>

<section class="card">
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <label for="titre">Titre du cours</label>
        <input type="text" id="titre" name="titre" required value="<?= e($cours['titre']) ?>">

        <label for="description">Description</label>
        <textarea id="description" name="description" rows="4"><?= e($cours['description']) ?></textarea>

        <label for="module_id">Module</label>
        <select id="module_id" name="module_id" required>
            <option value="">-- Choisir un module --</option>
            <?php foreach ($modules as $mod): ?>
                <option value="<?= (int) $mod['id'] ?>" <?= (int) $cours['module_id'] === (int) $mod['id'] ? 'selected' : '' ?>>
                    <?= e($mod['titre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (empty($modules)): ?>
            <small>Aucun module n'a encore ete cree par l'administrateur. Contactez-le avant de continuer.</small>
        <?php endif; ?>

        <label for="statut">Statut</label>
        <select id="statut" name="statut">
            <option value="brouillon" <?= $cours['statut'] === 'brouillon' ? 'selected' : '' ?>>Brouillon (non visible des etudiants)</option>
            <option value="publie" <?= $cours['statut'] === 'publie' ? 'selected' : '' ?>>Publie</option>
            <option value="archive" <?= $cours['statut'] === 'archive' ? 'selected' : '' ?>>Archive</option>
        </select>

        <button type="submit"><?= $coursId ? 'Enregistrer les modifications' : 'Creer le cours' ?></button>
    </form>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
