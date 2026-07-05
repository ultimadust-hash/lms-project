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

$leconId = filter_var($input['lecon_id'] ?? null, FILTER_VALIDATE_INT);
if (!$leconId) {
    json_response(['message' => 'Lecon invalide.'], 400);
}

$pdo = Database::getConnection();
$etudiantId = current_user_id();

// Verifier que la lecon existe et que l'etudiant est inscrit au module correspondant
$stmt = $pdo->prepare(
    "SELECT c.module_id FROM lecons l
     JOIN cours c ON c.id = l.cours_id
     WHERE l.id = :lid"
);
$stmt->execute(['lid' => $leconId]);
$lecon = $stmt->fetch();

if (!$lecon) {
    json_response(['message' => 'Lecon introuvable.'], 404);
}

$check = $pdo->prepare('SELECT id FROM inscriptions WHERE etudiant_id = :eid AND module_id = :mid');
$check->execute(['eid' => $etudiantId, 'mid' => $lecon['module_id']]);
if (!$check->fetch()) {
    json_response(['message' => "Vous n'etes pas inscrit a ce module."], 403);
}

$upd = $pdo->prepare(
    "INSERT INTO suivi_lecons (etudiant_id, lecon_id, statut, date_debut, date_fin)
     VALUES (:eid, :lid, 'termine', NOW(), NOW())
     ON DUPLICATE KEY UPDATE statut = 'termine', date_fin = NOW()"
);
$upd->execute(['eid' => $etudiantId, 'lid' => $leconId]);

json_response(['message' => 'Lecon marquee comme terminee.']);
