<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['etudiant']);

$pdo = Database::getConnection();
$stmt = $pdo->prepare("SELECT COUNT(*) FROM inscriptions WHERE etudiant_id = :id");
$stmt->execute(['id' => current_user_id()]);
$nbModules = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM certificats WHERE etudiant_id = :id");
$stmt->execute(['id' => current_user_id()]);
$nbCertifs = (int) $stmt->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
?>

<span class="page-eyebrow">Espace etudiant</span>
<h1>Bonjour, <?= e($_SESSION['prenom']) ?></h1>
<p>Poursuivez vos modules, suivez votre progression et recuperez vos certificats.</p>

<div class="tile-grid">
    <a class="tile" href="modules.php">
        <span class="tile-label"><?= $nbModules ?> inscription(s)</span>
        <span class="tile-title">Parcourir les modules</span>
    </a>
    <a class="tile" href="progression.php">
        <span class="tile-label">Suivi</span>
        <span class="tile-title">Ma progression</span>
    </a>
    <a class="tile" href="certificats.php">
        <span class="tile-label"><?= $nbCertifs ?> obtenu(s)</span>
        <span class="tile-title">Mes certificats</span>
    </a>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
