<?php
/**
 * auth.php
 * Demarrage de session + fonctions d'authentification et de controle des roles.
 *
 * A inclure en tout debut de chaque page protegee :
 *   require_once __DIR__ . '/../includes/auth.php';
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

/**
 * Tente de connecter un utilisateur avec email + mot de passe.
 * Retourne true si succes, false sinon.
 */
function login(string $email, string $password): bool
{
    $pdo = Database::getConnection();

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['mot_de_passe'])) {
        return false;
    }

    if ($user['role'] === 'enseignant' && $user['statut'] !== 'valide') {
        set_flash('warning', "Votre compte enseignant est en attente de validation par l'administrateur.");
        return false;
    }

    if ($user['statut'] === 'rejete') {
        set_flash('danger', "Votre compte a ete rejete. Contactez l'administration.");
        return false;
    }

    // Regeneration de l'ID de session (protection contre la fixation de session)
    session_regenerate_id(true);

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['role']    = $user['role'];
    $_SESSION['nom']     = $user['nom'];
    $_SESSION['prenom']  = $user['prenom'];

    return true;
}

/**
 * Inscrit un nouvel etudiant. Compte actif immediatement.
 * Retourne l'id insere, ou lance une exception si l'email existe deja.
 */
function register_etudiant(string $nom, string $prenom, string $email, string $password): int
{
    $pdo = Database::getConnection();

    $check = $pdo->prepare('SELECT id FROM users WHERE email = :email');
    $check->execute(['email' => $email]);
    if ($check->fetch()) {
        throw new RuntimeException('Un compte existe deja avec cet email.');
    }

    $stmt = $pdo->prepare(
        "INSERT INTO users (nom, prenom, email, mot_de_passe, role, statut)
         VALUES (:nom, :prenom, :email, :mot_de_passe, 'etudiant', 'valide')"
    );

    $stmt->execute([
        'nom'          => $nom,
        'prenom'       => $prenom,
        'email'        => $email,
        'mot_de_passe' => password_hash($password, PASSWORD_DEFAULT),
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Enregistre une candidature d'enseignant : cree le compte (statut 'en_attente')
 * et la fiche de candidature associee (domaine, motivation, CV optionnel).
 * Retourne l'id de l'utilisateur cree.
 */
function submit_candidature_enseignant(
    string $nom,
    string $prenom,
    string $email,
    string $password,
    string $domaineExpertise,
    string $motivation,
    ?string $cvFichier
): int {
    $pdo = Database::getConnection();

    $check = $pdo->prepare('SELECT id FROM users WHERE email = :email');
    $check->execute(['email' => $email]);
    if ($check->fetch()) {
        throw new RuntimeException('Un compte existe deja avec cet email.');
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO users (nom, prenom, email, mot_de_passe, role, statut)
             VALUES (:nom, :prenom, :email, :mot_de_passe, 'enseignant', 'en_attente')"
        );
        $stmt->execute([
            'nom'          => $nom,
            'prenom'       => $prenom,
            'email'        => $email,
            'mot_de_passe' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        $userId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare(
            'INSERT INTO candidatures_enseignants (user_id, domaine_expertise, motivation, cv_fichier)
             VALUES (:user_id, :domaine, :motivation, :cv)'
        );
        $stmt->execute([
            'user_id'   => $userId,
            'domaine'   => $domaineExpertise,
            'motivation'=> $motivation,
            'cv'        => $cvFichier,
        ]);

        $pdo->commit();
        return $userId;
    } catch (Exception $e) {
        $pdo->rollBack();
        throw new RuntimeException("Erreur lors de l'enregistrement de la candidature.");
    }
}

/**
 * Deconnecte l'utilisateur courant.
 */
function logout(): void
{
    $_SESSION = [];
    session_destroy();
}

/**
 * Verifie si un utilisateur est connecte.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

/**
 * Retourne le role de l'utilisateur connecte, ou null.
 */
function current_role(): ?string
{
    return $_SESSION['role'] ?? null;
}

/**
 * Retourne l'id de l'utilisateur connecte, ou null.
 */
function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

/**
 * Bloque l'acces a la page si l'utilisateur n'est pas connecte.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Veuillez vous connecter pour acceder a cette page.');
        redirect('auth/login.php');
    }
}

/**
 * Bloque l'acces a la page si l'utilisateur n'a pas l'un des roles autorises.
 * Exemple : require_role(['admin']); ou require_role(['enseignant','admin']);
 */
function require_role(array $roles): void
{
    require_login();

    if (!in_array(current_role(), $roles, true)) {
        http_response_code(403);
        set_flash('danger', "Vous n'avez pas l'autorisation d'acceder a cette page.");
        redirect('index.php');
    }
}
