<?php
/**
 * Contrôleur pour la gestion des catégories de recettes
 */

class CategorieController {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Liste de toutes les catégories
     * GET /api/categories
     */
    public function list(): void {
        try {
            $stmt = $this->db->query("
                SELECT c.id, c.nom, c.slug, COUNT(r.id) as nb_recettes 
                FROM categories_recettes c 
                LEFT JOIN recettes r ON c.id = r.id_categorie AND r.statut = 'publie'
                GROUP BY c.id, c.nom, c.slug
                ORDER BY c.nom ASC
            ");
            $categories = $stmt->fetchAll();

            Response::ok($categories, "Liste des catégories récupérée avec succès.");
        } catch (PDOException $e) {
            Response::serverError("Erreur lors de la récupération des catégories : " . $e->getMessage());
        }
    }
}
