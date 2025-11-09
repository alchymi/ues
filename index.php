<?php
// Configuration
$data_dir = __DIR__ . '/data';
if (!file_exists($data_dir)) {
    mkdir($data_dir, 0777, true);
}

$recent_file = $data_dir . '/recent.json';

// Fonction pour ajouter un paste à la liste des récents
function addToRecent($id, $type, $filename = null) {
    global $recent_file;
    
    $recent = [];
    if (file_exists($recent_file)) {
        $recent = json_decode(file_get_contents($recent_file), true) ?? [];
    }
    
    // Ajouter le nouveau paste en tête
    array_unshift($recent, [
        'id' => $id,
        'type' => $type,
        'filename' => $filename,
        'date' => time()
    ]);
    
    // Garder seulement les 20 derniers
    $recent = array_slice($recent, 0, 20);
    
    file_put_contents($recent_file, json_encode($recent, JSON_PRETTY_PRINT));
}

// Fonction pour récupérer les récents
function getRecent() {
    global $recent_file;
    
    if (!file_exists($recent_file)) {
        return [];
    }
    
    return json_decode(file_get_contents($recent_file), true) ?? [];
}

// Fonction pour générer un ID court (6 caractères)
function generateShortId() {
    return substr(str_shuffle('abcdefghijklmnopqrstuvwxyz0123456789'), 0, 6);
}

// Route : Suppression d'un paste
if (isset($_GET['delete']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = preg_replace('/[^a-z0-9]/', '', $_GET['delete']);
    $file = $data_dir . '/' . $id . '.txt';
    $meta_file = $data_dir . '/' . $id . '.meta';
    
    // Supprimer les fichiers
    if (file_exists($file)) {
        unlink($file);
    }
    if (file_exists($meta_file)) {
        unlink($meta_file);
    }
    
    // Retirer de la liste des récents
    if (file_exists($recent_file)) {
        $recent = json_decode(file_get_contents($recent_file), true) ?? [];
        $recent = array_filter($recent, function($item) use ($id) {
            return $item['id'] !== $id;
        });
        file_put_contents($recent_file, json_encode(array_values($recent), JSON_PRETTY_PRINT));
    }
    
    header('Location: /');
    exit;
}

// Route : Téléchargement direct d'un fichier
if (isset($_GET['download'])) {
    $id = preg_replace('/[^a-z0-9]/', '', $_GET['download']);
    $file = $data_dir . '/' . $id . '.txt';
    $meta_file = $data_dir . '/' . $id . '.meta';
    
    if (file_exists($file) && file_exists($meta_file)) {
        $content = file_get_contents($file);
        $meta = json_decode(file_get_contents($meta_file), true);
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $meta['filename'] . '"');
        echo $content;
        exit;
    }
}

