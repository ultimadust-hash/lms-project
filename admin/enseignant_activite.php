<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = Database::getConnection();

$enseignantId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$enseignantId) {
    redirect('admin/enseignants.php');
}

// --- Profil de l'enseignant ---
$stmt = $pdo->prepare(
    "SELECT u.*, c.domaine_expertise, c.motivation, c.cv_fichier
     FROM users u
     LEFT JOIN candidatures_enseignants c ON c.user_id = u.id
     WHERE u.id = :id AND u.role = 'enseignant'"
);
$stmt->execute(['id' => $enseignantId]);
$enseignant = $stmt->fetch();

if (!$enseignant) {
    set_flash('danger', 'Enseignant introuvable.');
    redirect('admin/enseignants.php');
}

// --- Ses cours, avec module, nb lecons, nb evaluations ---
$coursStmt = $pdo->prepare(
    "SELECT c.*, m.titre AS module_titre,
            (SELECT COUNT(*) FROM lecons l WHERE l.cours_id = c.id) AS nb_lecons,
            (SELECT COUNT(*) FROM evaluations e JOIN lecons l ON l.id = e.lecon_id WHERE l.cours_id = c.id) AS nb_evaluations
     FROM cours c
     JOIN modules m ON m.id = c.module_id
     WHERE c.enseignant_id = :ens_id
     ORDER BY c.date_creation DESC"
);
$coursStmt->execute(['ens_id' => $enseignantId]);
$coursList = $coursStmt->fetchAll();

// --- Statistiques globales ---
$nbCours = count($coursList);
$nbLecons = array_sum(array_column($coursList, 'nb_lecons'));
$nbEvaluations = array_sum(array_column($coursList, 'nb_evaluations'));

$nbEtudiantsStmt = $pdo->prepare(
    "SELECT COUNT(DISTINCT sl.etudiant_id)
     FROM suivi_lecons sl
     JOIN lecons l ON l.id = sl.lecon_id
     JOIN cours c ON c.id = l.cours_id
     WHERE c.enseignant_id = :ens_id"
);
$nbEtudiantsStmt->execute(['ens_id' => $enseignantId]);
$nbEtudiantsActifs = (int) $nbEtudiantsStmt->fetchColumn();

$tauxStmt = $pdo->prepare(
    "SELECT COUNT(*) AS total, SUM(r.reussi) AS reussis
     FROM resultats r
     JOIN evaluations e ON e.id = r.evaluation_id
     JOIN lecons l ON l.id = e.lecon_id
     JOIN cours c ON c.id = l.cours_id
     WHERE c.enseignant_id = :ens_id"
);
$tauxStmt->execute(['ens_id' => $enseignantId]);
$tauxRow = $tauxStmt->fetch();
$totalTentatives = (int) ($tauxRow['total'] ?? 0);
$totalReussis = (int) ($tauxRow['reussis'] ?? 0);
$tauxReussite = $totalTentatives > 0 ? round(($totalReussis / $totalTentatives) * 100) : null;

// --- Dernieres tentatives d'evaluation sur ses cours ---
$resultatsStmt = $pdo->prepare(
    "SELECT r.*, u.nom, u.prenom, ev.titre AS evaluation_titre, c.titre AS cours_titre
     FROM resultats r
     JOIN users u ON u.id = r.etudiant_id
     JOIN evaluations ev ON ev.id = r.evaluation_id
     JOIN lecons l ON l.id = ev.lecon_id
     JOIN cours c ON c.id = l.cours_id
     WHERE c.enseignant_id = :ens_id
     ORDER BY r.date_passage DESC
     LIMIT 15"
);
$resultatsStmt->execute(['ens_id' => $enseignantId]);
$derniersResultats = $resultatsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<p><a class="back-link" href="enseignants.php">&larr; Retour aux enseignants</a></p>

