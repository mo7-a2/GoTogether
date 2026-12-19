<?php
/**
 * GoTogether — Router
 * Path: app/Core/Router.php
 *
 * Responsibility: route registration (GET/POST with {param} placeholders and
 * optional middleware lists) and dispatch of the current request to the matching
 * controller action. Unknown routes produce a 404 (JSON for /api/*).
 *
 * Route-registration rule (v2.1): a route is registered only when its handler
 * actually exists; unregistered URLs return 404 instead of fatal errors.
 *
 * Dependencies: Request, Response, ErrorHandler, middleware classes.
 */

declare(strict_types=1);

namespace App\Core;

use Throwable;

class Router
{
    /** @var array<int, array{method:string, pattern:string, regex:string, handler:string, middleware:array}> */
    private array $routes = [];

    public function get(string $pattern, string $handler, array $middleware = []): void
    {
        $this->add('GET', $pattern, $handler, $middleware);
    }

    public function post(string $pattern, string $handler, array $middleware = []): void
    {
        $this->add('POST', $pattern, $handler, $middleware);
    }

    private function add(string $method, string $pattern, string $handler, array $middleware): void
    {
        // Convert /path/{id} to a named regex group.
        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[0-9]+)', $pattern);
        $regex = '#^' . $regex . '$#';

        $this->routes[] = [
            'method'     => $method,
            'pattern'    => $pattern,
            'regex'      => $regex,
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    /** Returns the registered routes (used by tests and future route listing). */
    public function routes(): array
    {
        return $this->routes;
    }

    public function dispatch(): void
    {
        $request = new Request();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $request->method()) {
                continue;
            }
            if (preg_match($route['regex'], $request->path(), $matches) !== 1) {
                continue;
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = (int)$value; // route ids are integers in this project
                }
            }

            // Authorization first (deny early), then CSRF on state-changing requests.
            $this->runMiddleware($route['middleware'], $request);

            if ($request->isPost()) {
                Csrf::guard($request);
            }

            [$controllerClass, $action] = $this->resolveHandler($route['handler']);
            $controller = new $controllerClass();
            $controller->{$action}($request, ...array_values($params));
            return;
        }

        $this->notFound($request);
    }

    /**
     * Run the route's middleware chain. A middleware class is any class with a
     * static handle(Request $r): void that throws/redirects on failure. P1 ships
     * no middleware yet; the chain is here so P2 can add classes without touching
     * the router.
     */
    private function runMiddleware(array $middleware, Request $request): void
    {
        foreach ($middleware as $entry) {
            // Two supported forms:
            //   'Class\Name'                      → handle($request)
            //   ['Class\Name', 'role1', 'role2']  → handle($request, 'role1', 'role2')
            if (is_array($entry)) {
                $class = array_shift($entry);
                if (class_exists($class) && method_exists($class, 'handle')) {
                    $class::handle($request, ...$entry);
                }
                continue;
            }
            if (is_string($entry) && class_exists($entry) && method_exists($entry, 'handle')) {
                $entry::handle($request);
            }
        }
    }

    private function resolveHandler(string $handler): array
    {
        if (!str_contains($handler, '@')) {
            throw new \RuntimeException('Invalid route handler format: ' . $handler);
        }
        [$class, $action] = explode('@', $handler, 2);
        $fqcn = 'App\\Controllers\\' . $class;
        return [$fqcn, $action];
    }

    private function notFound(Request $request): void
    {
        if (str_starts_with($request->path(), '/api/')) {
            Response::json(['success' => false, 'data' => null, 'message' => 'Not found', 'errors' => null], 404);
            return;
        }
        http_response_code(404);
        View::renderError('404', ['title' => 'Page not found']);
    }
}