// Route : Affichage d'un paste
if (isset($_GET['id'])) {
    $id = preg_replace('/[^a-z0-9]/', '', $_GET['id']);
    $file = $data_dir . '/' . $id . '.txt';
    
    if (file_exists($file)) {
        $content = file_get_contents($file);
        $meta_file = $data_dir . '/' . $id . '.meta';
        $is_file = file_exists($meta_file);
        
        if ($is_file) {
            // C'est un fichier uploadé - afficher la page de partage
            $meta = json_decode(file_get_contents($meta_file), true);
            $download_url = '/download/' . $id;
            $share_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . '/' . $id;
            
            echo '<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fichier - ' . htmlspecialchars($id) . '</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-gray-100 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-4xl w-full">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">📁 Fichier partagé</h1>
            <a href="/" class="text-blue-400 hover:text-blue-300">← Nouveau</a>
        </div>
        <div class="bg-gray-800 rounded-lg p-6 shadow-xl">
            <div class="mb-6">
                <p class="text-gray-400 text-sm mb-2">Nom du fichier</p>
                <p class="text-lg font-medium">' . htmlspecialchars($meta['filename']) . '</p>
            </div>
            
            <div class="mb-6">
                <p class="text-gray-400 text-sm mb-2">Lien de partage</p>
                <div class="flex gap-2">
                    <input 
                        type="text" 
                        value="' . htmlspecialchars($share_url) . '" 
                        id="shareUrl"
                        readonly 
                        class="flex-1 bg-gray-900 border border-gray-700 rounded-lg p-3 text-sm font-mono"
                    >
                    <button 
                        onclick="copyUrl()" 
                        class="bg-blue-600 hover:bg-blue-700 px-4 rounded-lg text-sm font-medium transition"
                    >
                        Copier
                    </button>
                </div>
            </div>
            
            <a 
                href="' . htmlspecialchars($download_url) . '" 
                class="block w-full bg-green-600 hover:bg-green-700 text-white text-center font-medium py-3 px-6 rounded-lg transition duration-200"
            >
                Télécharger le fichier 📥
            </a>
        </div>
    </div>
    
    <script>
        function copyUrl() {
            const input = document.getElementById("shareUrl");
            input.select();
            document.execCommand("copy");
            
            // Feedback visuel
            const btn = event.target;
            const originalText = btn.textContent;
            btn.textContent = "✓ Copié !";
            setTimeout(() => {
                btn.textContent = originalText;
            }, 2000);
        }
    </script>
</body>
</html>';
            exit;
        }
        
        echo '<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paste - ' . htmlspecialchars($id) . '</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-gray-100 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-4xl w-full">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">📋 Paste</h1>
            <a href="/" class="text-blue-400 hover:text-blue-300">← Nouveau</a>
        </div>
        <div class="bg-gray-800 rounded-lg p-6 shadow-xl">
            <div class="flex justify-between items-center mb-4">
                <code class="text-sm text-gray-400">' . htmlspecialchars($id) . '</code>
                <button onclick="navigator.clipboard.writeText(document.getElementById(\'content\').textContent)" class="text-blue-400 hover:text-blue-300 text-sm">
                    Copier
                </button>
            </div>
            <pre id="content" class="bg-gray-900 p-4 rounded overflow-x-auto text-sm">' . htmlspecialchars($content) . '</pre>
        </div>
    </div>
</body>
</html>';
        exit;
    } else {
        http_response_code(404);
        echo '<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-gray-100 min-h-screen flex items-center justify-center">
    <div class="text-center">
        <h1 class="text-4xl font-bold mb-4">404</h1>
        <p class="text-gray-400 mb-4">Paste introuvable</p>
        <a href="/" class="text-blue-400 hover:text-blue-300">← Retour</a>
    </div>
</body>
</html>';
        exit;
    }
}

// Route : Création d'un paste
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = generateShortId();
    
    // Vérifier si l'ID existe déjà (peu probable mais soyons sûrs)
    while (file_exists($data_dir . '/' . $id . '.txt')) {
        $id = generateShortId();
    }
    
    if (isset($_FILES['file']) && $_FILES['file']['error'] === 0) {
        // Upload de fichier
        $content = file_get_contents($_FILES['file']['tmp_name']);
        file_put_contents($data_dir . '/' . $id . '.txt', $content);
        
        // Sauvegarder les métadonnées
        $meta = ['filename' => $_FILES['file']['name']];
        file_put_contents($data_dir . '/' . $id . '.meta', json_encode($meta));
        
        // Ajouter aux récents
        addToRecent($id, 'file', $_FILES['file']['name']);
    } else {
        // Texte simple
        $content = $_POST['text'] ?? '';
        if (empty(trim($content))) {
            header('Location: /');
            exit;
        }
        file_put_contents($data_dir . '/' . $id . '.txt', $content);
        
        // Ajouter aux récents
        addToRecent($id, 'text');
    }
    
    // Redirection vers le paste avec URL propre
    header('Location: /' . $id);
    exit;
}

