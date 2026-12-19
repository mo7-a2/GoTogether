<?php
/**
 * GoTogether — Base Controller
 * Path: app/Core/Controller.php
 *
 * Responsibility: shared conveniences — rendering views (with layout), redirects,
 * JSON responses, flash helpers. Business logic stays in models/services.
 *
 * Views always receive `flash`, `old` and `errors` (pulled one-shot from the
 * session) so every page can display them uniformly.
 *
 * Dependencies: View, Response, Session.
 */

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    /**
     * Render a view inside a layout. Controller-supplied $data is enriched with
     * flash messages and one-shot old input/errors; the template may pull more
     * via Session::pullOld()/pullErrors() when it owns the form.
     */
    protected function view(string $template, array $data = [], string $layout = 'app'): void
    {
        $data += [
            'flash'  => Session::pullFlash(),
            'authId' => Session::get('user_id'),
            'authRole' => Session::get('role'),
            'authName' => Session::get('full_name'),
        ];
        View::render($template, $data, $layout);
    }

    /** POST → redirect (PRG pattern). */
    protected function redirect(string $path): void
    {
        Response::redirect(url($path));
    }

    protected function json(mixed $data, int $status = 200, string $message = 'OK'): void
    {
        Response::ok($data, $message, $status);
    }
}
