<?php
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in() || current_role() !== 'admin') {
    json_response(['message' => "Acces non autorise."], 403);
}

$input = get_json_input();

if (!csrf_verify($input['csrf_token'] ?? null)) {
    json_response(['message' => "Session expiree, veuillez recharger la page."], 419);
}

$userId = filter_var($input['user_id'] ?? null, FILTER_VALIDATE_INT);
$action = $input['action'] ?? '';

if (!$userId || !in_array($action, ['valider', 'rejeter'], true)) {
    json_response(['message' => "Requete invalide."], 400);
}

$pdo = Database::getConnection();

$stmt = $pdo->prepare("SELECT id, role FROM users WHERE id = :id");
$stmt->execute(['id' => $userId]);
$user = $stmt->fetch();

if (!$user || $user['role'] !== 'enseignant') {
    json_response(['message' => "Enseignant introuvable."], 404);
}

$nouveauStatut = $action === 'valider' ? 'valide' : 'rejete';

$update = $pdo->prepare("UPDATE users SET statut = :statut WHERE id = :id");
$update->execute(['statut' => $nouveauStatut, 'id' => $userId]);

$message = $action === 'valider'
    ? "L'enseignant a ete valide avec succes."
    : "L'enseignant a ete rejete.";

json_response([
    'message'        => $message,
    'nouveau_statut' => $nouveauStatut,
]);
