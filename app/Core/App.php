<?php
/**
 * GoTogether — Application kernel
 * Path: app/Core/App.php
 *
 * Responsibility: wires configuration, timezone, session, error handling, routes,
 * and the router together; exposes the run() loop used by public/index.php.
 *
 * Dependencies: Session, ErrorHandler, Router, routes/web.php, routes/api.php
 */

declare(strict_types=1);

namespace App\Core;

use Throwable;

class App
{
    private array $config;
    private Router $router;

    public function __construct(array $config)
    {
        $this->config = $config;
        $this->router = new Router();

        date_default_timezone_set((string)($config['timezone'] ?? 'Africa/Cairo'));

        ErrorHandler::register(
            (bool)($config['debug'] ?? false),
            app_path('storage/logs/app.log')
        );

        Session::start($config['session'] ?? []);

        // P2: tokens are now issued to forms/AJAX, so enforcement is switched on.
        Csrf::enable();
    }

    public function config(): array
    {
        return $this->config;
    }

    /**
     * Register all application routes and dispatch the current request.
     * Route files receive the Router instance and a reference to App for config.
     */
    public function run(): void
    {
        $router = $this->router;

        require app_path('routes/web.php');
        require app_path('routes/api.php');

        try {
            $router->dispatch();
        } catch (Throwable $e) {
            ErrorHandler::handle($e);
        }
    }
}
