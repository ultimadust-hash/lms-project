<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['enseignant']);

$pdo = Database::getConnection();
$errors = [];

$leconId = filter_input(INPUT_GET, 'lecon_id', FILTER_VALIDATE_INT);
if (!$leconId) {
    redirect('enseignant/cours.php');
}

// Verifier que la lecon appartient bien a l'enseignant connecte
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

// --- Charger l'evaluation existante (si elle existe) avec ses questions/reponses ---
$evalStmt = $pdo->prepare('SELECT * FROM evaluations WHERE lecon_id = :lecon_id');
$evalStmt->execute(['lecon_id' => $leconId]);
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

// --- Traitement du formulaire ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expiree, veuillez reessayer.';
    } else {
        $titre           = trim($_POST['titre'] ?? '');
        $noteMin         = filter_input(INPUT_POST, 'note_min_reussite', FILTER_VALIDATE_FLOAT);
        $tentativesMax   = trim($_POST['tentatives_max'] ?? '');
        $postedQuestions = $_POST['questions'] ?? [];

        if ($titre === '') {
            $errors[] = "Le titre de l'evaluation est obligatoire.";
        }
        if ($noteMin === false || $noteMin === null || $noteMin < 0 || $noteMin > 100) {
            $errors[] = 'La note minimale de reussite doit etre comprise entre 0 et 100.';
        }
        if (empty($postedQuestions)) {
            $errors[] = 'Ajoutez au moins une question.';
        }

        // Validation de chaque question : un enonce + au moins 2 reponses + au moins 1 correcte
        foreach ($postedQuestions as $q) {
            if (trim($q['enonce'] ?? '') === '') {
                $errors[] = 'Chaque question doit avoir un enonce.';
                break;
            }
            $reps = $q['reponses'] ?? [];
            if (count($reps) < 2) {
                $errors[] = 'Chaque question doit avoir au moins 2 reponses possibles.';
                break;
            }
            $hasCorrect = false;
            foreach ($reps as $r) {
                if (!empty($r['correcte'])) { $hasCorrect = true; }
                if (trim($r['texte'] ?? '') === '') {
                    $errors[] = 'Chaque reponse doit avoir un texte.';
                    break 2;
                }
            }
            if (!$hasCorrect) {
                $errors[] = 'Chaque question doit avoir au moins une reponse correcte.';
                break;
            }
        }

        if (empty($errors)) {
            $pdo->beginTransaction();
            try {
                if ($evaluation) {
                    $upd = $pdo->prepare(
                        'UPDATE evaluations SET titre = :titre, note_min_reussite = :note_min,
                         tentatives_max = :tentatives_max WHERE id = :id'
                    );
                    $upd->execute([
                        'titre'          => $titre,
                        'note_min'       => $noteMin,
                        'tentatives_max' => $tentativesMax !== '' ? (int) $tentativesMax : null,
                        'id'             => $evaluation['id'],
                    ]);
                    $evaluationId = $evaluation['id'];

                    // On repart de zero pour les questions/reponses (plus simple et fiable)
                    $pdo->prepare('DELETE FROM questions WHERE evaluation_id = :id')
                        ->execute(['id' => $evaluationId]);
                } else {
                    $ins = $pdo->prepare(
                        'INSERT INTO evaluations (lecon_id, titre, note_min_reussite, tentatives_max)
                         VALUES (:lecon_id, :titre, :note_min, :tentatives_max)'
                    );
                    $ins->execute([
                        'lecon_id'       => $leconId,
                        'titre'          => $titre,
                        'note_min'       => $noteMin,
                        'tentatives_max' => $tentativesMax !== '' ? (int) $tentativesMax : null,
                    ]);
                    $evaluationId = (int) $pdo->lastInsertId();
                }

                $qOrdre = 0;
                foreach ($postedQuestions as $q) {
                    $qIns = $pdo->prepare(
                        'INSERT INTO questions (evaluation_id, enonce, type, points, ordre)
                         VALUES (:eval_id, :enonce, :type, 1, :ordre)'
                    );
                    $qIns->execute([
                        'eval_id' => $evaluationId,
                        'enonce'  => trim($q['enonce']),
                        'type'    => ($q['type'] ?? 'choix_unique') === 'choix_multiple' ? 'choix_multiple' : 'choix_unique',
                        'ordre'   => $qOrdre++,
                    ]);
                    $questionId = (int) $pdo->lastInsertId();

                    $rOrdre = 0;
                    foreach ($q['reponses'] as $r) {
                        $rIns = $pdo->prepare(
                            'INSERT INTO reponses (question_id, texte, est_correcte, ordre)
                             VALUES (:q_id, :texte, :correcte, :ordre)'
                        );
                        $rIns->execute([
                            'q_id'     => $questionId,
                            'texte'    => trim($r['texte']),
                            'correcte' => !empty($r['correcte']) ? 1 : 0,
                            'ordre'    => $rOrdre++,
                        ]);
                    }
                }

                $pdo->commit();
                set_flash('success', 'Evaluation enregistree avec succes.');
                redirect('enseignant/lecons.php?cours_id=' . $lecon['cours_id']);
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = "Erreur lors de l'enregistrement : " . $e->getMessage();
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<p><a href="lecons.php?cours_id=<?= (int) $lecon['cours_id'] ?>">&larr; Retour aux lecons</a></p>
<h1>Evaluation — <?= e($lecon['titre']) ?></h1>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endforeach; ?>

<section class="card">
    <form method="POST" id="form-evaluation">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <label for="titre">Titre de l'evaluation</label>
        <input type="text" id="titre" name="titre" required
               value="<?= e($evaluation['titre'] ?? ('Evaluation - ' . $lecon['titre'])) ?>">

        <label for="note_min_reussite">Note minimale de reussite (%)</label>
        <input type="number" id="note_min_reussite" name="note_min_reussite" min="0" max="100" step="0.01"
               value="<?= e($evaluation['note_min_reussite'] ?? '50') ?>">

        <label for="tentatives_max">Nombre de tentatives autorisees (laisser vide = illimite)</label>
        <input type="number" id="tentatives_max" name="tentatives_max" min="1"
               value="<?= e($evaluation['tentatives_max'] ?? '') ?>">

        <hr>

        <h2>Questions</h2>
        <div id="questions-container"></div>

        <button type="button" class="btn" id="btn-add-question">+ Ajouter une question</button>
        <hr>

        <button type="submit">Enregistrer l'evaluation</button>
    </form>
</section>

<!-- Template pour une nouvelle question (utilise par le JS) -->
<template id="template-question">
    <div class="question-block card">
        <div class="question-header">
            <strong>Question __QINDEX_DISPLAY__</strong>
            <button type="button" class="btn btn-danger btn-sm btn-remove-question">Supprimer la question</button>
        </div>

        <label>Enonce</label>
        <input type="text" name="questions[__QINDEX__][enonce]" required>

        <label>Type</label>
        <select name="questions[__QINDEX__][type]">
            <option value="choix_unique">Choix unique (une seule bonne reponse)</option>
            <option value="choix_multiple">Choix multiple (plusieurs bonnes reponses)</option>
        </select>

        <label>Reponses possibles</label>
        <div class="reponses-container"></div>
        <button type="button" class="btn btn-sm btn-add-reponse">+ Ajouter une reponse</button>
    </div>
</template>

<!-- Template pour une reponse (utilise par le JS) -->
<template id="template-reponse">
    <div class="reponse-row">
        <input type="checkbox" name="questions[__QINDEX__][reponses][__RINDEX__][correcte]" value="1" title="Cocher si correcte">
        <input type="text" name="questions[__QINDEX__][reponses][__RINDEX__][texte]" placeholder="Texte de la reponse" required>
        <button type="button" class="btn btn-danger btn-sm btn-remove-reponse">&times;</button>
    </div>
</template>

<style>
.question-block { border: 1px solid #e5e7eb; margin-bottom: 16px; }
.question-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
.reponse-row { display: flex; align-items: center; gap: 8px; margin-top: 6px; }
.reponse-row input[type="text"] { flex: 1; margin-top: 0; }
</style>

<script>
let qIndex = 0;

function addQuestion(data = null) {
    const tpl = document.getElementById('template-question').content.cloneNode(true);
    const html = tpl.querySelector('.question-block').outerHTML
        .replaceAll('__QINDEX__', qIndex)
        .replaceAll('__QINDEX_DISPLAY__', qIndex + 1);

    const wrapper = document.createElement('div');
    wrapper.innerHTML = html;
    const block = wrapper.firstElementChild;
    document.getElementById('questions-container').appendChild(block);

    const currentQIndex = qIndex;
    let rIndex = 0;

    function addReponse(rData = null) {
        const rTpl = document.getElementById('template-reponse').content.cloneNode(true);
        const rHtml = rTpl.querySelector('.reponse-row').outerHTML
            .replaceAll('__QINDEX__', currentQIndex)
            .replaceAll('__RINDEX__', rIndex);

        const rWrapper = document.createElement('div');
        rWrapper.innerHTML = rHtml;
        const rRow = rWrapper.firstElementChild;

        if (rData) {
            rRow.querySelector('input[type="text"]').value = rData.texte || '';
            rRow.querySelector('input[type="checkbox"]').checked = !!rData.est_correcte;
        }

        rRow.querySelector('.btn-remove-reponse').addEventListener('click', () => rRow.remove());
        block.querySelector('.reponses-container').appendChild(rRow);
        rIndex++;
    }

    if (data) {
        block.querySelector('input[name$="[enonce]"]').value = data.enonce;
        block.querySelector('select[name$="[type]"]').value = data.type;
        (data.reponses || []).forEach(r => addReponse(r));
    } else {
        addReponse();
        addReponse();
    }

    block.querySelector('.btn-add-reponse').addEventListener('click', () => addReponse());
    block.querySelector('.btn-remove-question').addEventListener('click', () => block.remove());

    qIndex++;
}

document.getElementById('btn-add-question').addEventListener('click', () => addQuestion());

// Pre-remplissage si une evaluation existe deja
const existingQuestions = <?= json_encode(array_map(function ($q) {
    return [
        'enonce'   => $q['enonce'],
        'type'     => $q['type'],
        'reponses' => array_map(function ($r) {
            return ['texte' => $r['texte'], 'est_correcte' => (int) $r['est_correcte']];
        }, $q['reponses']),
    ];
}, $questions), JSON_UNESCAPED_UNICODE) ?>;

if (existingQuestions.length > 0) {
    existingQuestions.forEach(q => addQuestion(q));
} else {
    addQuestion();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
