<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['etudiant']);

$pdo = Database::getConnection();
$etudiantId = current_user_id();

$modulesStmt = $pdo->prepare(
    "SELECT m.id, m.titre
     FROM modules m
     JOIN inscriptions i ON i.module_id = m.id
     WHERE i.etudiant_id = :eid
     ORDER BY i.date_inscription DESC"
);
$modulesStmt->execute(['eid' => $etudiantId]);
$modules = $modulesStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<h1>Ma progression</h1>

<?php if (empty($modules)): ?>
    <p>Vous n'etes inscrit a aucun module pour le moment. <a href="modules.php">Parcourir les modules</a></p>
<?php endif; ?>

<?php foreach ($modules as $mod):
    $progModule = get_progression_module($pdo, $etudiantId, (int) $mod['id']);

    $coursStmt = $pdo->prepare(
        "SELECT id, titre FROM cours WHERE module_id = :mid AND statut = 'publie' ORDER BY ordre ASC"
    );
    $coursStmt->execute(['mid' => $mod['id']]);
    $coursList = $coursStmt->fetchAll();
?>
<div class="card">
    <h2><?= e($mod['titre']) ?></h2>
    <div class="progress-bar-track">
        <div class="progress-bar-fill" style="width: <?= number_format($progModule, 0) ?>%;">
            <?= number_format($progModule, 0) ?>%
        </div>
    </div>

    <table class="data-table" style="margin-top:14px;">
        <thead><tr><th>Cours</th><th>Progression</th></tr></thead>
        <tbody>
            <?php foreach ($coursList as $cours):
                $progCours = get_progression_cours($pdo, $etudiantId, (int) $cours['id']);
            ?>
            <tr>
                <td><?= e($cours['titre']) ?></td>
                <td>
                    <div class="progress-bar-track" style="max-width:200px;">
                        <div class="progress-bar-fill" style="width: <?= number_format($progCours, 0) ?>%;"></div>
                    </div>
                    <?= number_format($progCours, 0) ?>%
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($progModule >= 100): ?>
        <p style="margin-top:12px;"><a class="btn btn-success" href="certificats.php">Voir mon certificat</a></p>
    <?php endif; ?>
</div>
<?php endforeach; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
