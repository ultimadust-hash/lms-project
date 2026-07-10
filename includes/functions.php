<?php
/**
 * functions.php
 * Fonctions utilitaires partagees par toute l'application.
 */

/**
 * Redirige vers une URL et arrete l'execution du script.
 */
function redirect(string $path): void
{
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}

/**
 * Nettoie une chaine avant affichage (protection XSS de base).
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Enregistre un message flash a afficher a la prochaine page chargee.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Recupere puis efface le message flash courant (s'il existe).
 */
function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Genere un token CSRF et le stocke en session.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifie un token CSRF recu (formulaire ou ajax).
 */
function csrf_verify(?string $token): bool
{
    return !empty($token) && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Recupere et decode le corps JSON d'une requete Ajax (fetch).
 */
function get_json_input(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/**
 * Convertit un lien YouTube ou Vimeo "classique" en URL embed utilisable
 * dans un <iframe>. Retourne null si le lien n'est ni YouTube ni Vimeo
 * (dans ce cas, on tentera de le lire comme un fichier video direct).
 */
function convert_to_embed_url(string $url): ?string
{
    // YouTube : watch?v=ID, youtu.be/ID, shorts/ID, deja en /embed/ID
    if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/shorts\/|youtube\.com\/embed\/)([A-Za-z0-9_-]{6,})/', $url, $m)) {
        return 'https://www.youtube.com/embed/' . $m[1];
    }

    // Vimeo : vimeo.com/ID
    if (preg_match('/vimeo\.com\/(?:video\/)?(\d+)/', $url, $m)) {
        return 'https://player.vimeo.com/video/' . $m[1];
    }

    return null;
}

/**
 * Renvoie une reponse JSON et arrete l'execution (utilise dans /ajax).
 */
function json_response(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

/**
 * Deplace un fichier uploade (pdf ou video) apres verification
 * du type MIME et de la taille. Retourne le nom de fichier genere,
 * ou lance une exception en cas de probleme.
 */
function handle_upload(array $file, string $type): string
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException("Erreur lors de l'upload du fichier.");
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if ($type === 'pdf') {
        if (!in_array($mime, ALLOWED_PDF_TYPES, true)) {
            throw new RuntimeException('Le fichier doit etre un PDF valide.');
        }
        if ($file['size'] > MAX_PDF_SIZE) {
            throw new RuntimeException('Le fichier PDF depasse la taille maximale autorisee.');
        }
        $destDir = UPLOAD_PDF_DIR;
        $ext = 'pdf';
    } elseif ($type === 'cv') {
        if (!in_array($mime, ALLOWED_PDF_TYPES, true)) {
            throw new RuntimeException('Le CV doit etre un fichier PDF valide.');
        }
        if ($file['size'] > MAX_PDF_SIZE) {
            throw new RuntimeException('Le fichier CV depasse la taille maximale autorisee.');
        }
        $destDir = UPLOAD_CV_DIR;
        $ext = 'pdf';
    } elseif ($type === 'video') {
        if (!in_array($mime, ALLOWED_VIDEO_TYPES, true)) {
            throw new RuntimeException('Le fichier doit etre une video valide (mp4, webm, ogg).');
        }
        if ($file['size'] > MAX_VIDEO_SIZE) {
            throw new RuntimeException('La video depasse la taille maximale autorisee.');
        }
        $destDir = UPLOAD_VIDEO_DIR;
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    } else {
        throw new RuntimeException('Type de fichier non pris en charge.');
    }

    $prefix = $type === 'cv' ? 'cv_' : 'lecon_';
    $filename = uniqid($prefix, true) . '.' . $ext;
    $destPath = $destDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        throw new RuntimeException("Impossible d'enregistrer le fichier sur le serveur.");
    }

    return $filename;
}

/**
 * Calcule le pourcentage de progression d'un etudiant sur un cours donne,
 * via la vue SQL vue_progression_cours.
 */
function get_progression_cours(PDO $pdo, int $etudiantId, int $coursId): float
{
    $stmt = $pdo->prepare(
        'SELECT pourcentage_progression FROM vue_progression_cours
         WHERE etudiant_id = :etudiant_id AND cours_id = :cours_id'
    );
    $stmt->execute(['etudiant_id' => $etudiantId, 'cours_id' => $coursId]);
    $result = $stmt->fetchColumn();

    return $result !== false ? (float) $result : 0.0;
}

/**
 * Calcule le pourcentage de progression d'un etudiant sur un module entier.
 */
function get_progression_module(PDO $pdo, int $etudiantId, int $moduleId): float
{
    $stmt = $pdo->prepare(
        'SELECT pourcentage_progression FROM vue_progression_module
         WHERE etudiant_id = :etudiant_id AND module_id = :module_id'
    );
    $stmt->execute(['etudiant_id' => $etudiantId, 'module_id' => $moduleId]);
    $result = $stmt->fetchColumn();

    return $result !== false ? (float) $result : 0.0;
}
