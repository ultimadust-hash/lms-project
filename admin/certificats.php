<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = Database::getConnection();

$certStmt = $pdo->query(
    "SELECT cert.*, m.titre AS module_titre, u.nom, u.prenom, u.email
     FROM certificats cert
     JOIN modules m ON m.id = cert.module_id
     JOIN users u ON u.id = cert.etudiant_id
     ORDER BY cert.date_obtention DESC"
);
$certificats = $certStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<h1>Certificats delivres</h1>
<p><?= count($certificats) ?> certificat(s) delivre(s) au total.</p>

<table class="data-table">
    <thead>
        <tr>
            <th>Etudiant</th>
            <th>Email</th>
            <th>Module</th>
            <th>Date d'obtention</th>
            <th>Code de verification</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($certificats as $cert): ?>
        <tr>
            <td><?= e($cert['prenom'] . ' ' . $cert['nom']) ?></td>
            <td><?= e($cert['email']) ?></td>
            <td><?= e($cert['module_titre']) ?></td>
            <td><?= e(date('d/m/Y', strtotime($cert['date_obtention']))) ?></td>
            <td><code><?= e($cert['code_verif']) ?></code></td>
        </tr>
        <?php endforeach; ?>

        <?php if (empty($certificats)): ?>
        <tr><td colspan="5">Aucun certificat n'a encore ete delivre.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
