<?php
namespace App\Helpers;

class JsonResponse {
    /**
     * Sends a JSON response with the given data and HTTP status code.
     * Sets the HTTP response code and Content-Type header before outputting JSON-encoded data.
     *
     * @param array $data The data to send as JSON.
     * @param int $statusCode The HTTP status code to send (default 200 OK).
     */
    // Frontend receives example:
    // {
    //   "any_field": "value",
    //   "success": true|false
    // }
    public static function send(array $data, int $statusCode = 200): void {
        http_response_code($statusCode); // Set HTTP response code
        header('Content-Type: application/json'); // Set JSON content type header
        echo json_encode($data); // Output JSON encoded data
    }

    /**
     * Sends a standardized success response with a message and optional redirect URL.
     * The 'success' field is always true for success responses.
     *
     * @param string $message Success message to include.
     * @param string $redirect Optional URL to redirect the client.
     * @param int $code HTTP status code (default 200 OK).
     */
    // Frontend receives:
    // {
    //   "success": true,
    //   "message": "Your message here",
    //   "redirect": "/some/url"
    // }
    public static function success(string $message, string $redirect = '', int $code = 200): void {
        self::send([
            'success' => true, // Indicates operation was successful
            'message' => $message,
            'redirect' => $redirect
        ], $code);
    }

    /**
     * Sends a standardized error response with an error message.
     * The 'success' field is always false for error responses.
     *
     * @param string $message Error message to include.
     * @param int $code HTTP status code (default 400 Bad Request).
     */
    // Frontend receives:
    // {
    //   "success": false,
    //   "message": "Error message here"
    // }
    public static function error(string $message, int $code = 400): void {
        self::send([
            'success' => false, // Indicates operation failed
            'message' => $message
        ], $code);
    }

    /**
     * Sends a success response with arbitrary payload data.
     * The 'success' field is true indicating a successful operation.
     *
     * @param mixed $payload Data to include in the response.
     * @param int $code HTTP status code (default 200 OK).
     */
    // Frontend receives:
    // {
    //   "success": true,
    //   "payload": { ... OR [...] }
    // }
    public static function data($payload, int $code = 200): void {
        self::send([
            'success' => true, // Indicates success
            'payload' => $payload
        ], $code);
    }

    /**
     * Sends a custom JSON response with arbitrary fields.
     * Allows full control over the response structure.
     *
     * @param array $fields Associative array of fields to include in the response.
     * @param int $code HTTP status code (default 200 OK).
     */
    // Frontend receives exactly what you pass:
    // custom(["a" => 1]) =>
    // {
    //   "a": 1
    // }
    public static function custom(array $fields, int $code = 200): void {
        self::send($fields, $code);
    }

    /**
     * Sends a JSON response based on an exception.
     * Includes exception message and class, and optionally file, line, and trace if display_errors is enabled.
     * The 'success' field is false, indicating an error.
     *
     * @param \Throwable $exception The exception to respond with.
     * @param int $code HTTP status code (default 500 Internal Server Error).
     */
    // Frontend receives:
    // {
    //   "success": false,
    //   "message": "Exception message",
    //   "exception": "ExceptionClass",
    //   "file": "...",   // only if display_errors=On
    //   "line": 123,
    //   "trace": [ ... ]
    // }
    public static function fromException(\Throwable $exception, int $code = 500): void {
        $response = [
            'success' => false, // Indicates failure due to exception
            'message' => $exception->getMessage(),
            'exception' => get_class($exception)
        ];
        if (ini_get('display_errors')) {
            // Include debug info only if display_errors is enabled
            $response['file'] = $exception->getFile();
            $response['line'] = $exception->getLine();
            $response['trace'] = $exception->getTrace();
        }
        self::send($response, $code);
    }

    /**
     * Sends an HTTP redirect response to the specified URL.
     * Sets the HTTP status code (default 302 Found) and Location header, then exits.
     *
     * @param string $url URL to redirect the client to.
     * @param int $code HTTP status code (default 302 Found).
     */
    // Frontend receives:
    // Browser redirect (no JSON)
    public static function redirect(string $url, int $code = 302): void {
        http_response_code($code); // Set redirect status code
        header('Location: ' . $url); // Set location header for redirect
        exit; // Terminate script after redirect
    }

