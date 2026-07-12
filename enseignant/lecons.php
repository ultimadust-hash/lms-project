<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['enseignant']);

$pdo = Database::getConnection();

$coursId = filter_input(INPUT_GET, 'cours_id', FILTER_VALIDATE_INT);
if (!$coursId) {
    redirect('enseignant/cours.php');
}

// Verifier que le cours appartient bien a l'enseignant connecte
$stmt = $pdo->prepare('SELECT * FROM cours WHERE id = :id AND enseignant_id = :ens_id');
$stmt->execute(['id' => $coursId, 'ens_id' => current_user_id()]);
$cours = $stmt->fetch();

if (!$cours) {
    set_flash('danger', 'Cours introuvable.');
    redirect('enseignant/cours.php');
}

$leconsStmt = $pdo->prepare(
    "SELECT l.*, e.id AS evaluation_id, e.titre AS evaluation_titre
     FROM lecons l
     LEFT JOIN evaluations e ON e.lecon_id = l.id
     WHERE l.cours_id = :cours_id
     ORDER BY l.ordre ASC, l.date_creation ASC"
);
$leconsStmt->execute(['cours_id' => $coursId]);
$lecons = $leconsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<p><a href="cours.php">&larr; Retour a mes cours</a></p>
<h1>Lecons — <?= e($cours['titre']) ?></h1>

<p><a class="btn btn-success" href="lecon_edit.php?cours_id=<?= (int) $coursId ?>">+ Ajouter une lecon</a></p>

<table class="data-table">
    <thead>
        <tr>
            <th>#</th>
            <th>Titre</th>
            <th>Type</th>
            <th>Evaluation</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($lecons as $i => $lecon): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e($lecon['titre']) ?></td>
            <td><?= $lecon['type_contenu'] === 'pdf' ? 'PDF' : 'Video' ?></td>
            <td>
                <?php if ($lecon['evaluation_id']): ?>
                    <span class="badge badge-valide">Configuree</span>
                <?php else: ?>
                    <span class="badge badge-en_attente">Aucune</span>
                <?php endif; ?>
            </td>
            <td>
                <a class="btn btn-sm" href="lecon_view.php?id=<?= (int) $lecon['id'] ?>" target="_blank">Voir</a>
                <a class="btn btn-sm" href="lecon_edit.php?id=<?= (int) $lecon['id'] ?>">Modifier</a>
                <a class="btn btn-sm" href="evaluation_edit.php?lecon_id=<?= (int) $lecon['id'] ?>">
                    <?= $lecon['evaluation_id'] ? "Modifier l'evaluation" : "Ajouter une evaluation" ?>
                </a>
            </td>
        </tr>
        <?php endforeach; ?>

        <?php if (empty($lecons)): ?>
        <tr><td colspan="5">Aucune lecon n'a encore ete ajoutee a ce cours.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
