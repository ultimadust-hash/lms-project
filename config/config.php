<?php
/**
 * config.php
 * Constantes globales de l'application.
 */

// --- Environnement ---
define('APP_ENV', 'development'); // 'development' ou 'production'

// --- Base de données ---
define('DB_HOST', 'localhost');
define('DB_NAME', 'lms_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// --- Chemins ---
define('BASE_PATH', dirname(__DIR__));               // racine du projet (lms/)
define('BASE_URL', 'http://localhost/lms');           // a adapter selon l'hebergement

define('UPLOAD_PDF_DIR', BASE_PATH . '/assets/uploads/pdf/');
define('UPLOAD_VIDEO_DIR', BASE_PATH . '/assets/uploads/videos/');
define('UPLOAD_CERTIF_DIR', BASE_PATH . '/assets/uploads/certificats/');
define('UPLOAD_CV_DIR', BASE_PATH . '/assets/uploads/cv/');

define('UPLOAD_PDF_URL', BASE_URL . '/assets/uploads/pdf/');
define('UPLOAD_VIDEO_URL', BASE_URL . '/assets/uploads/videos/');
define('UPLOAD_CERTIF_URL', BASE_URL . '/assets/uploads/certificats/');
define('UPLOAD_CV_URL', BASE_URL . '/assets/uploads/cv/');

// --- Uploads : limites ---
define('MAX_PDF_SIZE', 20 * 1024 * 1024);    // 20 Mo
define('MAX_VIDEO_SIZE', 500 * 1024 * 1024); // 500 Mo
define('ALLOWED_PDF_TYPES', ['application/pdf']);
define('ALLOWED_VIDEO_TYPES', ['video/mp4', 'video/webm', 'video/ogg']);

// --- Securite session ---
define('SESSION_NAME', 'lms_session');

// --- Affichage des erreurs selon l'environnement ---
if (APP_ENV === 'development') {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

date_default_timezone_set('Africa/Douala');
