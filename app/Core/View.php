<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    /**
     * Render a template inside the shared layout.
     *
     * @param array<string,mixed> $data
     */
    public static function render(string $template, array $data = []): void
    {
        $data['authUser'] = Auth::user();
        $data['appName']  = (string) Config::get('app.name', 'Cinema');
        $data['flashes']  = Flash::pull();

        $viewFile = APP_ROOT . '/app/Views/' . $template . '.php';
        if (!is_file($viewFile)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        require APP_ROOT . '/app/Views/layout.php';
    }

    /**
     * Render a template without the layout (used for ticket print pages and fragments).
     *
     * @param array<string,mixed> $data
     */
    public static function partial(string $template, array $data = []): string
    {
        $viewFile = APP_ROOT . '/app/Views/' . $template . '.php';
        extract($data, EXTR_SKIP);
        ob_start();
        require $viewFile;
        return (string) ob_get_clean();
    }
}
