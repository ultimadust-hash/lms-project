/**
 * ajax.js
 * Fonction generique pour appeler les endpoints PHP du dossier /ajax
 * en JSON, avec gestion basique des erreurs.
 *
 * Usage :
 *   ajaxPost('valider_enseignant.php', { user_id: 5, action: 'valider' })
 *     .then(data => { ... })
 *     .catch(err => { ... });
 */
async function ajaxPost(endpoint, payload = {}) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const response = await fetch(`${window.APP_BASE_URL}/ajax/${endpoint}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ...payload, csrf_token: csrfToken })
    });

    let data;
    try {
        data = await response.json();
    } catch (e) {
        throw new Error("Reponse invalide du serveur.");
    }

    if (!response.ok) {
        throw new Error(data.message || "Une erreur est survenue.");
    }

    return data;
}

/**
 * Affiche une alerte temporaire en haut du conteneur principal.
 */
function showAlert(type, message) {
    const container = document.querySelector('.dashboard-container');
    if (!container) return;

    const div = document.createElement('div');
    div.className = `alert alert-${type}`;
    div.textContent = message;

    container.prepend(div);
    setTimeout(() => div.remove(), 4000);
}
