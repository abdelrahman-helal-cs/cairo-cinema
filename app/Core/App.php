<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Application bootstrap: autoloading, configuration, session and routing.
 */
final class App
{
    /** @var string URL path the app is served from, e.g. /cinema */
    public static $base = '';

    /**
     * Register the autoloader and load configuration. Used by the web front controller
     * and by the command line scripts (jobs, tests).
     */
    public static function boot(): void
    {
        self::registerAutoloader();
        Config::load(APP_ROOT . '/config/config.php');
        date_default_timezone_set((string) Config::get('app.timezone', 'Africa/Cairo'));
    }

    public static function run(): void
    {
        self::boot();
        self::startSession();

        $scriptName = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '/index.php';
        self::$base = rtrim(str_replace('/index.php', '', $scriptName), '/');

        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
        $uri    = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
        $path   = parse_url($uri, PHP_URL_PATH);
        if (!is_string($path)) {
            $path = '/';
        }
        if (self::$base !== '' && strpos($path, self::$base) === 0) {
            $path = substr($path, strlen(self::$base));
        }
        if ($path === '' || $path === false) {
            $path = '/';
        }
        // PATH_INFO style URL (/index.php/movies) also works without mod_rewrite
        if (strpos($path, '/index.php') === 0) {
            $path = substr($path, strlen('/index.php'));
            if ($path === '') {
                $path = '/';
            }
        }

        $router = new Router();
        require APP_ROOT . '/config/routes.php';

        try {
            $router->dispatch($method, $path);
        } catch (\PDOException $e) {
            self::fail('Database error', $e);
        } catch (\Throwable $e) {
            self::fail('Application error', $e);
        }
    }

    private static function registerAutoloader(): void
    {
        spl_autoload_register(static function (string $class): void {
            if (strpos($class, 'App\\') !== 0) {
                return;
            }
            $relative = str_replace('\\', '/', substr($class, 4));
            $file     = APP_ROOT . '/app/' . $relative . '.php';
            if (is_file($file)) {
                require $file;
            }
        });

        require_once APP_ROOT . '/app/Support/helpers.php';
    }

    private static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => $secure,
        ]);
        session_name('CINEMASESS');
        session_start();
    }

    private static function fail(string $title, \Throwable $e): void
    {
        http_response_code(500);
        $debug = (bool) Config::get('app.debug', false);
        if ($debug) {
            echo '<!doctype html><html><head><meta charset="utf-8"><title>' . htmlspecialchars($title)
                . '</title><style>body{font-family:system-ui;padding:32px;background:#14161c;color:#e8eaf0}pre{background:#1d2029;padding:16px;border-radius:8px;overflow:auto;color:#ffb4b4}</style></head><body>';
            echo '<h1>' . htmlspecialchars($title) . '</h1><p>' . htmlspecialchars($e->getMessage()) . '</p>';
            echo '<pre>' . htmlspecialchars($e->getFile() . ':' . $e->getLine() . "\n\n" . $e->getTraceAsString()) . '</pre>';
            echo '</body></html>';
            return;
        }
        echo '<!doctype html><html><head><meta charset="utf-8"><title>' . htmlspecialchars($title) . '</title></head><body>';
        echo '<h1>' . htmlspecialchars($title) . '</h1><p>Please check config/config.php and that the database was imported.</p></body></html>';
    }
}
