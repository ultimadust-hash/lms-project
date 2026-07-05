<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = Database::getConnection();
$errors = [];

// --- Traitement de la creation d'un module ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expiree, veuillez reessayer.';
    } else {
        $titre = trim($_POST['titre'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($titre === '') {
            $errors[] = 'Le titre du module est obligatoire.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO modules (titre, description, admin_id) VALUES (:titre, :description, :admin_id)'
            );
            $stmt->execute([
                'titre'       => $titre,
                'description' => $description,
                'admin_id'    => current_user_id(),
            ]);
            set_flash('success', 'Module cree avec succes.');
            redirect('admin/modules.php');
        }
    }
}

// --- Liste des modules avec nombre de cours et d'etudiants inscrits ---
$modules = $pdo->query(
    "SELECT m.*,
            (SELECT COUNT(*) FROM cours c WHERE c.module_id = m.id) AS nb_cours,
            (SELECT COUNT(*) FROM inscriptions i WHERE i.module_id = m.id) AS nb_inscrits
     FROM modules m
     ORDER BY m.date_creation DESC"
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<h1>Gestion des modules</h1>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endforeach; ?>

<section class="card">
    <h2>Creer un nouveau module</h2>
    <form method="POST" action="modules.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <label for="titre">Titre du module</label>
        <input type="text" id="titre" name="titre" required
               value="<?= e($_POST['titre'] ?? '') ?>">

        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3"><?= e($_POST['description'] ?? '') ?></textarea>

        <button type="submit">Creer le module</button>
    </form>
</section>

<section class="card">
    <h2>Modules existants</h2>
    <table class="data-table">
        <thead>
            <tr>
                <th>Titre</th>
                <th>Description</th>
                <th>Cours</th>
                <th>Etudiants inscrits</th>
                <th>Cree le</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($modules as $mod): ?>
            <tr>
                <td><a href="module_view.php?id=<?= (int) $mod['id'] ?>"><?= e($mod['titre']) ?></a></td>
                <td><?= e(mb_strimwidth($mod['description'] ?? '', 0, 80, '...')) ?></td>
                <td><?= (int) $mod['nb_cours'] ?></td>
                <td><?= (int) $mod['nb_inscrits'] ?></td>
                <td><?= e(date('d/m/Y', strtotime($mod['date_creation']))) ?></td>
            </tr>
            <?php endforeach; ?>

            <?php if (empty($modules)): ?>
            <tr><td colspan="5">Aucun module cree pour le moment.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
