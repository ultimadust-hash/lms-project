<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = Database::getConnection();

$enseignants = $pdo->query(
    "SELECT u.id, u.nom, u.prenom, u.email, u.statut, u.date_creation,
            c.domaine_expertise, c.motivation, c.cv_fichier
     FROM users u
     LEFT JOIN candidatures_enseignants c ON c.user_id = u.id
     WHERE u.role = 'enseignant'
     ORDER BY FIELD(u.statut, 'en_attente', 'valide', 'rejete'), u.date_creation DESC"
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<span class="page-eyebrow">Candidatures</span>
<h1>Gestion des enseignants</h1>
<p>Examinez le domaine d'expertise et la motivation de chaque candidat avant de valider ou rejeter.</p>

<?php foreach ($enseignants as $ens): ?>
<div class="card" data-user-id="<?= (int) $ens['id'] ?>">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:10px;">
        <div>
            <h2 style="margin-bottom:2px;"><?= e($ens['prenom'] . ' ' . $ens['nom']) ?></h2>
            <span style="font-size:13px; color:var(--color-ink-soft);"><?= e($ens['email']) ?></span>
            &nbsp;&middot;&nbsp;
            <span style="font-size:13px; color:var(--color-ink-soft);">Candidature du <?= e(date('d/m/Y', strtotime($ens['date_creation']))) ?></span>
        </div>
        <span class="cell-statut"><span class="badge badge-<?= e($ens['statut']) ?>"><?= e($ens['statut']) ?></span></span>
    </div>

    <?php if ($ens['domaine_expertise']): ?>
        <p style="margin-top:14px;"><strong>Domaine d'expertise :</strong> <?= e($ens['domaine_expertise']) ?></p>
        <p><strong>Motivation :</strong><br><?= nl2br(e($ens['motivation'])) ?></p>
        <?php if ($ens['cv_fichier']): ?>
            <p><a class="btn btn-sm" href="<?= UPLOAD_CV_URL . e($ens['cv_fichier']) ?>" target="_blank">Consulter le CV (PDF)</a></p>
        <?php else: ?>
            <p><em style="color:var(--color-ink-soft); font-size:13px;">Aucun CV fourni.</em></p>
        <?php endif; ?>
    <?php else: ?>
        <p style="margin-top:14px;"><em style="color:var(--color-ink-soft);">Aucune fiche de candidature (compte cree avant la mise en place du formulaire de candidature).</em></p>
    <?php endif; ?>

    <div class="cell-actions" style="margin-top:14px;">
        <a class="btn btn-sm" href="enseignant_activite.php?id=<?= (int) $ens['id'] ?>">Voir l'activite</a>
        <?php if ($ens['statut'] === 'en_attente'): ?>
            <button class="btn btn-success" data-action="valider">Valider la candidature</button>
            <button class="btn btn-danger" data-action="rejeter">Rejeter</button>
        <?php elseif ($ens['statut'] === 'valide'): ?>
            <button class="btn btn-danger" data-action="rejeter">Revoquer l'acces</button>
        <?php else: ?>
            <button class="btn btn-success" data-action="valider">Reactiver</button>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>

<?php if (empty($enseignants)): ?>
    <p>Aucune candidature d'enseignant pour le moment.</p>
<?php endif; ?>

<script>
document.querySelectorAll('.card[data-user-id] button[data-action]').forEach(btn => {
    btn.addEventListener('click', async () => {
        const card = btn.closest('.card');
        const userId = card.dataset.userId;
        const action = btn.dataset.action;

        btn.disabled = true;

        try {
            const data = await ajaxPost('valider_enseignant.php', { user_id: userId, action });
            showAlert('success', data.message);
            setTimeout(() => window.location.reload(), 700);
        } catch (err) {
            showAlert('danger', err.message);
            btn.disabled = false;
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
