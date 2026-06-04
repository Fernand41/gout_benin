<?php
/**
 * Point d'entrée unique de l'API (index.php)
 */

// Charger les configurations de base et constantes
require_once __DIR__ . '/config/database.php';

// En-têtes CORS globaux
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-HTTP-Method-Override");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Credentials: true");

// Gestion des requêtes OPTIONS (Preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Autoloader simple pour charger dynamiquement les classes
spl_autoload_register(function ($className) {
    // Liste des répertoires où chercher les classes
    $directories = [
        __DIR__ . '/core/',
        __DIR__ . '/api/auth/',
        __DIR__ . '/api/recettes/',
        __DIR__ . '/api/commentaires/',
        __DIR__ . '/api/notes/',
        __DIR__ . '/api/favoris/',
        __DIR__ . '/api/categories/'
    ];

    foreach ($directories as $dir) {
        $file = $dir . $className . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Activer le rapport d'erreurs en mode silencieux pour la production (mais logguer en interne)
error_reporting(E_ALL);
ini_set('display_errors', '0');

try {
    // Initialiser le routeur
    $router = new Router();

    // --- ENREGISTREMENT DES ROUTES ---

    // Authentification
    $router->post('/api/auth/inscription', [AuthController::class, 'inscription']);
    $router->post('/api/auth/connexion', [AuthController::class, 'connexion']);
    $router->get('/api/auth/profil', [AuthController::class, 'profil']);

    // Catégories
    $router->get('/api/categories', [CategorieController::class, 'list']);

    // Recettes (Note: /top doit être placé avant /{slug} pour ne pas être capturé par le slug)
    $router->get('/api/recettes', [RecetteController::class, 'list']);
    $router->get('/api/recettes/top', [RecetteController::class, 'top']);
    $router->get('/api/recettes/{slug}', [RecetteController::class, 'detail']);
    $router->post('/api/recettes', [RecetteController::class, 'create']);
    $router->put('/api/recettes/{id}', [RecetteController::class, 'update']);
    $router->delete('/api/recettes/{id}', [RecetteController::class, 'delete']);
    // Commentaires
    $router->get('/api/commentaires/en-attente', [CommentaireController::class, 'enAttente']);
    $router->get('/api/commentaires/{id_recette}', [CommentaireController::class, 'list']);
    $router->post('/api/commentaires', [CommentaireController::class, 'create']);
    $router->put('/api/commentaires/{id}/moderer', [CommentaireController::class, 'moderer']);

    // Notes
    $router->post('/api/notes', [NoteController::class, 'noter']);

    // Favoris
    $router->post('/api/favoris', [FavoriController::class, 'toggle']);
    $router->get('/api/favoris', [FavoriController::class, 'list']);

    // --- DISPATCH DE LA REQUÊTE ---

    // Récupérer la méthode HTTP originale ou surchargée (pour gérer PUT avec upload multipart/form-data)
    $method = $_SERVER['REQUEST_METHOD'];
    if ($method === 'POST') {
        if (isset($_POST['_method'])) {
            $method = strtoupper($_POST['_method']);
        } elseif (isset($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'])) {
            $method = strtoupper($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE']);
        }
    }

    // Récupérer et nettoyer l'URI demandée
    $requestUri = $_SERVER['REQUEST_URI'];
    
    // Déterminer le sous-répertoire d'installation (ex: /gouts_benin) à partir de BASE_URL
    $basePath = parse_url(BASE_URL, PHP_URL_PATH);
    
    // Supprimer le préfixe du sous-répertoire pour que le routeur fasse correspondre l'URI pure (/api/...)
    if ($basePath && strpos($requestUri, $basePath) === 0) {
        $requestUri = substr($requestUri, strlen($basePath));
    }

    // Distribuer la requête au bon contrôleur
    $router->dispatch($method, $requestUri);

} catch (Throwable $e) {
    // Intercepter toute exception non gérée et renvoyer un JSON propre (HTTP 500)
    Response::serverError("Erreur interne du serveur : " . $e->getMessage());
}
