<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérificateur de Doublons - Fulfillment</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="container mx-auto px-4 py-8 max-w-6xl">
        <!-- Header -->
        <div class="bg-gradient-to-r from-blue-600 to-indigo-700 rounded-lg shadow-xl p-8 mb-8 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-4xl font-bold mb-2">
                        <i class="fas fa-shipping-fast mr-3"></i>
                        Shipping Checker
                    </h1>
                    <p class="text-blue-100 text-lg">Vérification des doublons de paiement - Fulfillment</p>
                </div>
                <div class="text-right">
                    <div class="bg-white/20 backdrop-blur rounded-lg px-4 py-2">
                        <i class="fas fa-calendar-alt mr-2"></i>
                        <?php echo date('d/m/Y H:i'); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Instructions -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-2xl font-bold text-gray-800 mb-4">
                <i class="fas fa-info-circle text-blue-500 mr-2"></i>
                Comment utiliser ?
            </h2>
            <div class="grid md:grid-cols-3 gap-4">
                <div class="flex items-start space-x-3">
                    <div class="flex-shrink-0 w-8 h-8 bg-blue-500 text-white rounded-full flex items-center justify-center font-bold">1</div>
                    <div>
                        <h3 class="font-semibold text-gray-800">Sélectionnez votre marque</h3>
                        <p class="text-sm text-gray-600">Horleon, Holvis ou autre</p>
                    </div>
                </div>
                <div class="flex items-start space-x-3">
                    <div class="flex-shrink-0 w-8 h-8 bg-blue-500 text-white rounded-full flex items-center justify-center font-bold">2</div>
                    <div>
                        <h3 class="font-semibold text-gray-800">Indiquez le dossier</h3>
                        <p class="text-sm text-gray-600">Chemin vers vos fichiers xlsx</p>
                    </div>
                </div>
                <div class="flex items-start space-x-3">
                    <div class="flex-shrink-0 w-8 h-8 bg-blue-500 text-white rounded-full flex items-center justify-center font-bold">3</div>
                    <div>
                        <h3 class="font-semibold text-gray-800">Analysez</h3>
                        <p class="text-sm text-gray-600">Vérifiez les doublons</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form -->
        <div class="bg-white rounded-lg shadow-md p-8 mb-6">
            <form method="POST" action="check.php" class="space-y-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-tag mr-2 text-indigo-500"></i>
                        Marque / Brand
                    </label>
                    <select name="brand" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
                        <option value="auto">Détection automatique</option>
                        <option value="Horleon">Horleon</option>
                        <option value="Holvis">Holvis</option>
                        <option value="autre">Autre marque</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-folder-open mr-2 text-indigo-500"></i>
                        Dossier Fulfillment
                    </label>
                    <input 
                        type="text" 
                        name="directory" 
                        placeholder="Ex: D:\07 - Stores\07 - Horleon\2 - Fulfillment"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                        required
                    >
                    <p class="mt-2 text-sm text-gray-500">
                        <i class="fas fa-lightbulb mr-1"></i>
                        Chemins rapides: 
                        <a href="#" onclick="document.querySelector('input[name=directory]').value='D:\\\\07 - Stores\\\\07 - Horleon\\\\2 - Fulfillment'; return false;" class="text-blue-600 hover:underline">Horleon</a> | 
                        <a href="#" onclick="document.querySelector('input[name=directory]').value='D:\\\\03 - Holvis\\\\6 - Fulfillment'; return false;" class="text-blue-600 hover:underline">Holvis</a>
                    </p>
                </div>

                <button 
                    type="submit" 
                    class="w-full bg-gradient-to-r from-blue-600 to-indigo-700 text-white font-bold py-4 px-6 rounded-lg hover:from-blue-700 hover:to-indigo-800 transition transform hover:scale-[1.02] shadow-lg"
                >
                    <i class="fas fa-search mr-2"></i>
                    Analyser les doublons
                </button>
            </form>
        </div>

        <!-- Features -->
        <div class="grid md:grid-cols-3 gap-6">
            <div class="bg-white rounded-lg shadow-md p-6 text-center">
                <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-check-double text-3xl text-green-600"></i>
                </div>
                <h3 class="font-bold text-gray-800 mb-2">Détection automatique</h3>
                <p class="text-sm text-gray-600">S'adapte à toutes vos marques automatiquement</p>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6 text-center">
                <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-bolt text-3xl text-blue-600"></i>
                </div>
                <h3 class="font-bold text-gray-800 mb-2">Analyse rapide</h3>
                <p class="text-sm text-gray-600">Résultats instantanés pour des centaines de fichiers</p>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6 text-center">
                <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-shield-alt text-3xl text-purple-600"></i>
                </div>
                <h3 class="font-bold text-gray-800 mb-2">Sécurisé</h3>
                <p class="text-sm text-gray-600">Aucun fichier n'est uploadé, analyse locale</p>
            </div>
        </div>

        <!-- Footer -->
        <div class="mt-8 text-center text-gray-500 text-sm">
            <p>
                <i class="fas fa-code mr-1"></i>
                Shipping Checker v2.0 - Version Web
            </p>
        </div>
    </div>
</body>
</html>
