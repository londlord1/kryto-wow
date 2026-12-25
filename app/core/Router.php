<?php
class Router
{
    private array $routes = [];

    public function add(string $method, string $pattern, string $controller, string $action): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'controller' => $controller,
            'action' => $action,
        ];
    }

    public function dispatch(string $uri): void
    {
        $uri = parse_url($uri, PHP_URL_PATH);
        $method = $_SERVER['REQUEST_METHOD'];

        $this->add('GET', '/', 'Home', 'index');
        $this->add('GET', '/api/(.+)', 'Api', 'handle');

        foreach ($this->routes as $route) {
            $pattern = '#^' . $route['pattern'] . '$#';
            if (preg_match($pattern, $uri, $matches) && $route['method'] === $method) {
                array_shift($matches);
                $controllerClass = $route['controller'] . 'Controller';
                $controllerFile = __DIR__ . '/../controllers/' . $controllerClass . '.php';

                if (file_exists($controllerFile)) {
                    require_once $controllerFile;
                    $controller = new $controllerClass();
                    call_user_func_array([$controller, $route['action']], $matches);
                    return;
                }
            }
        }

        http_response_code(404);
        View::render('errors/404');
    }
}
