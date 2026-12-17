<?php
declare(strict_types=1);

/**
 * Apply baseline HTTP security headers to API responses.
 */
function applySecurityHeaders(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

/**
 * Apply the ALLOWED_ORIGINS CORS allowlist for cross-origin Elementor embeds.
 */
function handleCors(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin === '') {
        return;
    }

    $allowedRaw = envValue('ALLOWED_ORIGINS', '');
    if ($allowedRaw === '') {
        return;
    }

    $allowedList = array_filter(array_map('trim', explode(',', $allowedRaw)));
    $isWildcard = in_array('*', $allowedList, true);

    if ($isWildcard || in_array($origin, $allowedList, true)) {
        header('Access-Control-Allow-Origin: ' . ($isWildcard ? '*' : $origin));
        header('Vary: Origin');
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Accept');
        header('Access-Control-Max-Age: 86400');
    }
}

/**
 * Send a standardized JSON response and stop execution.
 *
 * @param array<string, mixed> $payload
 */
function sendJsonResponse(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Return the character count for UTF-8 text, with or without mbstring enabled.
 */
function textLength(string $text): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($text, 'UTF-8');
    }
    $count = preg_match_all('/./us', $text);
    return $count === false ? strlen($text) : $count;
}

/**
 * Normalize a single-line value by removing control characters and extra whitespace.
 */
function sanitizeSingleLine(string $value): string
{
    $clean = preg_replace('/[\x00-\x1F\x7F]/u', '', $value) ?? '';
    $clean = preg_replace('/\s+/u', ' ', $clean) ?? '';
    return trim($clean);
}

/**
 * Normalize multiline text while preserving valid line breaks.
 */
function sanitizeMessage(string $value): string
{
    $clean = preg_replace('/\r\n?/', "\n", $value) ?? '';
    $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $clean) ?? '';
    return trim($clean);
}

/**
 * Normalize contact fields and key validation errors by the submitted field names.
 *
 * @param array<string, mixed> $input
 * @return array{data: array{nombre: string, email: string, mensaje: string}, errors: array<string, string>}
 */
function validateContactData(array $input): array
{
    $rawName = $input['nombre'] ?? '';
    $rawEmail = $input['email'] ?? '';
    $rawMessage = $input['mensaje'] ?? '';
    $name = is_string($rawName) ? sanitizeSingleLine($rawName) : '';
    $email = is_string($rawEmail) ? strtolower(sanitizeSingleLine($rawEmail)) : '';
    $message = is_string($rawMessage) ? sanitizeMessage($rawMessage) : '';

    $errors = [];

    $nameLength = textLength($name);
    if (!is_string($rawName)) {
        $errors['nombre'] = 'El nombre debe ser texto.';
    } elseif ($nameLength === 0) {
        $errors['nombre'] = 'El nombre es obligatorio.';
    } elseif ($nameLength < 2) {
        $errors['nombre'] = 'El nombre debe tener al menos 2 caracteres.';
    } elseif ($nameLength > 100) {
        $errors['nombre'] = 'El nombre no puede superar los 100 caracteres.';
    } elseif (preg_match("/^[\p{L}\s.'-]+$/u", $name) !== 1) {
        $errors['nombre'] = 'Ingresa un nombre válido.';
    }

    $emailLength = textLength($email);
    if (!is_string($rawEmail)) {
        $errors['email'] = 'El correo electrónico debe ser texto.';
    } elseif ($emailLength === 0) {
        $errors['email'] = 'El correo electrónico es obligatorio.';
    } elseif ($emailLength > 150) {
        $errors['email'] = 'El correo electrónico no puede superar los 150 caracteres.';
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Ingresa un correo electrónico válido.';
    }

    $messageLength = textLength($message);
    if (!is_string($rawMessage)) {
        $errors['mensaje'] = 'El mensaje debe ser texto.';
    } elseif ($messageLength === 0) {
        $errors['mensaje'] = 'El mensaje es obligatorio.';
    } elseif ($messageLength > 1000) {
        $errors['mensaje'] = 'El mensaje no puede superar los 1000 caracteres.';
    }

    return [
        'data' => [
            'nombre' => $name,
            'email' => $email,
            'mensaje' => $message,
        ],
        'errors' => $errors,
    ];
}

