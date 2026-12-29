<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    /**
     * @param array<string,mixed> $data
     */
    protected function view(string $template, array $data = []): void
    {
        View::render($template, $data);
    }

    /**
     * @param mixed $data
     */
    protected function json($data): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }

    /**
     * @param mixed $default
     * @return mixed
     */
    protected function input(string $key, $default = null)
    {
        if (isset($_POST[$key])) {
            return is_string($_POST[$key]) ? trim($_POST[$key]) : $_POST[$key];
        }
        if (isset($_GET[$key])) {
            return is_string($_GET[$key]) ? trim($_GET[$key]) : $_GET[$key];
        }
        return $default;
    }

    protected function redirect(string $path): void
    {
        redirect($path);
    }

    protected function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            echo 'Method not allowed';
            exit;
        }
        Csrf::verify();
    }

    /**
     * @param array<string,string|null> $params
     */
    protected function intParam(array $params, string $key): int
    {
        return isset($params[$key]) ? (int) $params[$key] : 0;
    }
}