// Page d'accueil
$recent = getRecent();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SimplePaste</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-gray-100 min-h-screen p-4">
    <div class="max-w-4xl mx-auto py-8">
        <h1 class="text-4xl font-bold mb-8 text-center">📋 SimplePaste</h1>
        
        <div class="bg-gray-800 rounded-lg p-8 shadow-xl mb-8">
            <form method="POST" enctype="multipart/form-data" id="pasteForm">
                <!-- Textarea -->
                <div class="mb-6">
                    <label class="block text-sm font-medium mb-2 text-gray-300">Texte</label>
                    <textarea 
                        name="text" 
                        id="textInput"
                        rows="12" 
                        class="w-full bg-gray-900 border border-gray-700 rounded-lg p-4 text-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono text-sm"
                        placeholder="Collez votre texte ici..."
                    ></textarea>
                </div>
                
                <!-- OU -->
                <div class="text-center mb-6">
                    <span class="text-gray-500 text-sm">OU</span>
                </div>
                
                <!-- Upload de fichier -->
                <div class="mb-6">
                    <label class="block text-sm font-medium mb-2 text-gray-300">Fichier</label>
                    <input 
                        type="file" 
                        name="file"
                        id="fileInput"
                        class="w-full bg-gray-900 border border-gray-700 rounded-lg p-4 text-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:bg-blue-600 file:text-white file:cursor-pointer hover:file:bg-blue-700"
                    >
                </div>
                
                <!-- Bouton -->
                <button 
                    type="submit"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 px-6 rounded-lg transition duration-200 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:ring-offset-gray-800"
                >
                    Partager 🚀
                </button>
            </form>
        </div>
        
        <?php if (!empty($recent)): ?>
        <div class="bg-gray-800 rounded-lg p-6 shadow-xl">
            <h2 class="text-xl font-bold mb-4">📝 Derniers envois</h2>
            <div class="space-y-2">
                <?php foreach ($recent as $item): ?>
                    <div class="flex items-center gap-2 bg-gray-900 hover:bg-gray-700 rounded-lg p-3 transition duration-200">
                        <a href="/<?php echo htmlspecialchars($item['id']); ?>" class="flex items-center gap-3 flex-1 min-w-0">
                            <span class="text-2xl flex-shrink-0">
                                <?php echo $item['type'] === 'file' ? '📁' : '📝'; ?>
                            </span>
                            <div class="flex-1 min-w-0">
                                <div class="font-medium truncate">
                                    <?php 
                                    if ($item['type'] === 'file') {
                                        echo htmlspecialchars($item['filename']);
                                    } else {
                                        // Lire le début du texte pour l'aperçu
                                        $paste_file = $data_dir . '/' . $item['id'] . '.txt';
                                        if (file_exists($paste_file)) {
                                            $content = file_get_contents($paste_file);
                                            $preview = mb_substr($content, 0, 50);
                                            if (mb_strlen($content) > 50) {
                                                $preview .= '...';
                                            }
                                            echo htmlspecialchars($preview);
                                        } else {
                                            echo 'Texte';
                                        }
                                    }
                                    ?>
                                </div>
                                <div class="text-xs text-gray-500">
                                    <?php echo date('d/m/Y H:i', $item['date']); ?>
                                </div>
                            </div>
                            <code class="text-sm text-blue-400 flex-shrink-0"><?php echo htmlspecialchars($item['id']); ?></code>
                        </a>
                        <form method="POST" action="/?delete=<?php echo htmlspecialchars($item['id']); ?>" onsubmit="return confirm('Supprimer ce paste ?');" class="flex-shrink-0">
                            <button 
                                type="submit"
                                class="bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded transition duration-200"
                                title="Supprimer"
                            >
                                🗑️
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <p class="text-center text-gray-500 text-sm mt-6">
            Ultra simple. Ultra rapide. URLs ultra courtes.
        </p>
    </div>
    
    <script>
        // Désactiver le textarea si un fichier est sélectionné
        document.getElementById('fileInput').addEventListener('change', function() {
            if (this.files.length > 0) {
                document.getElementById('textInput').disabled = true;
                document.getElementById('textInput').classList.add('opacity-50');
            } else {
                document.getElementById('textInput').disabled = false;
                document.getElementById('textInput').classList.remove('opacity-50');
            }
        });
        
        // Désactiver le fichier si du texte est saisi
        document.getElementById('textInput').addEventListener('input', function() {
            if (this.value.trim().length > 0) {
                document.getElementById('fileInput').disabled = true;
                document.getElementById('fileInput').classList.add('opacity-50');
            } else {
                document.getElementById('fileInput').disabled = false;
                document.getElementById('fileInput').classList.remove('opacity-50');
            }
        });
    </script>
</body>
</html>