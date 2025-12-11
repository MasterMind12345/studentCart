<?php
if (isset($_GET['file']) && file_exists($_GET['file'])) {
    $file = $_GET['file'];
    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    
    // Vérifier que le fichier est bien une image JPG/JPEG et dans le dossier carteFile
    if (in_array($extension, ['jpg', 'jpeg']) && strpos(realpath($file), realpath('carteFile')) === 0) {
        header('Content-type: image/jpeg');
        header('Content-Disposition: inline; filename="' . basename($file) . '"');
        readfile($file);
        exit;
    }
}

// Si le fichier n'est pas valide, rediriger vers la galerie
header('Location: gallery.php');
exit;
?>