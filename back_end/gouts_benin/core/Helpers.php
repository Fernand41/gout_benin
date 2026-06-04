<?php
/**
 * Fonctions d'aide (Helpers) pour le projet
 */

class Helpers {
    /**
     * Génère un slug propre à partir d'une chaîne de caractères
     *
     * @param string $text
     * @return string
     */
    public static function slugify(string $text): string {
        // Remplacer les caractères accentués par leurs équivalents non accentués
        $text = str_replace(
            ['à', 'á', 'â', 'ã', 'ä', 'å', 'ç', 'è', 'é', 'ê', 'ë', 'ì', 'í', 'î', 'ï', 'ñ', 'ò', 'ó', 'ô', 'õ', 'ö', 'ù', 'ú', 'û', 'ü', 'ý', 'ÿ', 'À', 'Á', 'Â', 'Ã', 'Ä', 'Å', 'Ç', 'È', 'É', 'Ê', 'Ë', 'Ì', 'Í', 'Î', 'Ï', 'Ñ', 'Ò', 'Ó', 'Ô', 'Õ', 'Ö', 'Ù', 'Ú', 'Û', 'Ü', 'Ý'],
            ['a', 'a', 'a', 'a', 'a', 'a', 'c', 'e', 'e', 'e', 'e', 'i', 'i', 'i', 'i', 'n', 'o', 'o', 'o', 'o', 'o', 'u', 'u', 'u', 'u', 'y', 'y', 'A', 'A', 'A', 'A', 'A', 'A', 'C', 'E', 'E', 'E', 'E', 'I', 'I', 'I', 'I', 'N', 'O', 'O', 'O', 'O', 'O', 'U', 'U', 'U', 'U', 'Y'],
            $text
        );

        // Remplacer tout ce qui n'est pas lettre ou chiffre par un tiret
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);

        // Translitération éventuelle en ASCII
        $text = preg_replace('~[^-\w]+~', '', $text);

        // Supprimer les tirets au début et à la fin
        $text = trim($text, '-');

        // Supprimer les tirets consécutifs
        $text = preg_replace('~-+~', '-', $text);

        // Mettre en minuscule
        $text = strtolower($text);

        if (empty($text)) {
            return 'n-a';
        }

        return $text;
    }

    /**
     * Gère l'upload, la validation du type MIME et le redimensionnement d'une image avec GD (max 800px)
     *
     * @param array $file Élément du tableau $_FILES (ex: $_FILES['image'])
     * @param string $targetDir Répertoire de destination
     * @return string Nom de fichier unique généré
     * @throws Exception En cas d'erreur de validation ou de traitement
     */
    public static function uploadImage(array $file, string $targetDir): string {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("Erreur lors du transfert du fichier.");
        }

        // Limite de taille à 5 Mo
        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception("Le fichier est trop volumineux (max 5 Mo).");
        }

        // Valider le type MIME de manière sécurisée
        if (class_exists('finfo')) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($file['tmp_name']);
        } else {
            $mimeType = mime_content_type($file['tmp_name']);
        }

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/jpg'  => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
        ];

        if (!array_key_exists($mimeType, $allowedTypes)) {
            throw new Exception("Format d'image non supporté. Formats acceptés : JPEG, PNG, WEBP.");
        }

        $extension = $allowedTypes[$mimeType];
        $filename = uniqid() . '.' . $extension;

        // Créer le répertoire si nécessaire
        if (!is_dir($targetDir)) {
            if (!mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
                throw new Exception("Impossible de créer le répertoire des images.");
            }
        }

        $targetPath = $targetDir . $filename;

        // Charger l'image source avec GD
        switch ($mimeType) {
            case 'image/jpeg':
            case 'image/jpg':
                $sourceImage = @imagecreatefromjpeg($file['tmp_name']);
                break;
            case 'image/png':
                $sourceImage = @imagecreatefrompng($file['tmp_name']);
                break;
            case 'image/webp':
                $sourceImage = @imagecreatefromwebp($file['tmp_name']);
                break;
            default:
                throw new Exception("Impossible de charger la ressource d'image.");
        }

        if (!$sourceImage) {
            throw new Exception("Fichier image corrompu ou invalide.");
        }

        // Récupérer les dimensions originales
        list($width, $height) = getimagesize($file['tmp_name']);
        $maxDim = 800;

        // Calculer les dimensions proportionnelles
        if ($width > $maxDim || $height > $maxDim) {
            $scale = min($maxDim / $width, $maxDim / $height);
            $newWidth = (int)($width * $scale);
            $newHeight = (int)($height * $scale);
        } else {
            $newWidth = $width;
            $newHeight = $height;
        }

        // Créer l'image de destination
        $newImage = imagecreatetruecolor($newWidth, $newHeight);

        // Préserver la transparence (PNG & WEBP)
        if ($mimeType === 'image/png' || $mimeType === 'image/webp') {
            imagealphablending($newImage, false);
            imagesavealpha($newImage, true);
            $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
            imagefilledrectangle($newImage, 0, 0, $newWidth, $newHeight, $transparent);
        }

        // Redimensionner
        imagecopyresampled($newImage, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        // Sauvegarder selon le format original
        $saved = false;
        switch ($mimeType) {
            case 'image/jpeg':
            case 'image/jpg':
                $saved = imagejpeg($newImage, $targetPath, 85);
                break;
            case 'image/png':
                $saved = imagepng($newImage, $targetPath, 7); // Compression entre 0 et 9
                break;
            case 'image/webp':
                $saved = imagewebp($newImage, $targetPath, 80); // Qualité de 0 à 100
                break;
        }

        // Libérer la mémoire
        imagedestroy($sourceImage);
        imagedestroy($newImage);

        if (!$saved) {
            throw new Exception("Impossible d'enregistrer l'image finale sur le serveur.");
        }

        return $filename;
    }

    /**
     * Construit les données de pagination normalisées
     *
     * @param int $totalItems
     * @param int $currentPage
     * @param int $limit
     * @return array
     */
    public static function paginate(int $totalItems, int $currentPage, int $limit): array {
        $totalPages = $limit > 0 ? (int)ceil($totalItems / $limit) : 1;
        if ($totalPages < 1) {
            $totalPages = 1;
        }
        return [
            'total'       => $totalItems,
            'page'        => $currentPage,
            'limit'       => $limit,
            'total_pages' => $totalPages
        ];
    }
}
