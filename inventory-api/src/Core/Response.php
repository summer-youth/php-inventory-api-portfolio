<?php

namespace Core;

class Response
{
    public static function json(mixed $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function success(mixed $data, int $statusCode = 200): void
    {
        self::json(['data' => $data], $statusCode);
    }

    public static function error(string $message, int $statusCode = 400, array $errors = []): void
    {
        $body = ['error' => $message];
        if (!empty($errors)) {
            $body['errors'] = $errors;
        }
        self::json($body, $statusCode);
    }

    public static function notFound(string $message = 'Resource not found'): void
    {
        self::error($message, 404);
    }

    public static function unprocessable(string $message, array $errors = []): void
    {
        self::error($message, 422, $errors);
    }

    public static function created(mixed $data): void
    {
        self::json(['data' => $data], 201);
    }

    public static function noContent(): void
    {
        http_response_code(204);
        exit;
    }
}
