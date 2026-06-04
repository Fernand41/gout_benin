<?php
/**
 * Contrôleur pour la gestion des recettes favorites
 */

class FavoriController {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Ajoute ou retire une recette des favoris (JWT requis)
     * POST /api/favoris
     */
    public function toggle(): void {
        $currentUser = Auth::requireAuth();

        $data = json_decode(file_get_contents('php://input'), true);
        if ($data === null) {
            $data = $_POST;
        }

        $id_recette = isset($data['id_recette']) ? (int)$data['id_recette'] : 0;

        if ($id_recette <= 0) {
            Response::badRequest("Le champ id_recette est requis.");
        }

        try {
            // Vérifier si la recette existe
            $recStmt = $this->db->prepare("SELECT id FROM recettes WHERE id = ?");
            $recStmt->execute([$id_recette]);
            if (!$recStmt->fetch()) {
                Response::badRequest("La recette spécifiée n'existe pas.");
            }

            // Vérifier si la recette est déjà en favori
            $checkStmt = $this->db->prepare("
                SELECT 1 FROM favoris 
                WHERE id_utilisateur = ? AND id_recette = ?
            ");
            $checkStmt->execute([$currentUser['id'], $id_recette]);
            $isFavorite = $checkStmt->fetch();

            if ($isFavorite) {
                // Si déjà en favori -> le retirer
                $deleteStmt = $this->db->prepare("
                    DELETE FROM favoris 
                    WHERE id_utilisateur = ? AND id_recette = ?
                ");
                $deleteStmt->execute([$currentUser['id'], $id_recette]);

                Response::ok([
                    'id_recette' => $id_recette,
                    'status'     => 'removed'
                ], "Recette retirée de vos favoris.");
            } else {
                // Si pas encore en favori -> l'ajouter
                $insertStmt = $this->db->prepare("
                    INSERT INTO favoris (id_utilisateur, id_recette) 
                    VALUES (?, ?)
                ");
                $insertStmt->execute([$currentUser['id'], $id_recette]);

                Response::ok([
                    'id_recette' => $id_recette,
                    'status'     => 'added'
                ], "Recette ajoutée à vos favoris.");
            }

        } catch (PDOException $e) {
            Response::serverError("Erreur lors du traitement du favori : " . $e->getMessage());
        }
    }

    /**
     * Récupère la liste des favoris de l'utilisateur connecté (JWT requis)
     * GET /api/favoris
     */
    public function list(): void {
        $currentUser = Auth::requireAuth();

        try {
            // Jointure avec v_recettes_publiees pour retourner les détails complets des recettes publiées
            $stmt = $this->db->prepare("
                SELECT r.* 
                FROM favoris f
                INNER JOIN v_recettes_publiees r ON f.id_recette = r.id
                WHERE f.id_utilisateur = ?
            ");
            $stmt->execute([$currentUser['id']]);
            $favoris = $stmt->fetchAll();

            Response::ok($favoris, "Liste de vos favoris récupérée avec succès.");

        } catch (PDOException $e) {
            Response::serverError("Erreur lors de la récupération des favoris : " . $e->getMessage());
        }
    }
}
