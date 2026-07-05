<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['etudiant']);

$pdo = Database::getConnection();
$etudiantId = current_user_id();

// --- Modules inscrits ---
$modulesStmt = $pdo->prepare(
    "SELECT m.id, m.titre
     FROM modules m
     JOIN inscriptions i ON i.module_id = m.id
     WHERE i.etudiant_id = :eid"
);
$modulesStmt->execute(['eid' => $etudiantId]);
$modules = $modulesStmt->fetchAll();

// --- Generation automatique des certificats manquants pour les modules a 100% ---
foreach ($modules as $mod) {
    $progression = get_progression_module($pdo, $etudiantId, (int) $mod['id']);

    if ($progression >= 100) {
        $existeStmt = $pdo->prepare('SELECT id FROM certificats WHERE etudiant_id = :eid AND module_id = :mid');
        $existeStmt->execute(['eid' => $etudiantId, 'mid' => $mod['id']]);

        if (!$existeStmt->fetch()) {
            $code = strtoupper(bin2hex(random_bytes(6)));
            $pdo->prepare(
                'INSERT INTO certificats (etudiant_id, module_id, code_verif) VALUES (:eid, :mid, :code)'
            )->execute(['eid' => $etudiantId, 'mid' => $mod['id'], 'code' => $code]);
        }
    }
}

// --- Liste des certificats obtenus ---
$certStmt = $pdo->prepare(
    "SELECT cert.*, m.titre AS module_titre
     FROM certificats cert
     JOIN modules m ON m.id = cert.module_id
     WHERE cert.etudiant_id = :eid
     ORDER BY cert.date_obtention DESC"
);
$certStmt->execute(['eid' => $etudiantId]);
$certificats = $certStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<h1>Mes certificats</h1>

<table class="data-table">
    <thead>
        <tr>
            <th>Module</th>
            <th>Date d'obtention</th>
            <th>Code de verification</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($certificats as $cert): ?>
        <tr>
            <td><?= e($cert['module_titre']) ?></td>
            <td><?= e(date('d/m/Y', strtotime($cert['date_obtention']))) ?></td>
            <td><code><?= e($cert['code_verif']) ?></code></td>
            <td><a class="btn btn-success btn-sm" href="certificat_view.php?id=<?= (int) $cert['id'] ?>" target="_blank">Voir / Imprimer</a></td>
        </tr>
        <?php endforeach; ?>

        <?php if (empty($certificats)): ?>
        <tr><td colspan="4">Aucun certificat obtenu pour le moment. Terminez un module a 100% pour en obtenir un.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
