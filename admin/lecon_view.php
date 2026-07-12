<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = Database::getConnection();

$leconId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$leconId) {
    redirect('admin/modules.php');
}

$stmt = $pdo->prepare(
    'SELECT l.*, c.id AS cours_id, c.titre AS cours_titre,
            u.nom AS enseignant_nom, u.prenom AS enseignant_prenom
     FROM lecons l
     JOIN cours c ON c.id = l.cours_id
     JOIN users u ON u.id = c.enseignant_id
     WHERE l.id = :id'
);
$stmt->execute(['id' => $leconId]);
$lecon = $stmt->fetch();

if (!$lecon) {
    set_flash('danger', 'Lecon introuvable.');
    redirect('admin/modules.php');
}

// Evaluation associee, avec le detail des questions/reponses (lecture seule)
$evalStmt = $pdo->prepare('SELECT * FROM evaluations WHERE lecon_id = :lid');
$evalStmt->execute(['lid' => $leconId]);
$evaluation = $evalStmt->fetch();

$questions = [];
if ($evaluation) {
    $qStmt = $pdo->prepare('SELECT * FROM questions WHERE evaluation_id = :eval_id ORDER BY ordre ASC, id ASC');
    $qStmt->execute(['eval_id' => $evaluation['id']]);
    $questions = $qStmt->fetchAll();

    foreach ($questions as &$q) {
        $rStmt = $pdo->prepare('SELECT * FROM reponses WHERE question_id = :q_id ORDER BY ordre ASC, id ASC');
        $rStmt->execute(['q_id' => $q['id']]);
        $q['reponses'] = $rStmt->fetchAll();
    }
    unset($q);
}

// Determiner l'URL du support, comme dans les autres vues
$embedUrl = null;

if ($lecon['source_type'] === 'lien') {
    $fileUrl = $lecon['chemin_fichier'];
    if ($lecon['type_contenu'] === 'video') {
        $embedUrl = convert_to_embed_url($fileUrl);
    }
} else {
    $fileUrl = $lecon['type_contenu'] === 'pdf'
        ? UPLOAD_PDF_URL . $lecon['chemin_fichier']
        : UPLOAD_VIDEO_URL . $lecon['chemin_fichier'];
}

require_once __DIR__ . '/../includes/header.php';
?>

<p><a class="back-link" href="cours_lecons.php?cours_id=<?= (int) $lecon['cours_id'] ?>">&larr; Retour aux lecons</a></p>

<span class="page-eyebrow">Supervision — <?= e($lecon['enseignant_prenom'] . ' ' . $lecon['enseignant_nom']) ?></span>
<h1><?= e($lecon['titre']) ?></h1>
<p><?= nl2br(e($lecon['description'])) ?></p>

<div class="alert alert-info">Vue en lecture seule : vous consultez le contenu publie par l'enseignant.</div>

<div class="card">
    <?php if ($lecon['type_contenu'] === 'pdf'): ?>
        <iframe src="<?= e($fileUrl) ?>" width="100%" height="600" style="border:1px solid #ddd;"></iframe>

    <?php elseif ($embedUrl): ?>
        <div style="position:relative; padding-bottom:56.25%; height:0; overflow:hidden;">
            <iframe src="<?= e($embedUrl) ?>" style="position:absolute; top:0; left:0; width:100%; height:100%; border:0;"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen></iframe>
        </div>

    <?php else: ?>
        <video width="100%" height="450" controls>
            <source src="<?= e($fileUrl) ?>" type="video/mp4">
            Votre navigateur ne supporte pas la lecture video.
        </video>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Evaluation associee</h2>
    <?php if (!$evaluation): ?>
        <p><em>Aucune evaluation n'est configuree pour cette lecon.</em></p>
    <?php else: ?>
        <p><?= e($evaluation['titre']) ?> — seuil de reussite : <strong><?= e($evaluation['note_min_reussite']) ?>%</strong></p>

        <?php foreach ($questions as $i => $q): ?>
            <div class="question-block">
                <p><strong>Question <?= $i + 1 ?>.</strong> <?= e($q['enonce']) ?></p>
                <?php foreach ($q['reponses'] as $r): ?>
                    <label style="display:block; font-weight:400; margin-top:4px;">
                        <?= $r['est_correcte'] ? '✓' : '&nbsp;&nbsp;' ?>
                        <?= e($r['texte']) ?>
                        <?php if ($r['est_correcte']): ?>
                            <span class="badge badge-valide" style="margin-left:6px;">Correcte</span>
                        <?php endif; ?>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
