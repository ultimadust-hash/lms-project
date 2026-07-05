<?php
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in() || current_role() !== 'etudiant') {
    json_response(['message' => 'Acces non autorise.'], 403);
}

$input = get_json_input();

if (!csrf_verify($input['csrf_token'] ?? null)) {
    json_response(['message' => 'Session expiree, veuillez recharger la page.'], 419);
}

$evaluationId = filter_var($input['evaluation_id'] ?? null, FILTER_VALIDATE_INT);
$reponsesEnvoyees = $input['reponses'] ?? [];

if (!$evaluationId || !is_array($reponsesEnvoyees)) {
    json_response(['message' => 'Requete invalide.'], 400);
}

$pdo = Database::getConnection();
$etudiantId = current_user_id();

// --- Verifier que l'evaluation existe et recuperer les infos ---
$stmt = $pdo->prepare(
    "SELECT e.*, l.id AS lecon_id, c.module_id
     FROM evaluations e
     JOIN lecons l ON l.id = e.lecon_id
     JOIN cours c ON c.id = l.cours_id
     WHERE e.id = :id"
);
$stmt->execute(['id' => $evaluationId]);
$evaluation = $stmt->fetch();

if (!$evaluation) {
    json_response(['message' => 'Evaluation introuvable.'], 404);
}

// Verifier l'inscription au module
$check = $pdo->prepare('SELECT id FROM inscriptions WHERE etudiant_id = :eid AND module_id = :mid');
$check->execute(['eid' => $etudiantId, 'mid' => $evaluation['module_id']]);
if (!$check->fetch()) {
    json_response(['message' => "Vous n'etes pas inscrit a ce module."], 403);
}

// Verifier que la lecon a ete terminee
$suiviStmt = $pdo->prepare("SELECT statut FROM suivi_lecons WHERE etudiant_id = :eid AND lecon_id = :lid");
$suiviStmt->execute(['eid' => $etudiantId, 'lid' => $evaluation['lecon_id']]);
$suivi = $suiviStmt->fetch();
if (!$suivi || $suivi['statut'] !== 'termine') {
    json_response(['message' => "Terminez d'abord la lecture de la lecon."], 403);
}

// Verifier le nombre de tentatives
if ($evaluation['tentatives_max'] !== null) {
    $nbStmt = $pdo->prepare('SELECT COUNT(*) FROM resultats WHERE etudiant_id = :eid AND evaluation_id = :evid');
    $nbStmt->execute(['eid' => $etudiantId, 'evid' => $evaluationId]);
    if ((int) $nbStmt->fetchColumn() >= (int) $evaluation['tentatives_max']) {
        json_response(['message' => 'Nombre maximum de tentatives atteint.'], 403);
    }
}

// --- Recuperer les questions et les bonnes reponses officielles ---
$qStmt = $pdo->prepare('SELECT id, type FROM questions WHERE evaluation_id = :evid');
$qStmt->execute(['evid' => $evaluationId]);
$questions = $qStmt->fetchAll();

if (empty($questions)) {
    json_response(['message' => "Cette evaluation ne contient aucune question."], 400);
}

// Regrouper les reponses envoyees par question : question_id => [reponse_id, ...]
$reponsesParQuestion = [];
foreach ($reponsesEnvoyees as $r) {
    $qid = (int) ($r['question_id'] ?? 0);
    $rid = (int) ($r['reponse_id'] ?? 0);
    if ($qid && $rid) {
        $reponsesParQuestion[$qid][] = $rid;
    }
}

$totalQuestions = count($questions);
$bonnesReponsesCount = 0;
$detailsAEnregistrer = []; // [ [question_id, reponse_id], ... ]

foreach ($questions as $q) {
    $qid = (int) $q['id'];

    $correctStmt = $pdo->prepare('SELECT id FROM reponses WHERE question_id = :qid AND est_correcte = 1');
    $correctStmt->execute(['qid' => $qid]);
    $bonnesReponsesOfficielles = array_map('intval', array_column($correctStmt->fetchAll(), 'id'));

    $reponsesEtudiant = array_map('intval', $reponsesParQuestion[$qid] ?? []);
    sort($bonnesReponsesOfficielles);
    sort($reponsesEtudiant);

    // La question est consideree correcte si l'ensemble des reponses choisies
    // correspond exactement a l'ensemble des bonnes reponses (valable pour
    // choix_unique comme pour choix_multiple).
    if ($reponsesEtudiant === $bonnesReponsesOfficielles && !empty($reponsesEtudiant)) {
        $bonnesReponsesCount++;
    }

    foreach ($reponsesEtudiant as $rid) {
        $detailsAEnregistrer[] = [$qid, $rid];
    }
}

$note = round(($bonnesReponsesCount / $totalQuestions) * 100, 2);
$reussi = $note >= (float) $evaluation['note_min_reussite'] ? 1 : 0;

$pdo->beginTransaction();
try {
    $insResultat = $pdo->prepare(
        'INSERT INTO resultats (etudiant_id, evaluation_id, note, reussi) VALUES (:eid, :evid, :note, :reussi)'
    );
    $insResultat->execute([
        'eid'    => $etudiantId,
        'evid'   => $evaluationId,
        'note'   => $note,
        'reussi' => $reussi,
    ]);
    $resultatId = (int) $pdo->lastInsertId();

    $insDetail = $pdo->prepare(
        'INSERT INTO resultats_details (resultat_id, question_id, reponse_id) VALUES (:rid, :qid, :repid)'
    );
    foreach ($detailsAEnregistrer as [$qid, $rid]) {
        $insDetail->execute(['rid' => $resultatId, 'qid' => $qid, 'repid' => $rid]);
    }

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    json_response(['message' => "Erreur lors de l'enregistrement du resultat."], 500);
}

json_response([
    'message' => 'Evaluation soumise avec succes.',
    'note'    => $note,
    'reussi'  => (bool) $reussi,
]);
