<?php
/**
 * Contrôleur pour la gestion des recettes
 */

class RecetteController {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Liste paginée des recettes publiées avec filtres
     * GET /api/recettes
     */
    public function list(): void {
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 12;
        if ($page < 1) $page = 1;
        if ($limit < 1) $limit = 12;
        $offset = ($page - 1) * $limit;

        $categorie = isset($_GET['categorie']) ? trim($_GET['categorie']) : null;
        $difficulte = isset($_GET['difficulte']) ? trim($_GET['difficulte']) : null;
        $statut = isset($_GET['statut']) ? trim($_GET['statut']) : null;
        $q = isset($_GET['q']) ? trim($_GET['q']) : null;

        $where = [];
        $params = [];

        // Déterminer la source de données (vue pour le public, table de base jointe pour l'admin)
        $tableSource = "v_recettes_publiees";
        if (isset($_GET['admin']) && $_GET['admin'] === 'true') {
            Auth::requireAdmin();
            // Utiliser la table d'origine jointe pour inclure toutes les recettes avec auteurs & catégories
            $tableSource = "(
                SELECT r.*, c.nom as nom_categorie, u.nom as nom_auteur 
                FROM recettes r 
                LEFT JOIN categories_recettes c ON r.id_categorie = c.id 
                LEFT JOIN utilisateurs u ON r.id_auteur = u.id
            ) as admin_recettes";
        }

        // Filtre par catégorie (ID numérique ou Slug chaîne)
        if ($categorie !== null && $categorie !== '') {
            if (is_numeric($categorie)) {
                $where[] = "id_categorie = :categorie";
                $params[':categorie'] = (int)$categorie;
            } else {
                $where[] = "id_categorie IN (SELECT id FROM categories_recettes WHERE slug = :categorie_slug)";
                $params[':categorie_slug'] = $categorie;
            }
        }

        // Filtre par difficulté
        if ($difficulte !== null && $difficulte !== '') {
            $where[] = "difficulte = :difficulte";
            $params[':difficulte'] = $difficulte;
        }

        // Filtre par statut (uniquement utile en mode admin)
        if ($statut !== null && $statut !== '') {
            $where[] = "statut = :statut";
            $params[':statut'] = $statut;
        }

        // Recherche FULLTEXT
        if ($q !== null && $q !== '') {
            $where[] = "MATCH(titre, description, ingredients) AGAINST(:q IN BOOLEAN MODE)";
            $params[':q'] = $q;
        }

        $whereClause = "";
        if (count($where) > 0) {
            $whereClause = " WHERE " . implode(" AND ", $where);
        }

