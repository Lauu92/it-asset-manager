<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Standardizes all API JSON responses.
 *
 * Every endpoint returns the same structure, making the API
 * predictable and easier to consume from the frontend.
 * Follows the Single Responsibility Principle (SRP).
 */
class Response
{
    /**
     * Sends a successful JSON response.
     *
     * @param mixed $data    The response payload
     * @param int   $status  HTTP status code (200 OK, 201 Created, etc.)
     */
    public static function success(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        echo json_encode([
            'success' => true,
            'data'    => $data,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Sends an error JSON response.
     *
     * @param string $message  Human-readable error description
     * @param int    $status   HTTP status code (400, 404, 500, etc.)
     */
    public static function error(string $message, int $status = 400): void
    {
        http_response_code($status);
        echo json_encode([
            'success' => false,
            'error'   => $message,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
