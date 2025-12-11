<?php
// Fonction pour récupérer récursivement tous les fichiers JPG
function getFilesRecursively($dir) {
    $files = [];
    $items = scandir($dir);
    
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        
        $path = $dir . '/' . $item;
        
        if (is_dir($path)) {
            $files = array_merge($files, getFilesRecursively($path));
        } elseif (preg_match('/\.(jpg|jpeg)$/i', $item)) {
            $files[] = [
                'path' => $path,
                'filename' => $item,
                'formation' => basename(dirname(dirname($path))),
                'salle' => basename(dirname($path))
            ];
        }
    }
    
    return $files;
}

// Récupérer tous les fichiers JPG
$allFiles = [];
if (file_exists('carteFile') && is_dir('carteFile')) {
    $allFiles = getFilesRecursively('carteFile');
}

// Trier par formation puis par salle
usort($allFiles, function($a, $b) {
    if ($a['formation'] === $b['formation']) {
        if ($a['salle'] === $b['salle']) {
            return strcmp($a['filename'], $b['filename']);
        }
        return strcmp($a['salle'], $b['salle']);
    }
    return strcmp($a['formation'], $b['formation']);
});

// Créer une structure organisée pour l'affichage
$organizedFiles = [];
foreach ($allFiles as $file) {
    $organizedFiles[$file['formation']][$file['salle']][] = $file;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Galerie des Cartes d'Étudiant</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .formation-section {
            margin-bottom: 40px;
            padding: 20px;
            background-color: rgba(30, 30, 30, 0.5);
            border-radius: 10px;
            border-left: 5px solid var(--neon-violet);
        }
        
        .formation-title {
            color: var(--neon-violet);
            margin-bottom: 20px;
            font-size: 1.5rem;
        }
        
        .salle-section {
            margin-bottom: 30px;
        }
        
        .salle-title {
            color: var(--pure-white);
            margin-bottom: 15px;
            padding-bottom: 5px;
            border-bottom: 1px solid var(--neon-violet);
        }
        
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .file-item {
            background-color: rgba(30, 30, 30, 0.8);
            border-radius: 8px;
            padding: 15px;
            border: 1px solid #444;
            transition: all 0.3s;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .file-item:hover {
            border-color: var(--neon-violet);
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(188, 19, 254, 0.2);
        }
        
        .file-preview {
            margin-bottom: 15px;
            text-align: center;
            width: 100%;
        }
        
        .file-preview img {
            max-width: 100%;
            max-height: 200px;
            border: 1px solid #444;
            border-radius: 5px;
            object-fit: contain;
        }
        
        .file-name {
            word-break: break-word;
            text-align: center;
            font-size: 1rem;
            margin-bottom: 10px;
            color: var(--pure-white);
            font-weight: 600;
        }
        
        .file-info {
            margin-bottom: 15px;
            width: 100%;
        }
        
        .file-info small {
            color: #aaa;
            font-size: 0.8rem;
            display: block;
            text-align: left;
            margin-bottom: 5px;
        }
        
        .file-actions {
            margin-top: auto;
            text-align: center;
        }
        
        .file-download {
            display: inline-block;
            padding: 8px 15px;
            background-color: var(--deep-black);
            color: var(--neon-violet);
            border: 1px solid var(--neon-violet);
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s;
        }
        
        .file-download:hover {
            background-color: var(--neon-violet);
            color: var(--pure-white);
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .cards-grid {
                grid-template-columns: 1fr;
            }
            
            .formation-section {
                padding: 15px;
            }
            
            .formation-title {
                font-size: 1.3rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-images"></i> Galerie des Cartes d'Étudiant</h1>
        
        <div class="actions">
            <a href="index.html" class="btn"><i class="fas fa-plus"></i> Nouvelle Carte</a>
        </div>

        <?php if (empty($organizedFiles)): ?>
            <div class="empty-gallery">
                <i class="fas fa-folder-open"></i>
                <p>Aucune carte d'étudiant n'a été créée pour le moment.</p>
            </div>
        <?php else: ?>
            <?php foreach ($organizedFiles as $formation => $salles): ?>
                <div class="formation-section">
                    <h2 class="formation-title">
                        <i class="fas fa-folder"></i> Formation <?= htmlspecialchars($formation) ?>
                    </h2>
                    
                    <?php foreach ($salles as $salle => $files): ?>
                        <div class="salle-section">
                            <h3 class="salle-title">
                                <i class="fas fa-door-open"></i> Salle <?= htmlspecialchars($salle) ?>
                                <small>(<?= count($files) ?> carte(s))</small>
                            </h3>
                            
                            <div class="cards-grid">
                                <?php foreach ($files as $file): 
                                    // Extraire le nom de l'étudiant du nom de fichier
                                    $studentName = preg_replace('/^carte_|_\d+_salle_.*\.jpg$/i', '', $file['filename']);
                                    $studentName = str_replace('_', ' ', $studentName);
                                    $studentName = ucwords(trim($studentName));
                                    
                                    // Extraire le matricule
                                    $matricule = preg_replace('/.*_([A-Z0-9]+)_salle_.*/', '$1', $file['filename']);
                                ?>
                                    <div class="file-item">
                                        <div class="file-preview">
                                            <img src="view_pdf.php?file=<?= urlencode($file['path']) ?>" alt="Carte de <?= htmlspecialchars($studentName) ?>">
                                        </div>
                                        <div class="file-name"><?= htmlspecialchars($studentName) ?></div>
                                        <div class="file-info">
                                            <small><strong>Matricule:</strong> <?= htmlspecialchars($matricule) ?></small>
                                            <small><strong>Formation:</strong> <?= htmlspecialchars($file['formation']) ?></small>
                                            <small><strong>Salle:</strong> <?= htmlspecialchars($file['salle']) ?></small>
                                        </div>
                                        <div class="file-actions">
                                            <a href="<?= htmlspecialchars($file['path']) ?>" download class="file-download">
                                                <i class="fas fa-download"></i> Télécharger
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>