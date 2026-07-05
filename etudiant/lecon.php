<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['etudiant']);

$pdo = Database::getConnection();
$etudiantId = current_user_id();

$leconId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$leconId) {
    redirect('etudiant/modules.php');
}

$stmt = $pdo->prepare(
    "SELECT l.*, c.id AS cours_id, c.module_id, c.statut AS cours_statut
     FROM lecons l
     JOIN cours c ON c.id = l.cours_id
     WHERE l.id = :id"
);
$stmt->execute(['id' => $leconId]);
$lecon = $stmt->fetch();

if (!$lecon || $lecon['cours_statut'] !== 'publie') {
    set_flash('danger', 'Lecon introuvable.');
    redirect('etudiant/modules.php');
}

// Verifier l'inscription
$check = $pdo->prepare('SELECT id FROM inscriptions WHERE etudiant_id = :eid AND module_id = :mid');
$check->execute(['eid' => $etudiantId, 'mid' => $lecon['module_id']]);
if (!$check->fetch()) {
    set_flash('warning', "Vous devez d'abord vous inscrire au module correspondant.");
    redirect('etudiant/modules.php');
}

// Initialiser (ou recuperer) le suivi de cette lecon
$suiviStmt = $pdo->prepare('SELECT * FROM suivi_lecons WHERE etudiant_id = :eid AND lecon_id = :lid');
$suiviStmt->execute(['eid' => $etudiantId, 'lid' => $leconId]);
$suivi = $suiviStmt->fetch();

if (!$suivi) {
    $pdo->prepare(
        "INSERT INTO suivi_lecons (etudiant_id, lecon_id, statut, date_debut) VALUES (:eid, :lid, 'en_cours', NOW())"
    )->execute(['eid' => $etudiantId, 'lid' => $leconId]);
    $suivi = ['statut' => 'en_cours'];
}

// Evaluation associee (s'il y en a une)
$evalStmt = $pdo->prepare('SELECT * FROM evaluations WHERE lecon_id = :lid');
$evalStmt->execute(['lid' => $leconId]);
$evaluation = $evalStmt->fetch();

$fileUrl = $lecon['type_contenu'] === 'pdf'
    ? UPLOAD_PDF_URL . $lecon['chemin_fichier']
    : UPLOAD_VIDEO_URL . $lecon['chemin_fichier'];

require_once __DIR__ . '/../includes/header.php';
?>

<p><a href="cours_detail.php?cours_id=<?= (int) $lecon['cours_id'] ?>">&larr; Retour au cours</a></p>
<h1><?= e($lecon['titre']) ?></h1>
<p><?= nl2br(e($lecon['description'])) ?></p>

<div class="card">
    <?php if ($lecon['type_contenu'] === 'pdf'): ?>
        <iframe src="<?= e($fileUrl) ?>" width="100%" height="600" style="border:1px solid #ddd;"></iframe>
        <p style="margin-top:14px;">
            <button id="btn-marquer-termine" class="btn btn-success" <?= $suivi['statut'] === 'termine' ? 'disabled' : '' ?>>
                <?= $suivi['statut'] === 'termine' ? 'Lecon terminee' : "J'ai termine la lecture" ?>
            </button>
        </p>
    <?php else: ?>
        <video id="video-player" width="100%" height="450" controls <?= $suivi['statut'] === 'termine' ? '' : '' ?>>
            <source src="<?= e($fileUrl) ?>" type="video/mp4">
            Votre navigateur ne supporte pas la lecture video.
        </video>
        <p id="video-status" style="margin-top:14px;">
            <?= $suivi['statut'] === 'termine'
                ? '<span class="badge badge-valide">Video terminee</span>'
                : 'Regardez la video jusqu\'a la fin pour valider cette lecon.' ?>
        </p>
    <?php endif; ?>
</div>

<div id="section-evaluation">
    <?php if ($evaluation): ?>
        <div class="card">
            <h2>Evaluation associee</h2>
            <?php if ($suivi['statut'] === 'termine'): ?>
                <p><a class="btn btn-success" href="evaluation.php?lecon_id=<?= (int) $leconId ?>">Passer l'evaluation</a></p>
            <?php else: ?>
                <p><em>Terminez d'abord la lecture de la lecon pour acceder a l'evaluation.</em></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
async function marquerTermine() {
    try {
        const data = await ajaxPost('marquer_lecon_terminee.php', { lecon_id: <?= (int) $leconId ?> });
        showAlert('success', data.message);

        <?php if ($evaluation): ?>
            document.getElementById('section-evaluation').innerHTML = `
                <div class="card">
                    <h2>Evaluation associee</h2>
                    <p><a class="btn btn-success" href="evaluation.php?lecon_id=<?= (int) $leconId ?>">Passer l'evaluation</a></p>
                </div>`;
        <?php endif; ?>
    } catch (err) {
        showAlert('danger', err.message);
    }
}

<?php if ($lecon['type_contenu'] === 'pdf'): ?>
document.getElementById('btn-marquer-termine')?.addEventListener('click', (e) => {
    e.target.disabled = true;
    e.target.textContent = 'Lecon terminee';
    marquerTermine();
});
<?php else: ?>
const videoEl = document.getElementById('video-player');
let dejaMarque = <?= $suivi['statut'] === 'termine' ? 'true' : 'false' ?>;

videoEl?.addEventListener('ended', () => {
    if (!dejaMarque) {
        dejaMarque = true;
        document.getElementById('video-status').innerHTML = '<span class="badge badge-valide">Video terminee</span>';
        marquerTermine();
    }
});
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
