<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = Database::getConnection();

$moduleId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$moduleId) {
    redirect('admin/modules.php');
}

$stmt = $pdo->prepare('SELECT * FROM modules WHERE id = :id');
$stmt->execute(['id' => $moduleId]);
$module = $stmt->fetch();

if (!$module) {
    set_flash('danger', 'Module introuvable.');
    redirect('admin/modules.php');
}

$coursStmt = $pdo->prepare(
    "SELECT c.*, u.nom AS enseignant_nom, u.prenom AS enseignant_prenom,
            (SELECT COUNT(*) FROM lecons l WHERE l.cours_id = c.id) AS nb_lecons
     FROM cours c
     JOIN users u ON u.id = c.enseignant_id
     WHERE c.module_id = :module_id
     ORDER BY c.ordre ASC, c.date_creation ASC"
);
$coursStmt->execute(['module_id' => $moduleId]);
$coursList = $coursStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<p><a href="modules.php">&larr; Retour aux modules</a></p>

<h1><?= e($module['titre']) ?></h1>
<p><?= nl2br(e($module['description'])) ?></p>

<h2>Cours de ce module</h2>

<table class="data-table">
    <thead>
        <tr>
            <th>Titre du cours</th>
            <th>Enseignant</th>
            <th>Lecons</th>
            <th>Statut</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($coursList as $cours): ?>
        <tr>
            <td><?= e($cours['titre']) ?></td>
            <td><?= e($cours['enseignant_prenom'] . ' ' . $cours['enseignant_nom']) ?></td>
            <td><?= (int) $cours['nb_lecons'] ?></td>
            <td><span class="badge badge-<?= e($cours['statut']) ?>"><?= e($cours['statut']) ?></span></td>
            <td><a class="btn btn-sm" href="cours_lecons.php?cours_id=<?= (int) $cours['id'] ?>">Voir les lecons</a></td>
        </tr>
        <?php endforeach; ?>

        <?php if (empty($coursList)): ?>
        <tr><td colspan="5">Aucun cours n'a encore ete ajoute a ce module.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
