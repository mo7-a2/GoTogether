<?php
/**
 * GoTogether — View renderer
 * Path: app/Core/View.php
 *
 * Responsibility: turn a template (app/Views/<name>.php) plus data into HTML,
 * optionally wrapped in a layout (app/Views/layouts/<layout>.php). Templates are
 * plain PHP but must only print through e() for dynamic values.
 *
 * Dependencies: none beyond the e() helper from bootstrap.php.
 */

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class View
{
    public static function render(string $template, array $data = [], string $layout = 'app', int $status = 200): void
    {
        http_response_code($status);

        /** @var array $data accessible to both template and layout */
        $content = self::capture(app_path('app/Views/' . $template . '.php'), $data);
        $data['content'] = $content;

        $layoutFile = app_path('app/Views/layouts/' . $layout . '.php');
        echo self::capture($layoutFile, $data);
    }

    public static function renderError(string $code, array $data = []): void
    {
        $status = (int)preg_replace('/\D/', '', $code) ?: 500;
        $data += ['authId' => Session::get('user_id'), 'authRole' => Session::get('role'), 'authName' => Session::get('full_name')];
        self::render('errors/' . $code, $data, 'app', $status);
        exit; // stop here so a denied request never reaches the controller
    }

    /** Render a template to a string. Exceptions inside views bubble up to ErrorHandler. */
    private static function capture(string $file, array $data): string
    {
        if (!is_file($file)) {
            throw new RuntimeException('View not found: ' . $file);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
        } finally {
            $output = ob_get_clean();
        }
        return (string)$output;
    }
}
