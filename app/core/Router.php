<?php

class Router
{
    private $routes = [];
    private $controllerNamespace = '';

    public function addRoute($method, $path, $handler)
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'handler' => $handler
        ];
    }

    public function dispatch()
    {
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $method = $_SERVER['REQUEST_METHOD'];

        foreach ($this->routes as $route) {
            if ($route['method'] === $method) {
                $pattern = $this->convertPathToRegex($route['path']);
                if (preg_match($pattern, $path, $matches)) {
                    $params = array_slice($matches, 1);
                    return $this->callHandler($route['handler'], $params);
                }
            }
        }

        http_response_code(404);
        echo '404 Not Found';
    }

    private function convertPathToRegex($path)
    {
        $pattern = preg_replace('/\{[^}]+\}/', '([^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    private function callHandler($handler, $params = [])
    {
        if (is_string($handler)) {
            // Формат: "ControllerName@methodName" или "ControllerName::methodName"
            if (strpos($handler, '@') !== false) {
                list($controllerName, $methodName) = explode('@', $handler);
            } elseif (strpos($handler, '::') !== false) {
                list($controllerName, $methodName) = explode('::', $handler);
            } else {
                throw new Exception('Invalid handler format');
            }

            $controllerClass = $this->controllerNamespace . $controllerName;
            
            if (!class_exists($controllerClass)) {
                throw new Exception("Controller $controllerClass not found");
            }

            $controller = new $controllerClass();
            
            if (!method_exists($controller, $methodName)) {
                throw new Exception("Method $methodName not found in controller $controllerClass");
            }

            return call_user_func_array([$controller, $methodName], $params);
        }

        if (is_callable($handler)) {
            return call_user_func_array($handler, $params);
        }

        throw new Exception('Invalid handler');
    }

    public function loadRoutes($file)
    {
        if (file_exists($file)) {
            $routes = require $file;
            foreach ($routes as $route) {
                list($method, $path, $handler) = $route;
                $this->addRoute($method, $path, $handler);
            }
        }
    }
}
?>