    /**
     * Sends a validation error response with an array of errors.
     * The 'success' field is false indicating validation failure.
     *
     * @param array $errors Array of validation error messages or data.
     * @param int $code HTTP status code (default 422 Unprocessable Entity).
     */
    // Frontend receives:
    // {
    //   "success": false,
    //   "errors": {
    //      "field": "error message"
    //   }
    // }
    public static function validate(array $errors, int $code = 422): void {
        self::send([
            'success' => false, // Indicates validation failed
            'errors' => $errors
        ], $code);
    }

    /**
     * Detects if the current request was made via AJAX.
     * Checks the HTTP_X_REQUESTED_WITH header for 'xmlhttprequest'.
     *
     * @return bool True if the request is an AJAX request, false otherwise.
     */
    // Frontend does not receive anything — used internally.
    public static function detectAjax(): bool {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    /**
     * Sends a JSON response with optional success field.
     * If success is not provided, it is inferred from the HTTP status code range (2xx codes are success).
     * Adds 'success' field to data if not already present.
     *
     * @param array $data Data to send in the response.
     * @param int $code HTTP status code (default 200 OK).
     * @param bool|null $success Optional success flag; if null, inferred from status code.
     */
    // Frontend receives whatever you pass, with success=true|false added if missing.
    public static function respond(array $data = [], int $code = 200, ?bool $success = null): void {
        if ($success === null) {
            // Infer success based on HTTP status code range
            $success = $code >= 200 && $code < 300;
        }
        if (!array_key_exists('success', $data)) {
            $data['success'] = $success; // Add success field if missing
        }
        self::send($data, $code);
    }

    /**
     * Sends a 201 Created success response with optional payload.
     */
    // Frontend receives:
    // {
    //   "success": true,
    //   "message": "Created successfully",
    //   "payload": { ... }
    // }
    public static function created($payload = [], string $message = 'Created successfully'): void {
        self::send([
            'success' => true,
            'message' => $message,
            'payload' => $payload
        ], 201);
    }

    /**
     * Sends a 204 No Content response.
     */
    // Frontend receives:
    // {}
    // HTTP status: 204
    public static function noContent(): void {
        http_response_code(204);
        header('Content-Type: application/json');
        echo json_encode([]);
    }

    /**
     * Sends a 401 Unauthorized error response.
     */
    // Frontend receives:
    // {
    //   "success": false,
    //   "message": "Unauthorized"
    // }
    public static function unauthorized(string $message = 'Unauthorized'): void {
        self::error($message, 401);
    }

    /**
     * Sends a 403 Forbidden response.
     */
    // Frontend receives:
    // {
    //   "success": false,
    //   "message": "Forbidden"
    // }
    // HTTP status: 403
    public static function forbidden(string $message = 'Forbidden'): void {
        self::error($message, 403);
    }

    /**
     * Sends a 404 Not Found response.
     */
    // Frontend receives:
    // {
    //   "success": false,
    //   "message": "Not Found"
    // }
    // HTTP status: 404
    public static function notFound(string $message = 'Not Found'): void {
        self::error($message, 404);
    }

    /**
     * Sends a 429 Too Many Requests response.
     */
    // Frontend receives:
    // {
    //   "success": false,
    //   "message": "Too Many Requests"
    // }
    // HTTP status: 429
    public static function rateLimit(string $message = 'Too Many Requests'): void {
        self::error($message, 429);
    }

    /**
     * Sends a standard paginated response.
     *
     * @param array $items The list of returned items.
     * @param int $total Total number of records in database.
     * @param int $page Current page number.
     * @param int $perPage Number of records per page.
     */
    // Frontend receives:
    // {
    //   "success": true,
    //   "data": [ ... ],
    //   "pagination": {
    //      "total": 100,
    //      "page": 1,
    //      "per_page": 20,
    //      "total_pages": 5
    //   }
    // }
    public static function paginated(array $items, int $total, int $page, int $perPage): void {
        self::send([
            'success' => true,
            'data' => $items,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => (int) ceil($total / $perPage)
            ]
        ]);
    }

    /**
     * Sends raw debug info (ONLY for development).
     */
    // Frontend receives:
    // {
    //   "success": true,
    //   "debug": { ... }
    // }
    // Development only
    public static function debug($data): void {
        self::send([
            'success' => true,
            'debug' => $data
        ]);
    }
}