<span class="page-eyebrow">Activite enseignant</span>
<h1><?= e($enseignant['prenom'] . ' ' . $enseignant['nom']) ?></h1>
<p>
    <?= e($enseignant['email']) ?>
    &nbsp;&middot;&nbsp;
    <span class="badge badge-<?= e($enseignant['statut']) ?>"><?= e($enseignant['statut']) ?></span>
    <?php if ($enseignant['domaine_expertise']): ?>
        &nbsp;&middot;&nbsp; Domaine : <?= e($enseignant['domaine_expertise']) ?>
    <?php endif; ?>
</p>

<div class="tile-grid" style="margin:20px 0 28px;">
    <div class="tile" style="cursor:default;">
        <span class="tile-label">Cours crees</span>
        <span class="tile-title"><?= $nbCours ?></span>
    </div>
    <div class="tile" style="cursor:default;">
        <span class="tile-label">Lecons publiees</span>
        <span class="tile-title"><?= $nbLecons ?></span>
    </div>
    <div class="tile" style="cursor:default;">
        <span class="tile-label">Evaluations configurees</span>
        <span class="tile-title"><?= $nbEvaluations ?></span>
    </div>
    <div class="tile" style="cursor:default;">
        <span class="tile-label">Etudiants actifs</span>
        <span class="tile-title"><?= $nbEtudiantsActifs ?></span>
    </div>
    <div class="tile" style="cursor:default;">
        <span class="tile-label">Tentatives d'evaluation</span>
        <span class="tile-title"><?= $totalTentatives ?></span>
    </div>
    <div class="tile" style="cursor:default;">
        <span class="tile-label">Taux de reussite des etudiants</span>
        <span class="tile-title"><?= $tauxReussite !== null ? $tauxReussite . '%' : '—' ?></span>
    </div>
</div>

<h2>Cours publies</h2>
<table class="data-table">
    <thead>
        <tr>
            <th>Cours</th>
            <th>Module</th>
            <th>Lecons</th>
            <th>Evaluations</th>
            <th>Statut</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($coursList as $cours): ?>
        <tr>
            <td><?= e($cours['titre']) ?></td>
            <td><?= e($cours['module_titre']) ?></td>
            <td><?= (int) $cours['nb_lecons'] ?></td>
            <td><?= (int) $cours['nb_evaluations'] ?></td>
            <td><span class="badge badge-<?= e($cours['statut']) ?>"><?= e($cours['statut']) ?></span></td>
            <td><a class="btn btn-sm" href="cours_lecons.php?cours_id=<?= (int) $cours['id'] ?>">Voir les lecons</a></td>
        </tr>
        <?php endforeach; ?>

        <?php if (empty($coursList)): ?>
        <tr><td colspan="6">Cet enseignant n'a encore cree aucun cours.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<h2 style="margin-top:28px;">Dernieres tentatives d'evaluation</h2>
<table class="data-table">
    <thead>
        <tr>
            <th>Etudiant</th>
            <th>Cours</th>
            <th>Evaluation</th>
            <th>Note</th>
            <th>Resultat</th>
            <th>Date</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($derniersResultats as $r): ?>
        <tr>
            <td><?= e($r['prenom'] . ' ' . $r['nom']) ?></td>
            <td><?= e($r['cours_titre']) ?></td>
            <td><?= e($r['evaluation_titre']) ?></td>
            <td><?= number_format((float) $r['note'], 1) ?>%</td>
            <td>
                <?php if ((int) $r['reussi'] === 1): ?>
                    <span class="badge badge-valide">Reussie</span>
                <?php else: ?>
                    <span class="badge badge-rejete">Echouee</span>
                <?php endif; ?>
            </td>
            <td><?= e(date('d/m/Y H:i', strtotime($r['date_passage']))) ?></td>
        </tr>
        <?php endforeach; ?>

        <?php if (empty($derniersResultats)): ?>
        <tr><td colspan="6">Aucune evaluation n'a encore ete passee sur les cours de cet enseignant.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
