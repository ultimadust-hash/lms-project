<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = Database::getConnection();

$coursId = filter_input(INPUT_GET, 'cours_id', FILTER_VALIDATE_INT);
if (!$coursId) {
    redirect('admin/modules.php');
}

$stmt = $pdo->prepare(
    "SELECT c.*, m.id AS module_id, m.titre AS module_titre,
            u.nom AS enseignant_nom, u.prenom AS enseignant_prenom
     FROM cours c
     JOIN modules m ON m.id = c.module_id
     JOIN users u ON u.id = c.enseignant_id
     WHERE c.id = :id"
);
$stmt->execute(['id' => $coursId]);
$cours = $stmt->fetch();

if (!$cours) {
    set_flash('danger', 'Cours introuvable.');
    redirect('admin/modules.php');
}

$leconsStmt = $pdo->prepare(
    "SELECT l.*, e.id AS evaluation_id
     FROM lecons l
     LEFT JOIN evaluations e ON e.lecon_id = l.id
     WHERE l.cours_id = :cours_id
     ORDER BY l.ordre ASC, l.date_creation ASC"
);
$leconsStmt->execute(['cours_id' => $coursId]);
$lecons = $leconsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<p><a class="back-link" href="module_view.php?id=<?= (int) $cours['module_id'] ?>">&larr; Retour a <?= e($cours['module_titre']) ?></a></p>

<span class="page-eyebrow">Supervision</span>
<h1><?= e($cours['titre']) ?></h1>
<p>
    Enseignant : <strong><?= e($cours['enseignant_prenom'] . ' ' . $cours['enseignant_nom']) ?></strong>
    &nbsp;&middot;&nbsp;
    Statut : <span class="badge badge-<?= e($cours['statut']) ?>"><?= e($cours['statut']) ?></span>
</p>
<p><?= nl2br(e($cours['description'])) ?></p>

<table class="data-table">
    <thead>
        <tr>
            <th>#</th>
            <th>Titre</th>
            <th>Type</th>
            <th>Source</th>
            <th>Evaluation</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($lecons as $i => $lecon): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e($lecon['titre']) ?></td>
            <td><?= $lecon['type_contenu'] === 'pdf' ? 'PDF' : 'Video' ?></td>
            <td><?= $lecon['source_type'] === 'lien' ? 'Lien externe' : 'Fichier uploade' ?></td>
            <td>
                <?php if ($lecon['evaluation_id']): ?>
                    <span class="badge badge-valide">Configuree</span>
                <?php else: ?>
                    <span class="badge badge-en_attente">Aucune</span>
                <?php endif; ?>
            </td>
            <td><a class="btn btn-sm" href="lecon_view.php?id=<?= (int) $lecon['id'] ?>" target="_blank">Voir</a></td>
        </tr>
        <?php endforeach; ?>

        <?php if (empty($lecons)): ?>
        <tr><td colspan="6">Aucune lecon n'a encore ete ajoutee a ce cours.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
