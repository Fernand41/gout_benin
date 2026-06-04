<?php
/**
 * Contrôleur d'authentification des utilisateurs
 */

class AuthController {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Inscription d'un nouvel utilisateur
     * POST /api/auth/inscription
     */
    public function inscription(): void {
        $data = json_decode(file_get_contents('php://input'), true);
        if ($data === null) {
            $data = $_POST;
        }

        // ✅ on lit 'pseudo' en priorité, avec 'nom' en fallback
        $pseudo       = isset($data['pseudo'])       ? trim($data['pseudo'])       : (isset($data['nom']) ? trim($data['nom']) : '');
        $email        = isset($data['email'])        ? trim($data['email'])        : '';
        $mot_de_passe = isset($data['mot_de_passe']) ? $data['mot_de_passe']       : '';

        if (empty($pseudo) || empty($email) || empty($mot_de_passe)) {
            Response::badRequest("Les champs pseudo, email et mot_de_passe sont obligatoires.");
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::badRequest("Format de l'adresse email invalide.");
        }

        if (strlen($mot_de_passe) < 6) {
            Response::badRequest("Le mot de passe doit faire au moins 6 caractères.");
        }

        try {
            $stmt = $this->db->prepare("SELECT id FROM utilisateurs WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                Response::badRequest("Cette adresse email est déjà utilisée.");
            }

            $motDePasseHache = password_hash($mot_de_passe, PASSWORD_BCRYPT);

            // ✅ CORRECTION : colonne 'pseudo' au lieu de 'nom'
            $stmt = $this->db->prepare("INSERT INTO utilisateurs (pseudo, email, mot_de_passe, role) VALUES (?, ?, ?, 'utilisateur')");
            $stmt->execute([$pseudo, $email, $motDePasseHache]);
            $userId = (int)$this->db->lastInsertId();

            Response::created([
                'id'     => $userId,
                'pseudo' => $pseudo,
                'email'  => $email,
                'role'   => 'utilisateur'
            ], "Utilisateur inscrit avec succès.");

        } catch (PDOException $e) {
            Response::serverError("Erreur lors de l'inscription : " . $e->getMessage());
        }
    }

    /**
     * Connexion d'un utilisateur et génération d'un JWT
     * POST /api/auth/connexion
     */
    public function connexion(): void {
        $data = json_decode(file_get_contents('php://input'), true);
        if ($data === null) {
            $data = $_POST;
        }

        $email        = isset($data['email'])        ? trim($data['email'])  : '';
        $mot_de_passe = isset($data['mot_de_passe']) ? $data['mot_de_passe'] : '';

        if (empty($email) || empty($mot_de_passe)) {
            Response::badRequest("Les champs email et mot_de_passe sont requis.");
        }

        try {
            // ✅ CORRECTION : colonne 'pseudo' au lieu de 'nom'
            $stmt = $this->db->prepare("SELECT id, pseudo, email, mot_de_passe, role FROM utilisateurs WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($mot_de_passe, $user['mot_de_passe'])) {
                Response::unauthorized("Identifiants incorrects.");
            }

            // ✅ CORRECTION : $user['pseudo'] au lieu de $user['nom']
            $payload = [
                'id'     => (int)$user['id'],
                'nom'    => $user['pseudo'],
                'email'  => $user['email'],
                'role'   => $user['role']
            ];
            $token = Auth::generateToken($payload);

            Response::ok([
                'token' => $token,
                'user'  => [
                    'id'     => (int)$user['id'],
                    'nom'    => $user['pseudo'],
                    'email'  => $user['email'],
                    'role'   => $user['role']
                ]
            ], "Connexion réussie.");

        } catch (PDOException $e) {
            Response::serverError("Erreur lors de la connexion : " . $e->getMessage());
        }
    }

    /**
     * Profil de l'utilisateur connecté (JWT requis)
     * GET /api/auth/profil
     */
    public function profil(): void {
        $tokenData = Auth::requireAuth();

        try {
            // ✅ CORRECTION : colonne 'pseudo' au lieu de 'nom'
            $stmt = $this->db->prepare("SELECT id, pseudo, email, role FROM utilisateurs WHERE id = ?");
            $stmt->execute([$tokenData['id']]);
            $user = $stmt->fetch();

            if (!$user) {
                Response::notFound("Utilisateur non trouvé.");
            }

            Response::ok([
                'id'    => (int)$user['id'],
                'nom'   => $user['pseudo'],
                'email' => $user['email'],
                'role'  => $user['role']
            ], "Profil récupéré avec succès.");

        } catch (PDOException $e) {
            Response::serverError("Erreur lors de la récupération du profil : " . $e->getMessage());
        }
    }
}