        try {
            // 1. Compter le total d'enregistrements correspondant aux filtres
            $countSql = "SELECT COUNT(*) as total FROM " . $tableSource . $whereClause;
            $countStmt = $this->db->prepare($countSql);
            foreach ($params as $key => $val) {
                $countStmt->bindValue($key, $val);
            }
            $countStmt->execute();
            $totalItems = (int)$countStmt->fetch()['total'];

            // 2. Récupérer les recettes paginées
            $sql = "SELECT * FROM " . $tableSource . $whereClause . " LIMIT :limit OFFSET :offset";
            $stmt = $this->db->prepare($sql);
            
            // Lier les filtres
            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val);
            }
            // Lier limit/offset explicitement en INT pour PDO
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            
            $stmt->execute();
            $recettes = $stmt->fetchAll();

            $pagination = Helpers::paginate($totalItems, $page, $limit);

            Response::ok([
                'recettes'   => $recettes,
                'pagination' => $pagination
            ], "Recettes récupérées avec succès.");

        } catch (PDOException $e) {
            Response::serverError("Erreur lors du listing des recettes : " . $e->getMessage());
        }
    }

    /**
     * Détail d'une recette publiée par son slug
     * GET /api/recettes/{slug}
     */
    public function detail(string $slug): void {
        try {
            if (is_numeric($slug)) {
                // Si le paramètre est numérique, on effectue une recherche par ID (utile pour l'admin)
                $stmt = $this->db->prepare("
                    SELECT r.*, c.nom as nom_categorie, u.nom as nom_auteur 
                    FROM recettes r 
                    LEFT JOIN categories_recettes c ON r.id_categorie = c.id 
                    LEFT JOIN utilisateurs u ON r.id_auteur = u.id
                    WHERE r.id = ?
                ");
                $stmt->execute([(int)$slug]);
            } else {
                $stmt = $this->db->prepare("SELECT * FROM v_recettes_publiees WHERE slug = ?");
                $stmt->execute([$slug]);
            }
            
            $recette = $stmt->fetch();

            if (!$recette) {
                Response::notFound("Recette introuvable.");
            }

            Response::ok($recette, "Détail de la recette récupéré avec succès.");
        } catch (PDOException $e) {
            Response::serverError("Erreur lors de la récupération de la recette : " . $e->getMessage());
        }
    }

    /**
     * Top recettes classées
     * GET /api/recettes/top
     */
    public function top(): void {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        if ($limit < 1) $limit = 10;

        try {
            $stmt = $this->db->prepare("SELECT * FROM v_top_recettes LIMIT :limit");
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $recettes = $stmt->fetchAll();

            Response::ok($recettes, "Top recettes récupérées avec succès.");
        } catch (PDOException $e) {
            Response::serverError("Erreur lors de la récupération des top recettes : " . $e->getMessage());
        }
    }

    /**
     * Créer une nouvelle recette (JWT requis)
     * POST /api/recettes
     */
    public function create(): void {
        $currentUser = Auth::requireAuth();

        // Récupérer les données entrantes (JSON ou Form)
        $data = json_decode(file_get_contents('php://input'), true);
        if ($data === null) {
            $data = $_POST;
        }

        $titre = isset($data['titre']) ? trim($data['titre']) : '';
        $description = isset($data['description']) ? trim($data['description']) : '';
        $ingredients = isset($data['ingredients']) ? trim($data['ingredients']) : '';
        $etapes = isset($data['etapes']) ? trim($data['etapes']) : '';
        $difficulte = isset($data['difficulte']) ? trim($data['difficulte']) : '';
        $temps_prep = isset($data['temps_prep']) ? (int)$data['temps_prep'] : 0;
        $temps_cuisson = isset($data['temps_cuisson']) ? (int)$data['temps_cuisson'] : 0;
        $portion = isset($data['portion']) ? (int)$data['portion'] : 0;
        $id_categorie = isset($data['id_categorie']) ? (int)$data['id_categorie'] : 0;

        if (empty($titre) || empty($description) || empty($ingredients) || empty($etapes) || empty($id_categorie)) {
            Response::badRequest("Les champs titre, description, ingrédients, étapes et id_categorie sont obligatoires.");
        }

        // Vérifier si la catégorie existe
        $catStmt = $this->db->prepare("SELECT id FROM categories_recettes WHERE id = ?");
        $catStmt->execute([$id_categorie]);
        if (!$catStmt->fetch()) {
            Response::badRequest("La catégorie spécifiée n'existe pas.");
        }

        // Traiter l'upload d'image si présente
        $imageFilename = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            try {
                $imageFilename = Helpers::uploadImage($_FILES['image'], UPLOAD_DIR);
            } catch (Exception $e) {
                Response::badRequest("Erreur image : " . $e->getMessage());
            }
        }

        // Générer un slug unique
        $slug = Helpers::slugify($titre);
        $baseSlug = $slug;
        $i = 1;
        while (true) {
            $checkStmt = $this->db->prepare("SELECT id FROM recettes WHERE slug = ?");
            $checkStmt->execute([$slug]);
            if (!$checkStmt->fetch()) {
                break;
            }
            $slug = $baseSlug . '-' . $i;
            $i++;
        }

        try {
            $stmt = $this->db->prepare("
                INSERT INTO recettes (
                    titre, slug, description, ingredients, etapes, difficulte, 
                    temps_prep, temps_cuisson, portion, image, id_categorie, id_auteur, statut
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'en_attente')
            ");

            $stmt->execute([
                $titre, $slug, $description, $ingredients, $etapes, $difficulte,
                $temps_prep, $temps_cuisson, $portion, $imageFilename, $id_categorie,
                $currentUser['id']
            ]);

            $recipeId = (int)$this->db->lastInsertId();

            Response::created([
                'id'           => $recipeId,
                'titre'        => $titre,
                'slug'         => $slug,
                'image'        => $imageFilename,
                'id_categorie' => $id_categorie,
                'statut'       => 'en_attente'
            ], "Recette créée avec succès et en attente de validation.");

        } catch (PDOException $e) {
            // Nettoyer l'image physiquement si la requête SQL échoue
            if ($imageFilename !== null && file_exists(UPLOAD_DIR . $imageFilename)) {
                @unlink(UPLOAD_DIR . $imageFilename);
            }
            Response::serverError("Erreur lors de la création de la recette : " . $e->getMessage());
        }
    }

    /**
     * Modifier sa propre recette (JWT requis)
     * PUT /api/recettes/{id}
     */
    public function update(int $id): void {
        $currentUser = Auth::requireAuth();

        // Récupérer la recette
        try {
            $stmt = $this->db->prepare("SELECT * FROM recettes WHERE id = ?");
            $stmt->execute([$id]);
            $recette = $stmt->fetch();

            if (!$recette) {
                Response::notFound("Recette introuvable.");
            }

            // Vérifier si l'utilisateur est le propriétaire de la recette OU un admin
            $isAdmin = (isset($currentUser['role']) && strtolower($currentUser['role']) === 'admin');
            if ((int)$recette['id_auteur'] !== (int)$currentUser['id'] && !$isAdmin) {
                Response::forbidden("Vous ne pouvez modifier que vos propres recettes.");
            }

            // Récupérer les données entrantes (JSON ou Form)
            $data = json_decode(file_get_contents('php://input'), true);
            if ($data === null) {
                $data = $_POST;
            }

            $titre = isset($data['titre']) ? trim($data['titre']) : $recette['titre'];
            $description = isset($data['description']) ? trim($data['description']) : $recette['description'];
            $ingredients = isset($data['ingredients']) ? trim($data['ingredients']) : $recette['ingredients'];
            $etapes = isset($data['etapes']) ? trim($data['etapes']) : $recette['etapes'];
            $difficulte = isset($data['difficulte']) ? trim($data['difficulte']) : $recette['difficulte'];
            $temps_prep = isset($data['temps_prep']) ? (int)$data['temps_prep'] : (int)$recette['temps_prep'];
            $temps_cuisson = isset($data['temps_cuisson']) ? (int)$data['temps_cuisson'] : (int)$recette['temps_cuisson'];
            $portion = isset($data['portion']) ? (int)$data['portion'] : (int)$recette['portion'];
            $id_categorie = isset($data['id_categorie']) ? (int)$data['id_categorie'] : (int)$recette['id_categorie'];

            // Déterminer le statut de la recette
            $statut = $recette['statut'];
            if (isset($data['statut']) && $isAdmin) {
                // L'admin peut explicitement forcer un statut (publie, rejete, etc.)
                $statut = trim($data['statut']);
            } elseif ((int)$recette['id_auteur'] === (int)$currentUser['id']) {
                // Si l'auteur modifie sa recette, elle repasse obligatoirement en attente
                $statut = 'en_attente';
            }

            // Valider la catégorie si elle a changé
            if ($id_categorie !== (int)$recette['id_categorie']) {
                $catStmt = $this->db->prepare("SELECT id FROM categories_recettes WHERE id = ?");
                $catStmt->execute([$id_categorie]);
                if (!$catStmt->fetch()) {
                    Response::badRequest("La catégorie spécifiée n'existe pas.");
                }
            }

            // Régénérer le slug si le titre a changé
            $slug = $recette['slug'];
            if ($titre !== $recette['titre']) {
                $slug = Helpers::slugify($titre);
                $baseSlug = $slug;
                $i = 1;
                while (true) {
                    $checkStmt = $this->db->prepare("SELECT id FROM recettes WHERE slug = ? AND id != ?");
                    $checkStmt->execute([$slug, $id]);
                    if (!$checkStmt->fetch()) {
                        break;
                    }
                    $slug = $baseSlug . '-' . $i;
                    $i++;
                }
            }

            // Gérer une nouvelle image
            $imageFilename = $recette['image'];
            if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                try {
                    $newImage = Helpers::uploadImage($_FILES['image'], UPLOAD_DIR);
                    
                    // Supprimer l'ancienne image
                    if (!empty($recette['image']) && file_exists(UPLOAD_DIR . $recette['image'])) {
                        @unlink(UPLOAD_DIR . $recette['image']);
                    }
                    $imageFilename = $newImage;
                } catch (Exception $e) {
                    Response::badRequest("Erreur image : " . $e->getMessage());
                }
            }

            // Mettre à jour la base de données
            $updateStmt = $this->db->prepare("
                UPDATE recettes SET 
                    titre = ?, slug = ?, description = ?, ingredients = ?, etapes = ?, 
                    difficulte = ?, temps_prep = ?, temps_cuisson = ?, portion = ?, 
                    image = ?, id_categorie = ?, statut = ?
                WHERE id = ?
            ");

            $updateStmt->execute([
                $titre, $slug, $description, $ingredients, $etapes,
                $difficulte, $temps_prep, $temps_cuisson, $portion,
                $imageFilename, $id_categorie, $statut, $id
            ]);

            Response::ok([
                'id'           => $id,
                'titre'        => $titre,
                'slug'         => $slug,
                'image'        => $imageFilename,
                'id_categorie' => $id_categorie,
                'statut'       => $statut
            ], "Recette mise à jour avec succès.");

        } catch (PDOException $e) {
            Response::serverError("Erreur lors de la mise à jour de la recette : " . $e->getMessage());
        }
    }

    /**
     * Supprimer sa propre recette ou par admin (JWT requis)
     * DELETE /api/recettes/{id}
     */
    public function delete(int $id): void {
        $currentUser = Auth::requireAuth();

        try {
            $stmt = $this->db->prepare("SELECT id, id_auteur, image FROM recettes WHERE id = ?");
            $stmt->execute([$id]);
            $recette = $stmt->fetch();

            if (!$recette) {
                Response::notFound("Recette introuvable.");
            }

            // Autoriser le propriétaire OU un administrateur
            if ((int)$recette['id_auteur'] !== (int)$currentUser['id'] && strtolower($currentUser['role']) !== 'admin') {
                Response::forbidden("Vous n'avez pas l'autorisation de supprimer cette recette.");
            }

            // Supprimer physiquement l'image
            if (!empty($recette['image']) && file_exists(UPLOAD_DIR . $recette['image'])) {
                @unlink(UPLOAD_DIR . $recette['image']);
            }

            // Supprimer en BDD
            $deleteStmt = $this->db->prepare("DELETE FROM recettes WHERE id = ?");
            $deleteStmt->execute([$id]);

            Response::ok(null, "Recette supprimée avec succès.");

        } catch (PDOException $e) {
            Response::serverError("Erreur lors de la suppression de la recette : " . $e->getMessage());
        }
    }
}
