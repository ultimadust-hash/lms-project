<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['etudiant']);

$pdo = Database::getConnection();
$etudiantId = current_user_id();

$certId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$certId) {
    redirect('etudiant/certificats.php');
}

$stmt = $pdo->prepare(
    "SELECT cert.*, m.titre AS module_titre, u.nom, u.prenom
     FROM certificats cert
     JOIN modules m ON m.id = cert.module_id
     JOIN users u ON u.id = cert.etudiant_id
     WHERE cert.id = :id AND cert.etudiant_id = :eid"
);
$stmt->execute(['id' => $certId, 'eid' => $etudiantId]);
$cert = $stmt->fetch();

if (!$cert) {
    set_flash('danger', 'Certificat introuvable.');
    redirect('etudiant/certificats.php');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Certificat — <?= e($cert['module_titre']) ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400..700&family=Work+Sans:wght@400;500;600&display=swap');

        body {
            font-family: 'Work Sans', Arial, sans-serif;
            background: #F3F5F9;
            margin: 0;
            display: flex;
            justify-content: center;
            padding: 40px 20px;
        }
        .certificate {
            background: #fff;
            width: 100%;
            max-width: 850px;
            padding: 60px;
            border: 3px solid #1B2340;
            outline: 1px solid #D9A62E;
            outline-offset: -14px;
            text-align: center;
            box-shadow: 0 4px 20px rgba(27,35,64,0.15);
        }
        .certificate h1 {
            font-family: 'Fraunces', Georgia, serif;
            font-size: 32px;
            letter-spacing: 1px;
            color: #1B2340;
            margin-bottom: 0;
        }
        .certificate .sous-titre {
            color: #666;
            margin-top: 6px;
            margin-bottom: 40px;
        }
        .certificate .nom-etudiant {
            font-family: 'Fraunces', Georgia, serif;
            font-size: 30px;
            font-weight: 600;
            margin: 20px 0;
            color: #1B2340;
            border-bottom: 2px solid #D9A62E;
            display: inline-block;
            padding-bottom: 6px;
        }
        .certificate .module-titre {
            font-size: 20px;
            font-style: italic;
            margin-bottom: 40px;
            color: #1B2340;
        }
        .certificate .footer-cert {
            display: flex;
            justify-content: space-between;
            margin-top: 60px;
            font-size: 13px;
            color: #666;
            font-family: 'JetBrains Mono', monospace;
        }
        .btn-print {
            display: block;
            margin: 0 auto 20px;
            padding: 10px 24px;
            background: #1B2340;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-family: 'Work Sans', sans-serif;
        }
        @media print {
            .btn-print { display: none; }
            body { background: #fff; padding: 0; }
            .certificate { box-shadow: none; }
        }
    </style>
</head>
<body>

<div>
    <button class="btn-print" onclick="window.print()">Imprimer / Enregistrer en PDF</button>

    <div class="certificate">
        <h1>CERTIFICAT DE VALIDATION</h1>
        <p class="sous-titre">Ce certificat est decerne a</p>

        <p class="nom-etudiant"><?= e($cert['prenom'] . ' ' . $cert['nom']) ?></p>

        <p>pour avoir valide avec succes le module</p>
        <p class="module-titre">« <?= e($cert['module_titre']) ?> »</p>

        <div class="footer-cert">
            <span>Date d'obtention : <?= e(date('d/m/Y', strtotime($cert['date_obtention']))) ?></span>
            <span>Code de verification : <?= e($cert['code_verif']) ?></span>
        </div>
    </div>
</div>

</body>
</html>
