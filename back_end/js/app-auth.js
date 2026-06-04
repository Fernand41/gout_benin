/**
 * app-auth.js - Gestionnaire d'authentification et requêtes API
 */

const API_BASE_URL = 'http://localhost/gout_benin/back_end/gouts_benin/api';
// Guard d'authentification : s'assurer que l'utilisateur est connecté
function checkAuthGuard() {
    const token = localStorage.getItem('jwt_token');
    const currentPage = window.location.pathname.split('/').pop();
    
    if (currentPage !== 'login.html' && !token) {
        window.location.href = 'login.html';
    }
}

// Lancer le guard immédiatement au chargement du script
checkAuthGuard();

/**
 * Effectue un appel API vers le backend "Goûts du Bénin"
 * 
 * @param {string} method Méthode HTTP (GET, POST, PUT, DELETE)
 * @param {string} endpoint Point d'accès de l'API (ex: '/recettes')
 * @param {object|FormData|null} body Corps de la requête
 * @param {boolean} isFormData Indique si les données sont au format FormData
 * @returns {Promise<any>} Données retournées par l'API
 */
async function apiRequest(method, endpoint, body = null, isFormData = false) {
    const token = localStorage.getItem('jwt_token');
    const headers = {};

    // Injecter le token JWT si disponible
    if (token) {
        headers['Authorization'] = `Bearer ${token}`;
    }

    // Définir le Content-Type si ce n'est pas du FormData (le navigateur le définit lui-même pour FormData)
    if (!isFormData) {
        headers['Content-Type'] = 'application/json';
    }

    const options = {
        method: method.toUpperCase(),
        headers: headers
    };

    if (body) {
        options.body = isFormData ? body : JSON.stringify(body);
    }

    // Afficher le loader s'il existe dans le document
    toggleLoader(true);

    try {
        const response = await fetch(`${API_BASE_URL}${endpoint}`, options);
        
        // Gérer le cas non autorisé (401)
        if (response.status === 401) {
            localStorage.removeItem('jwt_token');
            localStorage.removeItem('user_info');
            window.location.href = 'login.html';
            throw new Error("Authentification expirée ou requise.");
        }

        const result = await response.json();
        
        if (!result.success) {
            throw new Error(result.message || "Une erreur est survenue lors de l'appel API.");
        }

        return result.data;
    } catch (error) {
        console.error(`Erreur API [${method} ${endpoint}] :`, error);
        throw error;
    } finally {
        // Cacher le loader
        toggleLoader(false);
    }
}

/**
 * Gère l'affichage globale du loader spinner
 * @param {boolean} show 
 */
function toggleLoader(show) {
    const loader = document.getElementById('api-loader');
    if (loader) {
        loader.style.display = show ? 'flex' : 'none';
    }
}

/**
 * Déconnexion de l'utilisateur
 */
function logout() {
    localStorage.removeItem('jwt_token');
    localStorage.removeItem('user_info');
    window.location.href = 'login.html';
}

/**
 * Affiche une alerte Bootstrap 5 temporaire
 * @param {string} message Message à afficher
 * @param {string} type Type d'alerte ('success', 'danger', 'warning', 'info')
 */
function showAlert(message, type = 'info') {
    const alertContainer = document.getElementById('alert-container');
    if (!alertContainer) return;

    const alertHtml = `
        <div class="alert alert-${type} alert-dismissible fade show" role="alert">
            <i class="bi bi-${type === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill'} me-2"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    `;
    alertContainer.innerHTML = alertHtml;

    // Auto-suppression après 5 secondes
    setTimeout(() => {
        const activeAlert = alertContainer.querySelector('.alert');
        if (activeAlert) {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(activeAlert);
            bsAlert.close();
        }
    }, 5000);
}
