<?php
// Configuration
ini_set('max_execution_time', 300); // 5 minutes
ini_set('memory_limit', '512M');

// Récupération des paramètres
$directory = $_POST['directory'] ?? '';
$brand = $_POST['brand'] ?? 'auto';

if (empty($directory)) {
    die('Erreur: Aucun dossier spécifié');
}

// Fonction pour trouver tous les fichiers xlsx
function findXlsxFiles($dir) {
    $files = [];
    if (!is_dir($dir)) {
        return $files;
    }
    
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    
    foreach ($iterator as $file) {
        if ($file->isFile() && strtolower($file->getExtension()) === 'xlsx') {
            $files[] = $file->getPathname();
        }
    }
    
    return $files;
}

// Fonction pour lire un fichier xlsx (version simplifiée sans bibliothèque externe)
function readXlsxFile($filepath) {
    // On va utiliser une méthode simple: extraire le XML du fichier xlsx
    try {
        $zip = new ZipArchive;
        if ($zip->open($filepath) !== TRUE) {
            return ['error' => 'Cannot open xlsx file'];
        }
        
        // Lire le fichier sharedStrings.xml (contient les chaînes)
        $sharedStrings = [];
        if ($zip->locateName('xl/sharedStrings.xml') !== false) {
            $xmlStrings = simplexml_load_string($zip->getFromName('xl/sharedStrings.xml'));
            foreach ($xmlStrings->si as $si) {
                $sharedStrings[] = (string)$si->t;
            }
        }
        
        // Lire sheet1.xml (première feuille)
        $xmlSheet = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->close();
        
        $data = [];
        $headers = [];
        $rowIndex = 0;
        
        foreach ($xmlSheet->sheetData->row as $row) {
            $rowData = [];
            $colIndex = 0;
            
            foreach ($row->c as $cell) {
                $cellValue = '';
                
                // Type 's' = shared string
                if ((string)$cell['t'] === 's') {
                    $stringIndex = (int)$cell->v;
                    $cellValue = $sharedStrings[$stringIndex] ?? '';
                } else {
                    $cellValue = (string)$cell->v;
                }
                
                $rowData[] = $cellValue;
                $colIndex++;
            }
            
            if ($rowIndex === 0) {
                $headers = $rowData;
            } else {
                if (!empty($rowData)) {
                    $data[] = $rowData;
                }
            }
            
            $rowIndex++;
        }
        
        return [
            'headers' => $headers,
            'data' => $data
        ];
        
    } catch (Exception $e) {
        return ['error' => $e->getMessage()];
    }
}

// Démarrage de l'analyse
$files = findXlsxFiles($directory);
$totalFiles = count($files);

if ($totalFiles === 0) {
    die('Erreur: Aucun fichier xlsx trouvé dans le dossier spécifié');
}

// Lire tous les fichiers
$allOrders = [];
$errors = [];
$totalRows = 0;

foreach ($files as $filepath) {
    $filename = basename($filepath);
    $relativePath = str_replace($directory, '', $filepath);
    $relativePath = ltrim($relativePath, '\\/');
    
    $data = readXlsxFile($filepath);
    
    if (isset($data['error'])) {
        $errors[] = "Erreur lecture $filename: " . $data['error'];
        continue;
    }
    
    $headers = $data['headers'];
    $rows = $data['data'];
    
    // Trouver la colonne OrderId
    $orderIdCol = null;
    foreach ($headers as $index => $header) {
        $headerLower = strtolower(str_replace([' ', '_'], '', $header));
        if (in_array($headerLower, ['orderid', 'orderld'])) {
            $orderIdCol = $index;
            break;
        }
    }
    
    if ($orderIdCol === null) {
        $errors[] = "Erreur lecture $filename: Colonne OrderId introuvable";
        continue;
    }
    
    // Extraire le nom de la boutique depuis le nom du fichier
    preg_match('/^([A-Za-z-]+)/', $filename, $matches);
    $boutique = $matches[1] ?? $filename;
    
    // Extraire la date du dossier parent
    $pathParts = explode(DIRECTORY_SEPARATOR, $relativePath);
    $dateFolder = count($pathParts) > 1 ? $pathParts[0] : 'racine';
    
    // Traiter chaque ligne
    foreach ($rows as $row) {
        if (!isset($row[$orderIdCol]) || empty($row[$orderIdCol])) {
            continue; // Ignorer les lignes sans OrderId
        }
        
        $orderId = $row[$orderIdCol];
        $productName = $row[3] ?? ''; // Colonne ProductName
        $price = $row[4] ?? 0; // Colonne Prix
        
        $allOrders[] = [
            'orderId' => $orderId,
            'boutique' => $boutique,
            'filename' => $filename,
            'relativePath' => $relativePath,
            'dateFolder' => $dateFolder,
            'productName' => $productName,
            'price' => floatval($price)
        ];
        
        $totalRows++;
    }
}

