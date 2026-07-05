<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['etudiant']);

$pdo = Database::getConnection();
$etudiantId = current_user_id();

$leconId = filter_input(INPUT_GET, 'lecon_id', FILTER_VALIDATE_INT);
if (!$leconId) {
    redirect('etudiant/modules.php');
}

$stmt = $pdo->prepare(
    "SELECT l.*, c.id AS cours_id, c.module_id, e.id AS evaluation_id, e.titre AS evaluation_titre,
            e.note_min_reussite, e.tentatives_max
     FROM lecons l
     JOIN cours c ON c.id = l.cours_id
     JOIN evaluations e ON e.lecon_id = l.id
     WHERE l.id = :lid"
);
$stmt->execute(['lid' => $leconId]);
$lecon = $stmt->fetch();

if (!$lecon) {
    set_flash('danger', "Aucune evaluation n'est associee a cette lecon.");
    redirect('etudiant/modules.php');
}

// Verifier l'inscription
$check = $pdo->prepare('SELECT id FROM inscriptions WHERE etudiant_id = :eid AND module_id = :mid');
$check->execute(['eid' => $etudiantId, 'mid' => $lecon['module_id']]);
if (!$check->fetch()) {
    set_flash('warning', "Vous devez d'abord vous inscrire au module correspondant.");
    redirect('etudiant/modules.php');
}

// Verifier que la lecon a bien ete "terminee" avant de pouvoir passer l'evaluation
$suiviStmt = $pdo->prepare("SELECT statut FROM suivi_lecons WHERE etudiant_id = :eid AND lecon_id = :lid");
$suiviStmt->execute(['eid' => $etudiantId, 'lid' => $leconId]);
$suivi = $suiviStmt->fetch();

if (!$suivi || $suivi['statut'] !== 'termine') {
    set_flash('warning', "Terminez d'abord la lecture de la lecon.");
    redirect('etudiant/lecon.php?id=' . $leconId);
}

// Nombre de tentatives deja effectuees
$nbTentativesStmt = $pdo->prepare('SELECT COUNT(*) FROM resultats WHERE etudiant_id = :eid AND evaluation_id = :evid');
$nbTentativesStmt->execute(['eid' => $etudiantId, 'evid' => $lecon['evaluation_id']]);
$nbTentatives = (int) $nbTentativesStmt->fetchColumn();

$tentativesEpuisees = $lecon['tentatives_max'] !== null && $nbTentatives >= (int) $lecon['tentatives_max'];

// Dernier resultat (pour affichage si deja reussi)
$dernierResultatStmt = $pdo->prepare(
    'SELECT * FROM resultats WHERE etudiant_id = :eid AND evaluation_id = :evid ORDER BY date_passage DESC LIMIT 1'
);
$dernierResultatStmt->execute(['eid' => $etudiantId, 'evid' => $lecon['evaluation_id']]);
$dernierResultat = $dernierResultatStmt->fetch();

// Questions + reponses (SANS reveler quelle reponse est correcte)
$qStmt = $pdo->prepare('SELECT id, enonce, type FROM questions WHERE evaluation_id = :evid ORDER BY ordre ASC, id ASC');
$qStmt->execute(['evid' => $lecon['evaluation_id']]);
$questions = $qStmt->fetchAll();

foreach ($questions as &$q) {
    $rStmt = $pdo->prepare('SELECT id, texte FROM reponses WHERE question_id = :qid ORDER BY ordre ASC, id ASC');
    $rStmt->execute(['qid' => $q['id']]);
    $q['reponses'] = $rStmt->fetchAll();
}
unset($q);

require_once __DIR__ . '/../includes/header.php';
?>

<p><a href="lecon.php?id=<?= (int) $leconId ?>">&larr; Retour a la lecon</a></p>
<h1><?= e($lecon['evaluation_titre']) ?></h1>
<p>Note minimale pour reussir : <strong><?= e($lecon['note_min_reussite']) ?>%</strong></p>

<?php if ($dernierResultat): ?>
    <div class="alert alert-<?= $dernierResultat['reussi'] ? 'success' : 'warning' ?>">
        Derniere tentative : <?= number_format($dernierResultat['note'], 1) ?>%
        — <?= $dernierResultat['reussi'] ? 'Reussie' : 'Non reussie' ?>
    </div>
<?php endif; ?>

<?php if ($tentativesEpuisees): ?>
    <div class="alert alert-danger">Vous avez atteint le nombre maximum de tentatives autorisees.</div>
<?php else: ?>

<div class="card" id="quiz-container">
    <?php foreach ($questions as $i => $q): ?>
        <div class="question-block" data-question-id="<?= (int) $q['id'] ?>">
            <p><strong>Question <?= $i + 1 ?>.</strong> <?= e($q['enonce']) ?>
                <?php if ($q['type'] === 'choix_multiple'): ?><em>(plusieurs reponses possibles)</em><?php endif; ?>
            </p>
            <?php foreach ($q['reponses'] as $r): ?>
                <label style="display:block; font-weight:400; margin-top:4px;">
                    <input type="<?= $q['type'] === 'choix_multiple' ? 'checkbox' : 'radio' ?>"
                           name="reponse_q<?= (int) $q['id'] ?>"
                           value="<?= (int) $r['id'] ?>">
                    <?= e($r['texte']) ?>
                </label>
            <?php endforeach; ?>
        </div>
        <hr>
    <?php endforeach; ?>

    <button id="btn-soumettre" class="btn btn-success">Soumettre mes reponses</button>
</div>

<div id="resultat-container"></div>

<script>
document.getElementById('btn-soumettre').addEventListener('click', async () => {
    const reponses = [];

    document.querySelectorAll('.question-block').forEach(block => {
        const questionId = block.dataset.questionId;
        const checked = block.querySelectorAll('input:checked');
        checked.forEach(input => {
            reponses.push({ question_id: questionId, reponse_id: input.value });
        });
    });

    const btn = document.getElementById('btn-soumettre');
    btn.disabled = true;

    try {
        const data = await ajaxPost('soumettre_evaluation.php', {
            evaluation_id: <?= (int) $lecon['evaluation_id'] ?>,
            reponses: reponses
        });

        document.getElementById('quiz-container').style.display = 'none';
        document.getElementById('resultat-container').innerHTML = `
            <div class="card">
                <h2>Resultat</h2>
                <p style="font-size:24px;"><strong>${data.note}%</strong></p>
                <div class="alert alert-${data.reussi ? 'success' : 'warning'}">
                    ${data.reussi ? 'Felicitations, vous avez reussi cette evaluation !' : "Vous n'avez pas atteint le seuil de reussite."}
                </div>
                <a class="btn" href="cours_detail.php?cours_id=<?= (int) $lecon['cours_id'] ?>">Retour au cours</a>
            </div>`;
    } catch (err) {
        showAlert('danger', err.message);
        btn.disabled = false;
    }
});
</script>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
