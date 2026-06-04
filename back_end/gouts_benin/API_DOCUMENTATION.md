# 📖 Documentation de l'API - Goûts du Bénin

Bienvenue sur la documentation de l'API de **Goûts du Bénin**, le blog culinaire béninois. Cette API permet de gérer les recettes, les commentaires, les notes, les favoris, les catégories de recettes et l'authentification des utilisateurs.

---

## 📌 Table des matières

1. [Authentification](#-authentification)
2. [🔐 Authentification & Profil](#-authentification--profil)
   - [Inscription](#post-authinscription)
   - [Connexion](#post-authconnexion)
   - [Profil](#get-authprofil)
3. [🍲 Recettes](#-recettes)
   - [Liste des recettes (filtrée & paginée)](#get-recettes)
   - [Top recettes](#get-recettes-top)
   - [Détail d'une recette](#get-recettesslug)
   - [Créer une recette](#post-recettes)
   - [Modifier une recette](#put-recettesid)
   - [Supprimer une recette](#delete-recettesid)
4. [💬 Commentaires](#-commentaires)
   - [Liste des commentaires d'une recette](#get-commentairesid_recette)
   - [Ajouter un commentaire](#post-commentaires)
   - [Modérer un commentaire](#put-commentairesidmoderer)
5. [⭐ Notes](#-notes)
   - [Noter une recette](#post-notes)
6. [❤️ Favoris](#%EF%B8%8F-favoris)
   - [Ajouter/Retirer des favoris](#post-favoris)
   - [Liste de mes favoris](#get-favoris)
7. [📂 Catégories](#-catégories)
   - [Liste des catégories](#get-categories)
8. [🚫 Codes de réponse HTTP](#-codes-de-réponse-http)

---

## 🔑 Authentification

Les routes marquées avec **[JWT Requis]** exigent de s'authentifier au préalable. L'authentification repose sur des jetons de sécurité **JSON Web Tokens (JWT)**.

Lorsqu'un utilisateur se connecte avec succès via `/api/auth/connexion`, un jeton lui est attribué dans le corps de réponse.
Pour chaque appel ultérieur nécessitant une authentification, vous devez passer ce jeton dans les en-têtes HTTP sous la forme :

```http
Authorization: Bearer <votre_jeton_jwt>
```

Si le jeton est absent, expiré ou altéré, l'API renverra un code d'erreur `401 Unauthorized`.

---

## 🔐 Authentification & Profil

### POST `/auth/inscription`
Permet à un nouvel utilisateur de s'enregistrer.

- **Authentification requise :** Non
- **Paramètres du corps (JSON ou Form) :**
  | Champ | Type | Obligatoire | Description |
  | :--- | :--- | :--- | :--- |
  | `nom` | String | Oui | Pseudo ou nom de l'utilisateur |
  | `email` | String | Oui | Adresse mail (doit être unique) |
  | `mot_de_passe` | String | Oui | Mot de passe (min 6 caractères) |

#### Exemple de requête (curl)
```bash
curl -X POST http://localhost/gouts_benin/api/auth/inscription \
  -H "Content-Type: application/json" \
  -d '{"nom": "Koffi", "email": "koffi@gouts.bj", "mot_de_passe": "supersecret"}'
```

#### Réponse de succès (201 Created)
```json
{
  "success": true,
  "data": {
    "id": 5,
    "nom": "Koffi",
    "email": "koffi@gouts.bj",
    "role": "utilisateur"
  },
  "message": "Utilisateur inscrit avec succès."
}
```

#### Réponses d'erreur possibles
- **400 Bad Request** (Champs manquants ou format email invalide)
```json
{
  "success": false,
  "data": null,
  "message": "Les champs nom, email et mot_de_passe sont obligatoires."
}
```
- **400 Bad Request** (Email déjà utilisé)
```json
{
  "success": false,
  "data": null,
  "message": "Cette adresse email est déjà utilisée."
}
```

---

### POST `/auth/connexion`
Permet à un utilisateur de se connecter pour obtenir son jeton JWT.

- **Authentification requise :** Non
- **Paramètres du corps (JSON ou Form) :**
  | Champ | Type | Obligatoire | Description |
  | :--- | :--- | :--- | :--- |
  | `email` | String | Oui | Adresse mail |
  | `mot_de_passe` | String | Oui | Mot de passe |

#### Exemple de requête (curl)
```bash
curl -X POST http://localhost/gouts_benin/api/auth/connexion \
  -H "Content-Type: application/json" \
  -d '{"email": "koffi@gouts.bj", "mot_de_passe": "supersecret"}'
```

#### Réponse de succès (200 OK)
```json
{
  "success": true,
  "data": {
    "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
    "user": {
      "id": 5,
      "nom": "Koffi",
      "email": "koffi@gouts.bj",
      "role": "utilisateur"
    }
  },
  "message": "Connexion réussie."
}
```

#### Réponses d'erreur possibles
- **401 Unauthorized** (Identifiants invalides)
```json
{
  "success": false,
  "data": null,
  "message": "Identifiants incorrects."
}
```

---

### GET `/auth/profil`
Récupère les informations de profil de l'utilisateur connecté.

- **Authentification requise :** **Oui [JWT Requis]**

#### Exemple de requête (curl)
```bash
curl -X GET http://localhost/gouts_benin/api/auth/profil \
  -H "Authorization: Bearer <votre_jeton_jwt>"
```

#### Réponse de succès (200 OK)
```json
{
  "success": true,
  "data": {
    "id": 5,
    "nom": "Koffi",
    "email": "koffi@gouts.bj",
    "role": "utilisateur"
  },
  "message": "Profil récupéré avec succès."
}
```

#### Réponses d'erreur possibles
- **401 Unauthorized** (Token absent ou expiré)
```json
{
  "success": false,
  "data": null,
  "message": "Jeton d'authentification invalide ou expiré."
}
```

---

## 🍲 Recettes

### GET `/recettes`
Retourne la liste paginée et filtrée des recettes publiées.

- **Authentification requise :** Non
- **Paramètres de requête (Query params) :**
  | Paramètre | Type | Obligatoire | Valeur par défaut | Description |
  | :--- | :--- | :--- | :--- | :--- |
  | `page` | Integer | Non | `1` | Page de résultats à afficher |
  | `limit` | Integer | Non | `12` | Nombre maximal de recettes par page |
  | `categorie` | String/Int| Non | - | Filtre par ID de catégorie ou Slug de catégorie |
  | `difficulte` | String | Non | - | Filtre par difficulté (ex: `facile`, `moyen`, `difficile`) |
  | `q` | String | Non | - | Terme de recherche FULLTEXT sur titre, description, ingrédients |

#### Exemple de requête (curl)
```bash
curl -X GET "http://localhost/gouts_benin/api/recettes?page=1&limit=2&difficulte=facile"
```

#### Réponse de succès (200 OK)
```json
{
  "success": true,
  "data": {
    "recettes": [
      {
        "id": 1,
        "titre": "Yovo Doko",
        "slug": "yovo-doko",
        "description": "Beignets béninois croustillants à l'extérieur.",
        "ingredients": "Farine, levure, sucre...",
        "etapes": "Mélanger, laisser poser, frire.",
        "difficulte": "facile",
        "temps_prep": 15,
        "temps_cuisson": 10,
        "portion": 4,
        "image": "yovo_doko.jpg",
        "id_categorie": 1,
        "id_auteur": 2,
        "statut": "publie",
        "note_moyenne": 4.5,
        "nb_notes": 12
      }
    ],
    "pagination": {
      "total": 1,
      "page": 1,
      "limit": 2,
      "total_pages": 1
    }
  },
  "message": "Recettes récupérées avec succès."
}
```

---

### GET `/recettes/top`
Retourne la liste des recettes les mieux notées de la plateforme.

- **Authentification requise :** Non
- **Paramètres de requête (Query params) :**
  | Paramètre | Type | Obligatoire | Valeur par défaut | Description |
  | :--- | :--- | :--- | :--- | :--- |
  | `limit` | Integer | Non | `10` | Nombre maximum de recettes retournées |

#### Exemple de requête (curl)
```bash
curl -X GET "http://localhost/gouts_benin/api/recettes/top?limit=3"
```

#### Réponse de succès (200 OK)
```json
{
  "success": true,
  "data": [
    {
      "id": 2,
      "titre": "Amiwo au poulet",
      "slug": "amiwo-au-poulet",
      "note_moyenne": 4.9,
      "nb_notes": 25,
      "image": "amiwo.jpg"
    }
  ],
  "message": "Top recettes récupérées avec succès."
}
```

---

### GET `/recettes/{slug}`
Retourne le détail d'une recette à partir de son slug unique.

- **Authentification requise :** Non
- **Paramètres d'URL (Path) :**
  | Paramètre | Type | Obligatoire | Description |
  | :--- | :--- | :--- | :--- |
  | `slug` | String | Oui | Slug unique de la recette recherchée |

#### Exemple de requête (curl)
```bash
curl -X GET http://localhost/gouts_benin/api/recettes/amiwo-au-poulet
```

#### Réponse de succès (200 OK)
```json
{
  "success": true,
  "data": {
    "id": 2,
    "titre": "Amiwo au poulet",
    "slug": "amiwo-au-poulet",
    "description": "Pâte rouge à base de farine de maïs.",
    "ingredients": "Farine de maïs, tomates, ail, poulet...",
    "etapes": "Préparer le bouillon, mélanger la farine...",
    "difficulte": "moyen",
    "temps_prep": 30,
    "temps_cuisson": 45,
    "portion": 6,
    "image": "amiwo.jpg",
    "id_categorie": 2,
    "id_auteur": 2,
    "statut": "publie",
    "note_moyenne": 4.9,
    "nb_notes": 25
  },
  "message": "Détail de la recette récupéré avec succès."
}
```

#### Réponses d'erreur possibles
- **404 Not Found** (La recette n'existe pas ou n'est pas encore publiée)
```json
{
  "success": false,
  "data": null,
  "message": "Recette introuvable ou non publiée."
}
```

---

### POST `/recettes`
Crée une nouvelle recette. La recette est créée avec le statut `en_attente`.

- **Authentification requise :** **Oui [JWT Requis]**
- **Format de requête :** `multipart/form-data` (requis pour envoyer un fichier d'image)
- **Paramètres du corps :**
  | Champ | Type | Obligatoire | Description |
  | :--- | :--- | :--- | :--- |
  | `titre` | String | Oui | Titre de la recette |
  | `description` | String | Oui | Courte description introductive |
  | `ingredients` | String | Oui | Ingrédients requis |
  | `etapes` | String | Oui | Étapes de préparation textuelles |
  | `difficulte` | String | Non | Difficulté (`facile`, `moyen`, `difficile`) |
  | `temps_prep` | Integer | Non | Temps de préparation en minutes (ex: 20) |
  | `temps_cuisson`| Integer | Non | Temps de cuisson en minutes (ex: 15) |
  | `portion` | Integer | Non | Nombre de personnes |
  | `id_categorie` | Integer | Oui | ID de la catégorie associée |
  | `image` | File | Non | Fichier d'image (JPEG, PNG ou WEBP) max 5 Mo |

> [!TIP]
> L'image envoyée est automatiquement validée et redimensionnée à un maximum de **800px** de côté pour économiser de la bande passante.

#### Exemple de requête (curl)
```bash
curl -X POST http://localhost/gouts_benin/api/recettes \
  -H "Authorization: Bearer <votre_jeton_jwt>" \
  -F "titre=Atassi" \
  -F "description=Mélange de riz et haricots béninois." \
  -F "ingredients=Riz, haricots, piment..." \
  -F "etapes=Cuire les haricots puis ajouter le riz..." \
  -F "difficulte=facile" \
  -F "id_categorie=2" \
  -F "image=@/chemin/vers/image.jpg"
```

#### Réponse de succès (201 Created)
```json
{
  "success": true,
  "data": {
    "id": 8,
    "titre": "Atassi",
    "slug": "atassi",
    "image": "647f3b89012cd.jpg",
    "id_categorie": 2,
    "statut": "en_attente"
  },
  "message": "Recette créée avec succès et en attente de validation."
}
```

---

### PUT `/recettes/{id}`
Modifie une recette appartenant à l'utilisateur authentifié. Suite à une modification, la recette repasse au statut `en_attente` de modération.

- **Authentification requise :** **Oui [JWT Requis]**
- **Paramètres d'URL (Path) :**
  | Paramètre | Type | Obligatoire | Description |
  | :--- | :--- | :--- | :--- |
  | `id` | Integer | Oui | Identifiant numérique de la recette à modifier |

- **Mécanisme Surcharge Multipart :** Pour uploader une nouvelle image, comme les serveurs PHP ne décodent pas nativement les requêtes PUT multipart, vous pouvez envoyer une requête `POST` avec le champ additionnel `_method=PUT` ou l'en-tête `X-HTTP-Method-Override: PUT`.

#### Exemple de requête avec image (curl)
```bash
curl -X POST http://localhost/gouts_benin/api/recettes/8 \
  -H "Authorization: Bearer <votre_jeton_jwt>" \
  -F "_method=PUT" \
  -F "titre=Atassi de Cotonou" \
  -F "description=Recette revisitée." \
  -F "image=@/chemin/vers/nouvelle_image.jpg"
```

#### Réponse de succès (200 OK)
```json
{
  "success": true,
  "data": {
    "id": 8,
    "titre": "Atassi de Cotonou",
    "slug": "atassi-de-cotonou",
    "image": "647f3caef1234.jpg",
    "id_categorie": 2,
    "statut": "en_attente"
  },
  "message": "Recette modifiée avec succès. Elle est en attente de modération."
}
```

#### Réponses d'erreur possibles
- **403 Forbidden** (Tentative de modification d'une recette appartenant à quelqu'un d'autre)
```json
{
  "success": false,
  "data": null,
  "message": "Vous ne pouvez modifier que vos propres recettes."
}
```

---

### DELETE `/recettes/{id}`
Supprime définitivement une recette de la base de données (et son fichier image physique).
*Autorisé pour l'auteur de la recette ou un compte administrateur.*

- **Authentification requise :** **Oui [JWT Requis]**
- **Paramètres d'URL (Path) :**
  | Paramètre | Type | Obligatoire | Description |
  | :--- | :--- | :--- | :--- |
  | `id` | Integer | Oui | Identifiant unique de la recette |

#### Exemple de requête (curl)
```bash
curl -X DELETE http://localhost/gouts_benin/api/recettes/8 \
  -H "Authorization: Bearer <votre_jeton_jwt>"
```

#### Réponse de succès (200 OK)
```json
{
  "success": true,
  "data": null,
  "message": "Recette supprimée avec succès."
}
```

---

## 💬 Commentaires

### GET `/commentaires/{id_recette}`
Retourne la liste des commentaires approuvés pour une recette donnée.

- **Authentification requise :** Non
- **Paramètres d'URL (Path) :**
  | Paramètre | Type | Obligatoire | Description |
  | :--- | :--- | :--- | :--- |
  | `id_recette` | Integer | Oui | Identifiant unique de la recette |

#### Exemple de requête (curl)
```bash
curl -X GET http://localhost/gouts_benin/api/commentaires/2
```

#### Réponse de succès (200 OK)
```json
{
  "success": true,
  "data": [
    {
      "id": 12,
      "id_recette": 2,
      "id_utilisateur": 5,
      "nom_utilisateur": "Koffi",
      "contenu": "Très bonne recette d'Amiwo, merci !",
      "created_at": "2026-06-03 12:45:00"
    }
  ],
  "message": "Commentaires approuvés récupérés avec succès."
}
```

---

### POST `/commentaires`
Ajoute un commentaire sur une recette. Le commentaire est inséré avec le statut `en_attente`.

- **Authentification requise :** **Oui [JWT Requis]**
- **Paramètres du corps (JSON ou Form) :**
  | Champ | Type | Obligatoire | Description |
  | :--- | :--- | :--- | :--- |
  | `id_recette` | Integer | Oui | Identifiant unique de la recette |
  | `contenu` | String | Oui | Texte du commentaire |

#### Exemple de requête (curl)
```bash
curl -X POST http://localhost/gouts_benin/api/commentaires \
  -H "Authorization: Bearer <votre_jeton_jwt>" \
  -H "Content-Type: application/json" \
  -d '{"id_recette": 2, "contenu": "Excellente recette, je recommande !"}'
```

#### Réponse de succès (201 Created)
```json
{
  "success": true,
  "data": {
    "id": 13,
    "id_recette": 2,
    "id_utilisateur": 5,
    "contenu": "Excellente recette, je recommande !",
    "statut": "en_attente"
  },
  "message": "Commentaire ajouté avec succès. Il apparaîtra après validation par un modérateur."
}
```

---

### PUT `/commentaires/{id}/moderer`
Permet à un administrateur d'approuver ou de rejeter un commentaire.

- **Authentification requise :** **Oui [JWT Admin Uniquement]**
- **Paramètres d'URL (Path) :**
  | Paramètre | Type | Obligatoire | Description |
  | :--- | :--- | :--- | :--- |
  | `id` | Integer | Oui | Identifiant unique du commentaire |

- **Paramètres du corps (JSON ou Form) :**
  | Champ | Type | Obligatoire | Valeur autorisée | Description |
  | :--- | :--- | :--- | :--- | :--- |
  | `statut` | String | Oui | `approuve` ou `rejete` | Choix de modération |

#### Exemple de requête (curl)
```bash
curl -X PUT http://localhost/gouts_benin/api/commentaires/13/moderer \
  -H "Authorization: Bearer <votre_jeton_jwt_admin>" \
  -H "Content-Type: application/json" \
  -d '{"statut": "approuve"}'
```

#### Réponse de succès (200 OK)
```json
{
  "success": true,
  "data": {
    "id": 13,
    "statut": "approuve"
  },
  "message": "Le commentaire a été modéré avec succès."
}
```

#### Réponses d'erreur possibles
- **403 Forbidden** (L'utilisateur connecté n'est pas admin)
```json
{
  "success": false,
  "data": null,
  "message": "Accès restreint aux administrateurs."
}
```

---

## ⭐ Notes

### POST `/notes`
Attribue une note entre 1 et 5 à une recette. Si l'utilisateur a déjà noté cette recette, sa note est mise à jour (Upsert).

- **Authentification requise :** **Oui [JWT Requis]**
- **Paramètres du corps (JSON ou Form) :**
  | Champ | Type | Obligatoire | Valeur autorisée | Description |
  | :--- | :--- | :--- | :--- | :--- |
  | `id_recette` | Integer | Oui | - | Identifiant unique de la recette |
  | `note` | Integer | Oui | `1`, `2`, `3`, `4`, `5` | Note de satisfaction |

> [!NOTE]
> Le calcul automatique de la note moyenne (`note_moyenne`) et du nombre total de notes (`nb_notes`) s'effectue automatiquement sur la table `recettes` via un trigger SQL à chaque insertion/mise à jour.

#### Exemple de requête (curl)
```bash
curl -X POST http://localhost/gouts_benin/api/notes \
  -H "Authorization: Bearer <votre_jeton_jwt>" \
  -H "Content-Type: application/json" \
  -d '{"id_recette": 2, "note": 5}'
```

#### Réponse de succès (200 OK)
```json
{
  "success": true,
  "data": {
    "id_utilisateur": 5,
    "id_recette": 2,
    "note": 5
  },
  "message": "Votre note a été enregistrée avec succès."
}
```

---

## ❤️ Favoris

### POST `/favoris`
Ajoute ou retire (Toggle) une recette de la liste des favoris de l'utilisateur connecté.

- **Authentification requise :** **Oui [JWT Requis]**
- **Paramètres du corps (JSON ou Form) :**
  | Champ | Type | Obligatoire | Description |
  | :--- | :--- | :--- | :--- |
  | `id_recette` | Integer | Oui | Identifiant unique de la recette |

#### Exemple de requête (curl)
```bash
curl -X POST http://localhost/gouts_benin/api/favoris \
  -H "Authorization: Bearer <votre_jeton_jwt>" \
  -H "Content-Type: application/json" \
  -d '{"id_recette": 2}'
```

#### Réponse de succès (Ajout aux favoris - 200 OK)
```json
{
  "success": true,
  "data": {
    "id_recette": 2,
    "status": "added"
  },
  "message": "Recette ajoutée à vos favoris."
}
```

#### Réponse de succès (Retrait des favoris - 200 OK)
```json
{
  "success": true,
  "data": {
    "id_recette": 2,
    "status": "removed"
  },
  "message": "Recette retirée de vos favoris."
}
```

---

### GET `/favoris`
Retourne toutes les recettes actuellement marquées comme favorites par l'utilisateur.

- **Authentification requise :** **Oui [JWT Requis]**

#### Exemple de requête (curl)
```bash
curl -X GET http://localhost/gouts_benin/api/favoris \
  -H "Authorization: Bearer <votre_jeton_jwt>"
```

#### Réponse de succès (200 OK)
```json
{
  "success": true,
  "data": [
    {
      "id": 2,
      "titre": "Amiwo au poulet",
      "slug": "amiwo-au-poulet",
      "description": "Pâte rouge à base de farine de maïs.",
      "image": "amiwo.jpg",
      "note_moyenne": 4.9,
      "nb_notes": 25
    }
  ],
  "message": "Liste de vos favoris récupérée avec succès."
}
```

---

## 📂 Catégories

### GET `/categories`
Retourne la liste de toutes les catégories enregistrées dans le système.

- **Authentification requise :** Non

#### Exemple de requête (curl)
```bash
curl -X GET http://localhost/gouts_benin/api/categories
```

#### Réponse de succès (200 OK)
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "nom": "Entrées",
      "slug": "entrees"
    },
    {
      "id": 2,
      "nom": "Plats",
      "slug": "plats"
    },
    {
      "id": 3,
      "nom": "Desserts",
      "slug": "desserts"
    }
  ],
  "message": "Liste des catégories récupérée avec succès."
}
```

---

## 🚫 Codes de réponse HTTP

L'API utilise les codes HTTP standard suivants pour signaler le succès ou l'échec d'une requête :

| Code | Statut | Signification |
| :--- | :--- | :--- |
| **200** | OK | La requête s'est déroulée avec succès. |
| **201** | Created | La ressource a été créée avec succès (ex: utilisateur inscrit, recette ajoutée). |
| **400** | Bad Request | Paramètres invalides, incomplets ou mal formatés. |
| **401** | Unauthorized | Authentification requise ou jeton JWT non valide/expiré. |
| **403** | Forbidden | Droits insuffisants pour accéder à la ressource (ex: non propriétaire ou non admin). |
| **404** | Not Found | La ressource demandée n'existe pas (ex: recette, commentaire ou route incorrecte). |
| **500** | Internal Server Error | Une erreur interne inattendue s'est produite sur le serveur. |
