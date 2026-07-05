<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['etudiant']);

$pdo = Database::getConnection();
$etudiantId = current_user_id();

$moduleId = filter_input(INPUT_GET, 'module_id', FILTER_VALIDATE_INT);
if (!$moduleId) {
    redirect('etudiant/modules.php');
}

// Verifier l'inscription
$stmt = $pdo->prepare('SELECT * FROM inscriptions WHERE etudiant_id = :eid AND module_id = :mid');
$stmt->execute(['eid' => $etudiantId, 'mid' => $moduleId]);
if (!$stmt->fetch()) {
    set_flash('warning', "Vous devez d'abord vous inscrire a ce module.");
    redirect('etudiant/modules.php');
}

$moduleStmt = $pdo->prepare('SELECT * FROM modules WHERE id = :id');
$moduleStmt->execute(['id' => $moduleId]);
$module = $moduleStmt->fetch();

$coursStmt = $pdo->prepare(
    "SELECT c.*, (SELECT COUNT(*) FROM lecons l WHERE l.cours_id = c.id) AS nb_lecons
     FROM cours c
     WHERE c.module_id = :module_id AND c.statut = 'publie'
     ORDER BY c.ordre ASC, c.date_creation ASC"
);
$coursStmt->execute(['module_id' => $moduleId]);
$coursList = $coursStmt->fetchAll();

// Progression module (moyenne des cours), via la vue SQL
$progressionModule = get_progression_module($pdo, $etudiantId, $moduleId);

require_once __DIR__ . '/../includes/header.php';
?>

<p><a href="modules.php">&larr; Retour aux modules</a></p>
<h1><?= e($module['titre']) ?></h1>
<p><?= nl2br(e($module['description'])) ?></p>

<div class="card">
    <strong>Progression globale du module : <?= number_format($progressionModule, 0) ?>%</strong>
    <div class="progress-bar-track">
        <div class="progress-bar-fill" style="width: <?= number_format($progressionModule, 0) ?>%;">
            <?= number_format($progressionModule, 0) ?>%
        </div>
    </div>
    <?php if ($progressionModule >= 100): ?>
        <p style="margin-top:10px;">
            <a class="btn btn-success" href="certificats.php">Felicitations ! Voir votre certificat</a>
        </p>
    <?php endif; ?>
</div>

<h2>Cours du module</h2>

<table class="data-table">
    <thead>
        <tr>
            <th>Cours</th>
            <th>Lecons</th>
            <th>Progression</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($coursList as $cours):
            $prog = get_progression_cours($pdo, $etudiantId, (int) $cours['id']);
        ?>
        <tr>
            <td><?= e($cours['titre']) ?></td>
            <td><?= (int) $cours['nb_lecons'] ?></td>
            <td>
                <div class="progress-bar-track" style="max-width:150px;">
                    <div class="progress-bar-fill" style="width: <?= number_format($prog, 0) ?>%;"></div>
                </div>
                <?= number_format($prog, 0) ?>%
            </td>
            <td><a class="btn btn-sm" href="cours_detail.php?cours_id=<?= (int) $cours['id'] ?>">Ouvrir</a></td>
        </tr>
        <?php endforeach; ?>

        <?php if (empty($coursList)): ?>
        <tr><td colspan="4">Aucun cours publie dans ce module pour le moment.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
