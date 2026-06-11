<?php
// Manual router. Reads $_SERVER['REQUEST_URI'] and $_SERVER['REQUEST_METHOD'],
// finds the matching route, and calls the right controller method.
// No framework needed — just string matching and calling functions.

namespace App;

class Router
{
    // Routes stored as: ['GET']['/api/matches'] = [ControllerClass, 'methodName']
    private array $routes = [];

    // Register a GET route
    public function get(string $path, array $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    // Register a POST route
    public function post(string $path, array $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    // Register a PUT route
    public function put(string $path, array $handler): void
    {
        $this->routes['PUT'][$path] = $handler;
    }

    // Register a DELETE route
    public function delete(string $path, array $handler): void
    {
        $this->routes['DELETE'][$path] = $handler;
    }

    // Match the current request to a route and call the handler
    public function resolve(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        // Handle OPTIONS preflight for CORS
        if ($method === 'OPTIONS') {
            http_response_code(204);
            return;
        }

        // Try exact match first
        if (isset($this->routes[$method][$uri])) {
            $this->callHandler($this->routes[$method][$uri]);
            return;
        }

        // Try pattern matching for dynamic routes like /api/matches/{id}/accept
        foreach ($this->routes[$method] ?? [] as $routePath => $handler) {
            $pattern = $this->convertToRegex($routePath);
            if (preg_match($pattern, $uri, $matches)) {
                // Remove the full match, keep only named groups
                array_shift($matches);
                $this->callHandler($handler, $matches);
                return;
            }
        }

        // No route matched — 404
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Route not found',
        ]);
    }

    // Convert route pattern to regex: /api/matches/{id} → /api\/matches\/(\w+)/
    private function convertToRegex(string $path): string
    {
        $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    // Call the controller method
    private function callHandler(array $handler, array $params = []): void
    {
        [$controllerClass, $method] = $handler;
        $controller = new $controllerClass();
        $controller->$method($params);
    }
}