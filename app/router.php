<?php
$routes = require_once 'routes.php';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
foreach ($routes as $route) {
    [$routeMethod, $routePath, $handler] = $route;
    if ($routeMethod === $method) {
        $pattern = preg_replace('/\{[^}]+\}/', '([^/]+)', $routePath);
        $pattern = '#^' . $pattern . '$#';
        if (preg_match($pattern, $path, $matches)) {
            require_once __DIR__ . '/handlers.php';
            $params = array_slice($matches, 1);
            call_user_func_array($handler, $params);
            exit;
        }
    }
}
http_response_code(404);
echo '404 Not Found';
?>