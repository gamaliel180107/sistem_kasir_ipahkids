<?php
declare(strict_types=1);

namespace App\Core;

class Response
{
    public static function view(string $viewName, array $data = [], ?string $layout = 'layouts/main', int $status = 200): void
    {
        if (!headers_sent()) {
            http_response_code($status);
        }
        $viewsDir = dirname(__DIR__, 2) . '/views/';
        $viewPath = $viewsDir . $viewName . '.php';

        if (!file_exists($viewPath)) {
            self::abort(500, "View tidak ditemukan: {$viewName}");
            return;
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        if ($layout !== null) {
            $layoutPath = $viewsDir . $layout . '.php';
            if (file_exists($layoutPath)) {
                require $layoutPath;
                return;
            }
        }

        echo $content;
    }

    public static function json(array $payload, int $status = 200): void
    {
        if (!headers_sent()) {
            http_response_code($status);
        }
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }

    public static function redirect(string $path): void
    {
        header('Location: ' . $path);
        exit;
    }

    public static function abort(int $status, string $message): void
    {
        if (!headers_sent()) {
            http_response_code($status);
        }
        if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            self::json(['success' => false, 'message' => $message], $status);
            return;
        }
        self::view('errors/http', [
            'status' => $status,
            'message' => $message,
            'title' => "Error {$status}",
        ], Session::isLoggedIn() ? 'layouts/main' : null, $status);
    }
}
