<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['enseignant']);

$pdo = Database::getConnection();
$stmt = $pdo->prepare("SELECT COUNT(*) FROM cours WHERE enseignant_id = :id");
$stmt->execute(['id' => current_user_id()]);
$nbCours = (int) $stmt->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
?>

<span class="page-eyebrow">Espace enseignant</span>
<h1>Bonjour, <?= e($_SESSION['prenom']) ?></h1>
<p>Creez vos cours, ajoutez des lecons et suivez la reussite de vos etudiants.</p>

<div class="tile-grid">
    <a class="tile" href="cours.php">
        <span class="tile-label"><?= (int) $nbCours ?> cours</span>
        <span class="tile-title">Mes cours et lecons</span>
    </a>
    <a class="tile" href="resultats_etudiants.php">
        <span class="tile-label">Suivi</span>
        <span class="tile-title">Resultats des etudiants</span>
    </a>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
