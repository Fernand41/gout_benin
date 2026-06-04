<?php
/**
 * Routeur léger pour l'API REST
 */

class Router {
    private array $routes = [];

    /**
     * Enregistre une route générique
     *
     * @param string $method GET, POST, PUT, DELETE
     * @param string $path Exemple: /api/recettes/{slug}
     * @param array|callable $handler Tableau [NomClasse, NomMethode] ou fonction anonyme
     * @return void
     */
    public function addRoute(string $method, string $path, $handler): void {
        $this->routes[] = [
            'method'  => strtoupper($method),
            'path'    => $path,
            'handler' => $handler
        ];
    }

    /**
     * Raccourci pour requêtes GET
     */
    public function get(string $path, $handler): void {
        $this->addRoute('GET', $path, $handler);
    }

    /**
     * Raccourci pour requêtes POST
     */
    public function post(string $path, $handler): void {
        $this->addRoute('POST', $path, $handler);
    }

    /**
     * Raccourci pour requêtes PUT
     */
    public function put(string $path, $handler): void {
        $this->addRoute('PUT', $path, $handler);
    }

    /**
     * Raccourci pour requêtes DELETE
     */
    public function delete(string $path, $handler): void {
        $this->addRoute('DELETE', $path, $handler);
    }

    /**
     * Analyse l'URI demandée et distribue la requête au bon contrôleur
     *
     * @param string $requestedMethod Méthode HTTP (ex: GET, POST...)
     * @param string $requestedUri URI demandée (ex: /gouts_benin/api/recettes)
     * @return void
     */
    public function dispatch(string $requestedMethod, string $requestedUri): void {
        // Enlever les paramètres d'URL (?page=1...)
        $uriPath = parse_url($requestedUri, PHP_URL_PATH);

        // Retirer les slashes en trop et normaliser le format
        $uriPath = '/' . trim($uriPath, '/');
        $requestedMethod = strtoupper($requestedMethod);

        foreach ($this->routes as $route) {
            if ($route['method'] !== $requestedMethod) {
                continue;
            }

            // Convertir /api/recettes/{slug} en expression régulière : ^/api/recettes/(?P<slug>[^/]+)$
            $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $route['path']);
            // Rendre les slashes d'extrémités facultatifs et échapper les délimiteurs
            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $uriPath, $matches)) {
                // Filtrer pour ne garder que les paramètres nommés capturés
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                $handler = $route['handler'];

                if (is_array($handler) && count($handler) === 2) {
                    $controllerName = $handler[0];
                    $methodName = $handler[1];

                    if (class_exists($controllerName)) {
                        $controller = new $controllerName();
                        if (method_exists($controller, $methodName)) {
                            // PHP 8+ fait correspondre les clés associatives aux noms des paramètres de la fonction
                            call_user_func_array([$controller, $methodName], $params);
                            return;
                        }
                    }
                } elseif (is_callable($handler)) {
                    call_user_func_array($handler, $params);
                    return;
                }
            }
        }

        // Aucune route correspondante
        Response::notFound("La route demandée n'existe pas.");
    }
}
