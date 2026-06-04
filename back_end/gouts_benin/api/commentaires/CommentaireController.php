<?php
/**
 * Contrôleur pour la gestion des commentaires
 */

class CommentaireController {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Liste des commentaires approuvés d'une recette
     * GET /api/commentaires/{id_recette}
     */
    public function list(int $id_recette): void {
        try {
            // Vérifier que la recette existe d'abord
            $recStmt = $this->db->prepare("SELECT id FROM recettes WHERE id = ?");
            $recStmt->execute([$id_recette]);
            if (!$recStmt->fetch()) {
                Response::notFound("Recette introuvable.");
            }

            // Récupérer depuis la vue v_commentaires_approuves
            $stmt = $this->db->prepare("SELECT * FROM v_commentaires_approuves WHERE id_recette = ? ORDER BY created_at DESC");
            $stmt->execute([$id_recette]);
            $commentaires = $stmt->fetchAll();

            Response::ok($commentaires, "Commentaires approuvés récupérés avec succès.");
        } catch (PDOException $e) {
            Response::serverError("Erreur lors de la récupération des commentaires : " . $e->getMessage());
        }
    }

    /**
     * Ajouter un commentaire à une recette (JWT requis)
     * POST /api/commentaires
     */
    public function create(): void {
        $currentUser = Auth::requireAuth();

        $data = json_decode(file_get_contents('php://input'), true);
        if ($data === null) {
            $data = $_POST;
        }

        $id_recette = isset($data['id_recette']) ? (int)$data['id_recette'] : 0;
        $contenu = isset($data['contenu']) ? trim($data['contenu']) : '';

        if ($id_recette <= 0 || empty($contenu)) {
            Response::badRequest("Les champs id_recette et contenu sont requis.");
        }

        try {
            // Vérifier si la recette existe
            $recStmt = $this->db->prepare("SELECT id FROM recettes WHERE id = ?");
            $recStmt->execute([$id_recette]);
            if (!$recStmt->fetch()) {
                Response::badRequest("La recette spécifiée n'existe pas.");
            }

            // Insérer le commentaire avec statut 'en_attente'
            $stmt = $this->db->prepare("
                INSERT INTO commentaires (id_recette, id_utilisateur, contenu, statut) 
                VALUES (?, ?, ?, 'en_attente')
            ");
            $stmt->execute([$id_recette, $currentUser['id'], $contenu]);
            $commentId = (int)$this->db->lastInsertId();

            Response::created([
                'id'             => $commentId,
                'id_recette'     => $id_recette,
                'id_utilisateur' => $currentUser['id'],
                'contenu'        => $contenu,
                'statut'         => 'en_attente'
            ], "Commentaire ajouté avec succès. Il apparaîtra après validation par un modérateur.");

        } catch (PDOException $e) {
            Response::serverError("Erreur lors de l'ajout du commentaire : " . $e->getMessage());
        }
    }

    /**
     * Liste des commentaires en attente de modération (Admin uniquement)
     * GET /api/commentaires/en-attente
     */
    public function enAttente(): void {
        Auth::requireAdmin();

        try {
            $stmt = $this->db->query("
                SELECT cm.*, u.pseudo, r.titre 
                FROM commentaires cm 
                JOIN utilisateurs u ON u.id = cm.id_utilisateur 
                JOIN recettes r ON r.id = cm.id_recette 
                WHERE cm.statut = 'en_attente' 
                ORDER BY cm.date_creation ASC
            ");
            $commentaires = $stmt->fetchAll();
            Response::ok($commentaires, "Commentaires en attente récupérés avec succès.");
        } catch (PDOException $e) {
            // Fallback si la table utilise 'nom' au lieu de 'pseudo' ou 'created_at' au lieu de 'date_creation'
            try {
                $stmt = $this->db->query("
                    SELECT cm.*, u.nom as pseudo, r.titre 
                    FROM commentaires cm 
                    JOIN utilisateurs u ON u.id = cm.id_utilisateur 
                    JOIN recettes r ON r.id = cm.id_recette 
                    WHERE cm.statut = 'en_attente' 
                    ORDER BY cm.created_at ASC
                ");
                $commentaires = $stmt->fetchAll();
                Response::ok($commentaires, "Commentaires en attente récupérés avec succès.");
            } catch (PDOException $ex) {
                Response::serverError("Erreur SQL lors du chargement des commentaires en attente : " . $e->getMessage());
            }
        }
    }

    /**
     * Approuver ou rejeter un commentaire (Admin uniquement)
     * PUT /api/commentaires/{id}/moderer
     */
    public function moderer(int $id): void {
        // Vérification du rôle administrateur
        Auth::requireAdmin();

        $data = json_decode(file_get_contents('php://input'), true);
        if ($data === null) {
            $data = $_POST;
        }

        $statut = isset($data['statut']) ? trim(strtolower($data['statut'])) : '';

        if (!in_array($statut, ['approuve', 'rejete'])) {
            Response::badRequest("Le statut doit être 'approuve' ou 'rejete'.");
        }

        try {
            // Vérifier si le commentaire existe
            $checkStmt = $this->db->prepare("SELECT id FROM commentaires WHERE id = ?");
            $checkStmt->execute([$id]);
            if (!$checkStmt->fetch()) {
                Response::notFound("Commentaire introuvable.");
            }

            // Mettre à jour le statut du commentaire
            $stmt = $this->db->prepare("UPDATE commentaires SET statut = ? WHERE id = ?");
            $stmt->execute([$statut, $id]);

            Response::ok([
                'id'     => $id,
                'statut' => $statut
            ], "Le commentaire a été modéré avec succès.");

        } catch (PDOException $e) {
            Response::serverError("Erreur lors de la modération du commentaire : " . $e->getMessage());
        }
    }
}
