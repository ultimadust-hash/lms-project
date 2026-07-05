<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['enseignant']);

$pdo = Database::getConnection();

$stmt = $pdo->prepare(
    "SELECT c.*, m.titre AS module_titre,
            (SELECT COUNT(*) FROM lecons l WHERE l.cours_id = c.id) AS nb_lecons
     FROM cours c
     JOIN modules m ON m.id = c.module_id
     WHERE c.enseignant_id = :enseignant_id
     ORDER BY c.date_creation DESC"
);
$stmt->execute(['enseignant_id' => current_user_id()]);
$coursList = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<h1>Mes cours</h1>

<p><a class="btn btn-success" href="cours_edit.php">+ Creer un nouveau cours</a></p>

<table class="data-table">
    <thead>
        <tr>
            <th>Titre</th>
            <th>Module</th>
            <th>Lecons</th>
            <th>Statut</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($coursList as $cours): ?>
        <tr>
            <td><?= e($cours['titre']) ?></td>
            <td><?= e($cours['module_titre']) ?></td>
            <td><?= (int) $cours['nb_lecons'] ?></td>
            <td><span class="badge badge-<?= e($cours['statut']) ?>"><?= e($cours['statut']) ?></span></td>
            <td>
                <a class="btn btn-sm" href="lecons.php?cours_id=<?= (int) $cours['id'] ?>">Lecons</a>
                <a class="btn btn-sm" href="cours_edit.php?id=<?= (int) $cours['id'] ?>">Modifier</a>
            </td>
        </tr>
        <?php endforeach; ?>

        <?php if (empty($coursList)): ?>
        <tr><td colspan="5">Vous n'avez pas encore cree de cours.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