// Analyse des doublons
$orderGroups = [];
foreach ($allOrders as $order) {
    $orderId = $order['orderId'];
    if (!isset($orderGroups[$orderId])) {
        $orderGroups[$orderId] = [];
    }
    $orderGroups[$orderId][] = $order;
}

// Trouver les doublons (OrderId dans plusieurs fichiers)
$duplicates = [];
$multiProductOrders = [];

foreach ($orderGroups as $orderId => $orders) {
    $uniqueFiles = array_unique(array_column($orders, 'filename'));
    
    if (count($uniqueFiles) > 1) {
        // Doublon entre fichiers !
        $duplicates[$orderId] = $orders;
    } elseif (count($orders) > 1) {
        // Plusieurs produits dans la même commande (même fichier)
        $multiProductOrders[$orderId] = $orders;
    }
}

// Extraire les StoreID
$storeIds = [];
foreach ($allOrders as $order) {
    $parts = explode('-', $order['orderId']);
    if (count($parts) >= 2) {
        $storeId = $parts[0];
        $storeIds[$storeId] = true;
    }
}

// Statistiques par boutique
$boutiqueStats = [];
foreach ($allOrders as $order) {
    $boutique = $order['boutique'];
    if (!isset($boutiqueStats[$boutique])) {
        $boutiqueStats[$boutique] = [
            'orders' => [],
            'total' => 0
        ];
    }
    $boutiqueStats[$boutique]['orders'][$order['orderId']] = true;
    $boutiqueStats[$boutique]['total'] += $order['price'];
}

