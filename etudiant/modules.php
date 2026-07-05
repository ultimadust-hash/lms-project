<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['etudiant']);

$pdo = Database::getConnection();
$etudiantId = current_user_id();

$stmt = $pdo->prepare(
    "SELECT m.*,
            (SELECT COUNT(*) FROM cours c WHERE c.module_id = m.id AND c.statut = 'publie') AS nb_cours,
            (SELECT i.id FROM inscriptions i WHERE i.module_id = m.id AND i.etudiant_id = :etudiant_id) AS inscription_id
     FROM modules m
     WHERE m.statut = 'actif'
     ORDER BY m.date_creation DESC"
);
$stmt->execute(['etudiant_id' => $etudiantId]);
$modules = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<h1>Modules disponibles</h1>

<table class="data-table" id="table-modules">
    <thead>
        <tr>
            <th>Module</th>
            <th>Description</th>
            <th>Cours publies</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($modules as $mod): ?>
        <tr data-module-id="<?= (int) $mod['id'] ?>">
            <td><?= e($mod['titre']) ?></td>
            <td><?= e(mb_strimwidth($mod['description'] ?? '', 0, 100, '...')) ?></td>
            <td><?= (int) $mod['nb_cours'] ?></td>
            <td class="cell-action">
                <?php if ($mod['inscription_id']): ?>
                    <a class="btn btn-success btn-sm" href="cours.php?module_id=<?= (int) $mod['id'] ?>">Continuer</a>
                <?php else: ?>
                    <button class="btn btn-sm" data-action="inscrire">S'inscrire</button>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>

        <?php if (empty($modules)): ?>
        <tr><td colspan="4">Aucun module disponible pour le moment.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<script>
document.querySelectorAll('#table-modules button[data-action="inscrire"]').forEach(btn => {
    btn.addEventListener('click', async () => {
        const row = btn.closest('tr');
        const moduleId = row.dataset.moduleId;
        btn.disabled = true;

        try {
            const data = await ajaxPost('inscription.php', { module_id: moduleId });
            showAlert('success', data.message);
            const cell = row.querySelector('.cell-action');
            cell.innerHTML = `<a class="btn btn-success btn-sm" href="cours.php?module_id=${moduleId}">Continuer</a>`;
        } catch (err) {
            showAlert('danger', err.message);
            btn.disabled = false;
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
