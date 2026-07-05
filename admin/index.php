<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = Database::getConnection();
$nbEnAttente = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'enseignant' AND statut = 'en_attente'")->fetchColumn();
$nbModules   = (int) $pdo->query("SELECT COUNT(*) FROM modules")->fetchColumn();
$nbCertifs   = (int) $pdo->query("SELECT COUNT(*) FROM certificats")->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
?>

<span class="page-eyebrow">Espace administrateur</span>
<h1>Bonjour, <?= e($_SESSION['prenom']) ?></h1>
<p>Gerez les enseignants, les modules de cours et suivez les certificats delivres.</p>

<div class="tile-grid">
    <a class="tile" href="enseignants.php">
        <span class="tile-label"><?= $nbEnAttente ?> en attente</span>
        <span class="tile-title">Valider les enseignants</span>
    </a>
    <a class="tile" href="modules.php">
        <span class="tile-label"><?= $nbModules ?> module(s)</span>
        <span class="tile-title">Gerer les modules</span>
    </a>
    <a class="tile" href="certificats.php">
        <span class="tile-label"><?= $nbCertifs ?> delivre(s)</span>
        <span class="tile-title">Certificats</span>
    </a>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
