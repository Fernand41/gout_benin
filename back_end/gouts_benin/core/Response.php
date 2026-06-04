<?php
/**
 * Gestionnaire standardisé des réponses HTTP JSON
 */

class Response {
    /**
     * Envoie une réponse au format JSON et arrête l'exécution du script
     *
     * @param bool $success
     * @param mixed $data
     * @param string $message
     * @param int $statusCode
     * @return void
     */
    public static function json(bool $success, $data = null, string $message = '', int $statusCode = 200): void {
        // Nettoyer les tampons de sortie existants
        if (ob_get_level()) {
            ob_end_clean();
        }

        // Définir le code de statut HTTP
        http_response_code($statusCode);

        // Configurer l'en-tête de contenu
        header('Content-Type: application/json; charset=utf-8');

        // Construire la structure de réponse attendue
        $response = [
            'success' => $success,
            'data'    => $data,
            'message' => $message
        ];

        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Code 200 - OK
     */
    public static function ok($data = null, string $message = 'Opération réussie'): void {
        self::json(true, $data, $message, 200);
    }

    /**
     * Code 201 - Created
     */
    public static function created($data = null, string $message = 'Ressource créée avec succès'): void {
        self::json(true, $data, $message, 201);
    }

    /**
     * Code 400 - Bad Request
     */
    public static function badRequest(string $message = 'Requête invalide', $errors = null): void {
        self::json(false, $errors, $message, 400);
    }

    /**
     * Code 401 - Unauthorized
     */
    public static function unauthorized(string $message = 'Authentification requise'): void {
        self::json(false, null, $message, 401);
    }

    /**
     * Code 403 - Forbidden
     */
    public static function forbidden(string $message = 'Accès interdit'): void {
        self::json(false, null, $message, 403);
    }

    /**
     * Code 404 - Not Found
     */
    public static function notFound(string $message = 'Ressource non trouvée'): void {
        self::json(false, null, $message, 404);
    }

    /**
     * Code 500 - Internal Server Error
     */
    public static function serverError(string $message = 'Une erreur interne est survenue'): void {
        self::json(false, null, $message, 500);
    }
}
