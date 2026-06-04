<?php
/**
 * Contrôleur pour l'attribution de notes aux recettes
 */

class NoteController {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Note ou met à jour la note d'une recette (JWT requis)
     * POST /api/notes
     */
    public function noter(): void {
        $currentUser = Auth::requireAuth();

        $data = json_decode(file_get_contents('php://input'), true);
        if ($data === null) {
            $data = $_POST;
        }

        $id_recette = isset($data['id_recette']) ? (int)$data['id_recette'] : 0;
        $note = isset($data['note']) ? (int)$data['note'] : 0;

        // Validation de la note entre 1 et 5
        if ($id_recette <= 0 || $note < 1 || $note > 5) {
            Response::badRequest("Les champs id_recette (valide) et note (comprise entre 1 et 5) sont requis.");
        }

        try {
            // Vérifier d'abord si la recette existe
            $recStmt = $this->db->prepare("SELECT id FROM recettes WHERE id = ?");
            $recStmt->execute([$id_recette]);
            if (!$recStmt->fetch()) {
                Response::badRequest("La recette spécifiée n'existe pas.");
            }

            // Requête UPSERT (INSERT ... ON DUPLICATE KEY UPDATE)
            // La clé primaire ou d'unicité doit être sur le couple (id_utilisateur, id_recette)
            $stmt = $this->db->prepare("
                INSERT INTO notes (id_utilisateur, id_recette, note) 
                VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE note = VALUES(note)
            ");
            $stmt->execute([$currentUser['id'], $id_recette, $note]);

            // Remarque : Le trigger de calcul de la note moyenne s'exécute automatiquement en BDD.

            Response::ok([
                'id_utilisateur' => $currentUser['id'],
                'id_recette'     => $id_recette,
                'note'           => $note
            ], "Votre note a été enregistrée avec succès.");

        } catch (PDOException $e) {
            Response::serverError("Erreur lors de l'enregistrement de la note : " . $e->getMessage());
        }
    }
}
