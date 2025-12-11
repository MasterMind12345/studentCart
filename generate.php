<?php
require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/db.php';

use setasign\Fpdi\Fpdi;

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');
error_reporting(E_ALL);
header('Content-Type: application/json');

function jsonResponse($success, $message, $data = [], $code = 200) {
    http_response_code($code);
    exit(json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data,
        'code' => $code
    ], JSON_UNESCAPED_SLASHES));
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Méthode non autorisée", 405);
    }

    // Validation des données
    $requiredFields = ['nom', 'date_naissance', 'lieu_naissance', 'sexe', 'formation', 'matricule', 'specialite', 'cycle', 'contact', 'salle'];
    $data = [];
    foreach ($requiredFields as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("Champ $field manquant", 400);
        }
        $data[$field] = trim(htmlspecialchars($_POST[$field]));
    }

// Remplacer la partie vérification du matricule par ceci :
$matricule = strtoupper(trim($data['matricule']));
$stmt = $pdo->prepare("SELECT id FROM matricules_valides WHERE matricule = ?");
$stmt->execute([$matricule]);
$validMatricule = $stmt->fetch();

if (!$validMatricule) {
    // Journaliser la tentative avec matricule invalide
    error_log("Tentative de création de carte avec matricule invalide: " . $matricule);
    throw new Exception("ERREUR : Matricule non valide [$matricule]. Vous ne pouvez pas créer de carte avec ce matricule.", 403);
}

// Si on arrive ici, le matricule est valide, on peut continuer

    // Traitement photo
    if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Photo invalide', 400);
    }

    $photo = $_FILES['photo'];
    $allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    $mime = mime_content_type($photo['tmp_name']);
    if (!array_key_exists($mime, $allowedTypes)) {
        throw new Exception('Format photo non supporté. Seuls JPEG et PNG sont acceptés', 400);
    }

    $extension = $allowedTypes[$mime];
    $photoPath = tempnam(sys_get_temp_dir(), 'stud_') . ".$extension";
    if (!move_uploaded_file($photo['tmp_name'], $photoPath)) {
        throw new Exception('Erreur lors du traitement de la photo', 500);
    }

    // Gestion des dossiers
    $baseDir = 'carteFile';
    $formationDir = "$baseDir/" . preg_replace('/[^A-Z]/', '', $data['formation']);
    $salleDir = "$formationDir/" . preg_replace('/[^a-zA-Z0-9_-]/', '_', $data['salle']);

    if (!file_exists($baseDir) && !mkdir($baseDir, 0775, true)) {
        throw new Exception("Impossible de créer le dossier principal", 500);
    }

    if (!file_exists($formationDir) && !mkdir($formationDir, 0775)) {
        throw new Exception("Impossible de créer le dossier de formation", 500);
    }

    if (!file_exists($salleDir) && !mkdir($salleDir, 0775)) {
        throw new Exception("Impossible de créer le dossier de salle", 500);
    }

    // Chargement template
    $templatePath = __DIR__ . '/template.jpeg';
    if (!file_exists($templatePath)) {
        throw new Exception("Template image manquant", 500);
    }

    $template = imagecreatefromjpeg($templatePath);
    if (!$template) {
        throw new Exception("Impossible de charger le template", 500);
    }

    // Configuration texte
    $textColor = imagecolorallocate($template, 0, 0, 0);
    $fontPath = __DIR__ . '/arial.ttf';
    $useTTF = file_exists($fontPath);

    // Positions exactes
    $fieldPositions = [
        'date_naissance' => ['x' => 480, 'y' => 245, 'size' => 12],
        'lieu_naissance' => ['x' => 480, 'y' => 280, 'size' => 12],
        'formation' => ['x' => 480, 'y' => 320, 'size' => 12],
        'sexe' => ['x' => 480, 'y' => 350, 'size' => 12],
        'specialite' => ['x' => 480, 'y' => 440, 'size' => 12],
        'cycle' => ['x' => 480, 'y' => 400, 'size' => 12],
        'matricule' => ['x' => 480, 'y' => 485, 'size' => 12],
        'contact' => ['x' => 480, 'y' => 520, 'size' => 12]
    ];

    // Ajout des valeurs
    foreach ($fieldPositions as $field => $pos) {
        $value = $field === 'date_naissance' ? date('d/m/Y', strtotime($data[$field])) : $data[$field];
        
        if ($useTTF) {
            imagettftext($template, $pos['size'], 0, $pos['x'], $pos['y'], $textColor, $fontPath, $value);
        } else {
            imagestring($template, 3, $pos['x'], $pos['y'] - 8, $value, $textColor);
        }
    }

    // Traitement de la photo
    $studentPhoto = ($extension === 'jpg') ? imagecreatefromjpeg($photoPath) : imagecreatefrompng($photoPath);
    if (!$studentPhoto) {
        throw new Exception("Impossible de charger la photo uploadée", 400);
    }

    // Dimensions et position de la photo
    $targetWidth = 200;
    $targetHeight = 250;
    $photoX = 49;
    $photoY = 230;

    // Redimensionnement
    $resizedPhoto = imagecreatetruecolor($targetWidth, $targetHeight);
    
    if ($extension === 'png') {
        imagealphablending($resizedPhoto, false);
        imagesavealpha($resizedPhoto, true);
        $transparent = imagecolorallocatealpha($resizedPhoto, 255, 255, 255, 127);
        imagefilledrectangle($resizedPhoto, 0, 0, $targetWidth, $targetHeight, $transparent);
    }

    imagecopyresampled(
        $resizedPhoto, 
        $studentPhoto, 
        0, 0, 0, 0, 
        $targetWidth, 
        $targetHeight, 
        imagesx($studentPhoto), 
        imagesy($studentPhoto)
    );

    // Placement sur le template
    imagecopy($template, $resizedPhoto, $photoX, $photoY, 0, 0, $targetWidth, $targetHeight);

    // Nettoyage
    imagedestroy($studentPhoto);
    imagedestroy($resizedPhoto);
    unlink($photoPath);

    // Sauvegarde finale en JPG
    $fileName = 'carte_' . preg_replace('/\s+/', '_', $data['nom']) . '_' . $matricule . '_salle_' . $data['salle'] . '.jpg';
    $filePath = "$salleDir/$fileName";
    
    if (file_exists($filePath)) {
        unlink($filePath);
    }

    if (!imagejpeg($template, $filePath, 90)) {
        throw new Exception('Erreur lors de l\'enregistrement de la carte', 500);
    }
    imagedestroy($template);

    if (!file_exists($filePath)) {
        throw new Exception('Erreur lors de la création de la carte', 500);
    }

    jsonResponse(true, 'Carte générée avec succès', [
        'filename' => $fileName,
        'filepath' => $filePath,
        'view_url' => 'view_pdf.php?file=' . urlencode($filePath)
    ]);

} catch (PDOException $e) {
    error_log("DB Error: " . $e->getMessage());
    jsonResponse(false, 'Erreur base de données', [], 500);
} catch (Exception $e) {
    error_log("Error: " . $e->getMessage());
    jsonResponse(false, $e->getMessage(), [], $e->getCode() ?: 500);
}