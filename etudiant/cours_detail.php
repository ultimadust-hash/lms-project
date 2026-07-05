<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['etudiant']);

$pdo = Database::getConnection();
$etudiantId = current_user_id();

$coursId = filter_input(INPUT_GET, 'cours_id', FILTER_VALIDATE_INT);
if (!$coursId) {
    redirect('etudiant/modules.php');
}

$coursStmt = $pdo->prepare(
    "SELECT c.* FROM cours c WHERE c.id = :id AND c.statut = 'publie'"
);
$coursStmt->execute(['id' => $coursId]);
$cours = $coursStmt->fetch();

if (!$cours) {
    set_flash('danger', 'Cours introuvable.');
    redirect('etudiant/modules.php');
}

// Verifier l'inscription au module parent
$check = $pdo->prepare('SELECT id FROM inscriptions WHERE etudiant_id = :eid AND module_id = :mid');
$check->execute(['eid' => $etudiantId, 'mid' => $cours['module_id']]);
if (!$check->fetch()) {
    set_flash('warning', "Vous devez d'abord vous inscrire au module correspondant.");
    redirect('etudiant/modules.php');
}

$leconsStmt = $pdo->prepare(
    "SELECT l.*, e.id AS evaluation_id, e.note_min_reussite,
            sl.statut AS suivi_statut,
            (SELECT MAX(r.reussi) FROM resultats r WHERE r.evaluation_id = e.id AND r.etudiant_id = :eid1) AS eval_reussie
     FROM lecons l
     LEFT JOIN evaluations e ON e.lecon_id = l.id
     LEFT JOIN suivi_lecons sl ON sl.lecon_id = l.id AND sl.etudiant_id = :eid2
     WHERE l.cours_id = :cours_id
     ORDER BY l.ordre ASC, l.date_creation ASC"
);
$leconsStmt->execute(['eid1' => $etudiantId, 'eid2' => $etudiantId, 'cours_id' => $coursId]);
$lecons = $leconsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<p><a href="cours.php?module_id=<?= (int) $cours['module_id'] ?>">&larr; Retour au module</a></p>
<h1><?= e($cours['titre']) ?></h1>
<p><?= nl2br(e($cours['description'])) ?></p>

<table class="data-table">
    <thead>
        <tr>
            <th>#</th>
            <th>Lecon</th>
            <th>Type</th>
            <th>Statut</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($lecons as $i => $lecon):
            $lectureOk = $lecon['suivi_statut'] === 'termine';
            $hasEval = !empty($lecon['evaluation_id']);
            $evalOk = (int) ($lecon['eval_reussie'] ?? 0) === 1;

            if (!$lectureOk) {
                $statutLabel = 'A commencer'; $badgeClass = 'en_attente';
            } elseif ($hasEval && !$evalOk) {
                $statutLabel = 'Evaluation a faire'; $badgeClass = 'en_attente';
            } else {
                $statutLabel = 'Validee'; $badgeClass = 'valide';
            }
        ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e($lecon['titre']) ?></td>
            <td><?= $lecon['type_contenu'] === 'pdf' ? 'PDF' : 'Video' ?></td>
            <td><span class="badge badge-<?= $badgeClass ?>"><?= $statutLabel ?></span></td>
            <td>
                <a class="btn btn-sm" href="lecon.php?id=<?= (int) $lecon['id'] ?>">
                    <?= $lectureOk ? 'Revoir' : 'Commencer' ?>
                </a>
            </td>
        </tr>
        <?php endforeach; ?>

        <?php if (empty($lecons)): ?>
        <tr><td colspan="5">Aucune lecon disponible dans ce cours.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
