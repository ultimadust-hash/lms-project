<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['enseignant']);

$pdo = Database::getConnection();

$leconId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$leconId) {
    redirect('enseignant/cours.php');
}

// Verifier que la lecon appartient bien a un cours de l'enseignant connecte
$stmt = $pdo->prepare(
    'SELECT l.*, c.id AS cours_id, c.titre AS cours_titre
     FROM lecons l
     JOIN cours c ON c.id = l.cours_id
     WHERE l.id = :id AND c.enseignant_id = :ens_id'
);
$stmt->execute(['id' => $leconId, 'ens_id' => current_user_id()]);
$lecon = $stmt->fetch();

if (!$lecon) {
    set_flash('danger', 'Lecon introuvable.');
    redirect('enseignant/cours.php');
}

// Evaluation associee (s'il y en a une)
$evalStmt = $pdo->prepare('SELECT * FROM evaluations WHERE lecon_id = :lid');
$evalStmt->execute(['lid' => $leconId]);
$evaluation = $evalStmt->fetch();

// Determiner l'URL du support, comme cote etudiant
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

<p><a class="back-link" href="lecons.php?cours_id=<?= (int) $lecon['cours_id'] ?>">&larr; Retour aux lecons</a></p>

<span class="page-eyebrow">Apercu enseignant</span>
<h1><?= e($lecon['titre']) ?></h1>
<p><?= nl2br(e($lecon['description'])) ?></p>

<div class="alert alert-info">
    Vous visualisez cette lecon telle qu'elle apparaitra pour un etudiant.
    Aucune progression n'est enregistree ici.
</div>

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

<?php if ($evaluation): ?>
<div class="card">
    <h2>Evaluation associee</h2>
    <p><?= e($evaluation['titre']) ?> — seuil de reussite : <strong><?= e($evaluation['note_min_reussite']) ?>%</strong></p>
    <p><a class="btn btn-sm" href="evaluation_edit.php?lecon_id=<?= (int) $leconId ?>">Voir / modifier les questions</a></p>
</div>
<?php else: ?>
<div class="card">
    <h2>Evaluation associee</h2>
    <p><em>Aucune evaluation n'est configuree pour cette lecon.</em></p>
    <p><a class="btn btn-sm" href="evaluation_edit.php?lecon_id=<?= (int) $leconId ?>">Ajouter une evaluation</a></p>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
