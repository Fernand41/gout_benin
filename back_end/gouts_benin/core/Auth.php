<?php
/**
 * Gestionnaire d'authentification et JWT
 */

class Auth {
    /**
     * Encode une chaîne en Base64Url (conforme JWT)
     *
     * @param string $data
     * @return string
     */
    private static function base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Décode une chaîne encodée en Base64Url
     *
     * @param string $data
     * @return string|null
     */
    private static function base64UrlDecode(string $data): ?string {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $padlen = 4 - $remainder;
            $data .= str_repeat('=', $padlen);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'));
        return $decoded !== false ? $decoded : null;
    }

    /**
     * Génère un jeton JWT
     *
     * @param array $payload Données à stocker dans le jeton
     * @param int $expiry Durée de validité en secondes (par défaut 24h)
     * @return string Jeton JWT complet
     */
    public static function generateToken(array $payload, int $expiry = 86400): string {
        $header = [
            'alg' => 'HS256',
            'typ' => 'JWT'
        ];

        // Ajouter les claims standards
        $payload['iat'] = time();
        $payload['exp'] = time() + $expiry;

        $base64Header = self::base64UrlEncode(json_encode($header));
        $base64Payload = self::base64UrlEncode(json_encode($payload));

        // Calculer la signature HMAC-SHA256
        $signature = hash_hmac('sha256', "$base64Header.$base64Payload", JWT_SECRET, true);
        $base64Signature = self::base64UrlEncode($signature);

        return "$base64Header.$base64Payload.$base64Signature";
    }

    /**
     * Vérifie et décode un jeton JWT
     *
     * @param string $token Jeton JWT à vérifier
     * @return array|null Payload décodé si valide, sinon null
     */
    public static function verifyToken(string $token): ?array {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        $base64Header = $parts[0];
        $base64Payload = $parts[1];
        $base64Signature = $parts[2];

        // Re-calculer la signature attendue
        $expectedSignature = hash_hmac('sha256', "$base64Header.$base64Payload", JWT_SECRET, true);
        $actualSignature = self::base64UrlDecode($base64Signature);

        if ($actualSignature === null || !hash_equals($expectedSignature, $actualSignature)) {
            return null; // Signature invalide
        }

        $payloadJson = self::base64UrlDecode($base64Payload);
        if ($payloadJson === null) {
            return null;
        }

        $payload = json_decode($payloadJson, true);
        if (!is_array($payload)) {
            return null;
        }

        // Vérifier l'expiration (exp)
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return null; // Jeton expiré
        }

        return $payload;
    }

    /**
     * Récupère le jeton Bearer depuis les en-têtes HTTP
     *
     * @return string|null
     */
    public static function getBearerToken(): ?string {
        $authorization = null;

        // Récupérer tous les en-têtes HTTP de la requête
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            $headers = array_change_key_case($headers, CASE_LOWER);
            if (isset($headers['authorization'])) {
                $authorization = trim($headers['authorization']);
            }
        }

        // Fallback si getallheaders() n'est pas disponible ou vide
        if ($authorization === null) {
            if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
                $authorization = trim($_SERVER['HTTP_AUTHORIZATION']);
            } elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
                $authorization = trim($_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
            }
        }

        // Extraire le jeton du format 'Bearer <token>'
        if ($authorization !== null && preg_match('/Bearer\s(\S+)/i', $authorization, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Middleware exigeant une authentification valide
     *
     * @return array Payload utilisateur
     */
    public static function requireAuth(): array {
        $token = self::getBearerToken();
        if ($token === null) {
            Response::unauthorized("Jeton d'authentification manquant.");
        }

        $payload = self::verifyToken($token);
        if ($payload === null) {
            Response::unauthorized("Jeton d'authentification invalide ou expiré.");
        }

        return $payload;
    }

    /**
     * Middleware exigeant que l'utilisateur soit administrateur
     *
     * @return array Payload utilisateur
     */
    public static function requireAdmin(): array {
        $payload = self::requireAuth();

        if (!isset($payload['role']) || strtolower($payload['role']) !== 'admin') {
            Response::forbidden("Accès restreint aux administrateurs.");
        }

        return $payload;
    }
}