// Calculer montant total
$totalAmount = array_sum(array_column($allOrders, 'price'));
$uniqueOrders = count($orderGroups);

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Résultats - Shipping Checker</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="container mx-auto px-4 py-8 max-w-7xl">
        <!-- Header -->
        <div class="bg-gradient-to-r from-blue-600 to-indigo-700 rounded-lg shadow-xl p-6 mb-6 text-white">
            <div class="flex items-center justify-between">
                <h1 class="text-3xl font-bold">
                    <i class="fas fa-chart-line mr-3"></i>
                    Résultats de l'analyse
                </h1>
                <a href="index.php" class="bg-white/20 hover:bg-white/30 backdrop-blur px-4 py-2 rounded-lg transition">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Retour
                </a>
            </div>
            <p class="text-blue-100 mt-2"><?php echo htmlspecialchars($directory); ?></p>
        </div>

        <!-- Statistiques générales -->
        <div class="grid md:grid-cols-4 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-semibold">Fichiers analysés</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo $totalFiles; ?></p>
                    </div>
                    <i class="fas fa-file-excel text-4xl text-green-500"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-semibold">Commandes uniques</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo $uniqueOrders; ?></p>
                    </div>
                    <i class="fas fa-shopping-cart text-4xl text-blue-500"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-semibold">StoreID détectés</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo count($storeIds); ?></p>
                    </div>
                    <i class="fas fa-store text-4xl text-purple-500"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-semibold">Montant total</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo number_format($totalAmount, 2); ?> €</p>
                    </div>
                    <i class="fas fa-euro-sign text-4xl text-green-500"></i>
                </div>
            </div>
        </div>

        <!-- StoreID détectés -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4">
                <i class="fas fa-tags text-indigo-500 mr-2"></i>
                StoreID détectés
            </h2>
            <div class="flex flex-wrap gap-2">
                <?php foreach (array_keys($storeIds) as $storeId): ?>
                    <span class="bg-indigo-100 text-indigo-800 px-3 py-1 rounded-full text-sm font-semibold">
                        <?php echo htmlspecialchars($storeId); ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Vérification des doublons -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-2xl font-bold text-gray-800 mb-4">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                Vérification critique: Doublons entre fichiers
            </h2>
            
            <?php if (count($duplicates) > 0): ?>
                <div class="bg-red-50 border-l-4 border-red-500 p-6 mb-4">
                    <div class="flex items-center mb-4">
                        <i class="fas fa-times-circle text-red-500 text-3xl mr-3"></i>
                        <div>
                            <h3 class="text-xl font-bold text-red-800">ALERTE: <?php echo count($duplicates); ?> commande(s) en double!</h3>
                            <p class="text-red-700">Ces commandes apparaissent dans plusieurs fichiers différents</p>
                        </div>
                    </div>
                    
                    <?php 
                    $totalOverpaid = 0;
                    foreach ($duplicates as $orderId => $orders): 
                        $files = array_unique(array_column($orders, 'filename'));
                        $totalPrice = array_sum(array_column($orders, 'price'));
                        $legitPrice = 0;
                        
                        // Grouper par fichier pour calculer le prix légitime
                        $byFile = [];
                        foreach ($orders as $order) {
                            if (!isset($byFile[$order['filename']])) {
                                $byFile[$order['filename']] = 0;
                            }
                            $byFile[$order['filename']] += $order['price'];
                        }
                        $legitPrice = reset($byFile); // Premier fichier
                        $overpaid = $totalPrice - $legitPrice;
                        $totalOverpaid += $overpaid;
                    ?>
                        <div class="bg-white rounded border border-red-200 p-4 mb-4">
                            <h4 class="font-bold text-red-800 mb-2">
                                <i class="fas fa-arrow-right mr-2"></i>
                                Commande: <?php echo htmlspecialchars($orderId); ?>
                            </h4>
                            <p class="text-sm text-gray-600 mb-2">
                                Boutique: <span class="font-semibold"><?php echo htmlspecialchars($orders[0]['boutique']); ?></span>
                            </p>
                            <p class="text-sm text-gray-600 mb-2">
                                Présente dans <span class="font-semibold"><?php echo count($files); ?> fichiers différents</span>
                            </p>
                            <p class="text-sm text-gray-600 mb-3">
                                Montant total facturé: <span class="font-semibold"><?php echo number_format($totalPrice, 2); ?> EUR</span>
                            </p>
                            
                            <div class="bg-gray-50 p-3 rounded mb-3">
                                <p class="text-xs font-semibold text-gray-700 mb-2">Occurrences:</p>
                                <?php foreach ($orders as $order): ?>
                                    <p class="text-xs text-gray-600 mb-1">
                                        - <?php echo htmlspecialchars($order['relativePath']); ?>: 
                                        <?php echo htmlspecialchars($order['productName']); ?> 
                                        (<?php echo number_format($order['price'], 2); ?> EUR)
                                    </p>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="bg-red-100 p-3 rounded">
                                <p class="text-sm font-bold text-red-800">
                                    <i class="fas fa-exclamation-circle mr-1"></i>
                                    MONTANT EN TROP: <?php echo number_format($overpaid, 2); ?> EUR
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <div class="bg-red-600 text-white p-4 rounded-lg mt-4">
                        <p class="text-xl font-bold">
                            <i class="fas fa-euro-sign mr-2"></i>
                            TOTAL PAYÉ EN TROP: <?php echo number_format($totalOverpaid, 2); ?> EUR
                        </p>
                    </div>
                </div>
            <?php else: ?>
                <div class="bg-green-50 border-l-4 border-green-500 p-6">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle text-green-500 text-3xl mr-3"></i>
                        <div>
                            <h3 class="text-xl font-bold text-green-800">TOUT EST BON!</h3>
                            <p class="text-green-700">Aucun doublon détecté entre les fichiers.</p>
                            <p class="text-green-700">Toutes les commandes sont uniques.</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Commandes par boutique -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4">
                <i class="fas fa-store text-indigo-500 mr-2"></i>
                Commandes par boutique
            </h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Boutique</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">StoreID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Commandes</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Montant</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php 
                        foreach ($boutiqueStats as $boutique => $stats):
                            // Trouver le StoreID pour cette boutique
                            $boutiqueOrders = array_filter($allOrders, function($o) use ($boutique) {
                                return $o['boutique'] === $boutique;
                            });
                            $firstOrder = reset($boutiqueOrders);
                            $storeId = explode('-', $firstOrder['orderId'])[0] ?? 'N/A';
                        ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($boutique); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <span class="bg-gray-100 px-2 py-1 rounded text-xs font-mono">
                                        <?php echo htmlspecialchars($storeId); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo count($stats['orders']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 font-semibold">
                                    <?php echo number_format($stats['total'], 2); ?> EUR
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Commandes multi-produits -->
        <?php if (count($multiProductOrders) > 0): ?>
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4">
                <i class="fas fa-box-open text-indigo-500 mr-2"></i>
                Informations: Commandes multi-produits
            </h2>
            <p class="text-sm text-gray-600 mb-4">
                <?php echo count($multiProductOrders); ?> commande(s) contiennent plusieurs produits (normal, même fichier)
            </p>
            <div class="space-y-2">
                <?php foreach ($multiProductOrders as $orderId => $orders): ?>
                    <div class="bg-gray-50 p-3 rounded">
                        <p class="text-sm font-semibold text-gray-800">
                            <?php echo htmlspecialchars($orderId); ?>: 
                            <?php echo count($orders); ?> produits 
                            (<?php echo number_format(array_sum(array_column($orders, 'price')), 2); ?> EUR)
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Erreurs -->
        <?php if (count($errors) > 0): ?>
        <div class="bg-yellow-50 border-l-4 border-yellow-500 p-6 mb-6">
            <h3 class="text-lg font-bold text-yellow-800 mb-3">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                Erreurs de lecture
            </h3>
            <?php foreach ($errors as $error): ?>
                <p class="text-sm text-yellow-700 mb-1">- <?php echo htmlspecialchars($error); ?></p>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Résumé -->
        <div class="bg-gradient-to-r from-indigo-600 to-purple-700 rounded-lg shadow-xl p-6 text-white">
            <h2 class="text-2xl font-bold mb-4">
                <i class="fas fa-clipboard-check mr-2"></i>
                Résumé
            </h2>
            <div class="grid md:grid-cols-3 gap-6">
                <div>
                    <p class="text-indigo-100 text-sm">Fichiers analysés</p>
                    <p class="text-3xl font-bold"><?php echo $totalFiles; ?></p>
                </div>
                <div>
                    <p class="text-indigo-100 text-sm">Commandes totales</p>
                    <p class="text-3xl font-bold"><?php echo $uniqueOrders; ?></p>
                </div>
                <div>
                    <p class="text-indigo-100 text-sm">Montant total</p>
                    <p class="text-3xl font-bold"><?php echo number_format($totalAmount, 2); ?> EUR</p>
                </div>
            </div>
            <div class="mt-6 pt-6 border-t border-white/20">
                <?php if (count($duplicates) > 0): ?>
                    <p class="text-xl font-bold text-red-200">
                        <i class="fas fa-times-circle mr-2"></i>
                        STATUT: DOUBLONS DÉTECTÉS - ACTION REQUISE!
                    </p>
                <?php else: ?>
                    <p class="text-xl font-bold text-green-200">
                        <i class="fas fa-check-circle mr-2"></i>
                        STATUT: OK - Aucun doublon
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Actions -->
        <div class="mt-6 flex justify-center space-x-4">
            <a href="index.php" class="bg-white hover:bg-gray-50 text-gray-800 font-bold py-3 px-6 rounded-lg shadow-md transition">
                <i class="fas fa-arrow-left mr-2"></i>
                Nouvelle analyse
            </a>
            <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-lg shadow-md transition">
                <i class="fas fa-print mr-2"></i>
                Imprimer le rapport
            </button>
        </div>
    </div>
</body>
</html>
