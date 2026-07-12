<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['enseignant']);

$pdo = Database::getConnection();
$enseignantId = current_user_id();

// Filtre optionnel par cours
$coursFiltre = filter_input(INPUT_GET, 'cours_id', FILTER_VALIDATE_INT);

// Liste des cours de l'enseignant, pour le filtre
$coursStmt = $pdo->prepare('SELECT id, titre FROM cours WHERE enseignant_id = :ens_id ORDER BY titre');
$coursStmt->execute(['ens_id' => $enseignantId]);
$mesCours = $coursStmt->fetchAll();

// Tous les resultats des etudiants sur les evaluations des cours de cet enseignant
$sql = "SELECT r.*, u.nom, u.prenom, u.email,
               ev.titre AS evaluation_titre, ev.note_min_reussite,
               l.titre AS lecon_titre,
               c.id AS cours_id, c.titre AS cours_titre
        FROM resultats r
        JOIN users u ON u.id = r.etudiant_id
        JOIN evaluations ev ON ev.id = r.evaluation_id
        JOIN lecons l ON l.id = ev.lecon_id
        JOIN cours c ON c.id = l.cours_id
        WHERE c.enseignant_id = :ens_id";

$params = ['ens_id' => $enseignantId];

if ($coursFiltre) {
    $sql .= ' AND c.id = :cours_id';
    $params['cours_id'] = $coursFiltre;
}

$sql .= ' ORDER BY r.date_passage DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$resultats = $stmt->fetchAll();

// Quelques statistiques rapides
$nbTentatives = count($resultats);
$nbReussies = count(array_filter($resultats, fn($r) => (int) $r['reussi'] === 1));
$tauxReussite = $nbTentatives > 0 ? round(($nbReussies / $nbTentatives) * 100) : 0;

require_once __DIR__ . '/../includes/header.php';
?>

<span class="page-eyebrow">Suivi pedagogique</span>
<h1>Resultats des etudiants</h1>
<p>Toutes les tentatives d'evaluation sur vos cours, tous etudiants confondus.</p>

<div class="tile-grid" style="margin-bottom:24px;">
    <div class="tile" style="cursor:default;">
        <span class="tile-label">Tentatives</span>
        <span class="tile-title"><?= $nbTentatives ?></span>
    </div>
    <div class="tile" style="cursor:default;">
        <span class="tile-label">Reussies</span>
        <span class="tile-title"><?= $nbReussies ?></span>
    </div>
    <div class="tile" style="cursor:default;">
        <span class="tile-label">Taux de reussite</span>
        <span class="tile-title"><?= $tauxReussite ?>%</span>
    </div>
</div>

<section class="card">
    <form method="GET" style="display:flex; align-items:flex-end; gap:12px; flex-wrap:wrap;">
        <div>
            <label for="cours_id">Filtrer par cours</label>
            <select id="cours_id" name="cours_id" onchange="this.form.submit()">
                <option value="">Tous mes cours</option>
                <?php foreach ($mesCours as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $coursFiltre === (int) $c['id'] ? 'selected' : '' ?>>
                        <?= e($c['titre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
</section>

<table class="data-table">
    <thead>
        <tr>
            <th>Etudiant</th>
            <th>Cours</th>
            <th>Lecon</th>
            <th>Evaluation</th>
            <th>Note</th>
            <th>Resultat</th>
            <th>Date</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($resultats as $r): ?>
        <tr>
            <td><?= e($r['prenom'] . ' ' . $r['nom']) ?><br><small style="color:var(--color-ink-soft);"><?= e($r['email']) ?></small></td>
            <td><?= e($r['cours_titre']) ?></td>
            <td><?= e($r['lecon_titre']) ?></td>
            <td><?= e($r['evaluation_titre']) ?></td>
            <td><?= number_format((float) $r['note'], 1) ?>% <small style="color:var(--color-ink-soft);">(seuil <?= e($r['note_min_reussite']) ?>%)</small></td>
            <td>
                <?php if ((int) $r['reussi'] === 1): ?>
                    <span class="badge badge-valide">Reussie</span>
                <?php else: ?>
                    <span class="badge badge-rejete">Echouee</span>
                <?php endif; ?>
            </td>
            <td><?= e(date('d/m/Y H:i', strtotime($r['date_passage']))) ?></td>
        </tr>
        <?php endforeach; ?>

        <?php if (empty($resultats)): ?>
        <tr><td colspan="7">Aucun etudiant n'a encore passe d'evaluation sur vos cours.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
