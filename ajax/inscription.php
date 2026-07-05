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

$moduleId = filter_var($input['module_id'] ?? null, FILTER_VALIDATE_INT);
if (!$moduleId) {
    json_response(['message' => 'Module invalide.'], 400);
}

$pdo = Database::getConnection();

$stmt = $pdo->prepare("SELECT id FROM modules WHERE id = :id AND statut = 'actif'");
$stmt->execute(['id' => $moduleId]);
if (!$stmt->fetch()) {
    json_response(['message' => 'Module introuvable.'], 404);
}

try {
    $ins = $pdo->prepare(
        'INSERT INTO inscriptions (etudiant_id, module_id) VALUES (:etudiant_id, :module_id)'
    );
    $ins->execute(['etudiant_id' => current_user_id(), 'module_id' => $moduleId]);
} catch (PDOException $e) {
    // Cle unique (etudiant_id, module_id) -> deja inscrit
    json_response(['message' => 'Vous etes deja inscrit a ce module.'], 409);
}

json_response(['message' => 'Inscription reussie ! Vous pouvez commencer le module.']);
