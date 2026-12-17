<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/php/config.php';
require_once dirname(__DIR__, 2) . '/src/php/helpers.php';

applySecurityHeaders();
handleCors();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($method !== 'POST') {
    header('Allow: POST, OPTIONS');
    sendJsonResponse(405, [
        'ok' => false,
        'message' => 'Método no permitido. Usa POST.',
    ]);
}

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$acceptHeader = $_SERVER['HTTP_ACCEPT'] ?? '';
$isJsonRequest = stripos($contentType, 'application/json') !== false;
$expectsJson = $isJsonRequest || stripos($acceptHeader, 'application/json') !== false;

if ($isJsonRequest) {
    $rawBody = file_get_contents('php://input');
    $decoded = json_decode($rawBody === false ? '' : $rawBody);
    if (!($decoded instanceof stdClass)) {
        sendJsonResponse(400, [
            'ok' => false,
            'message' => 'El cuerpo de la solicitud debe ser un objeto JSON válido.',
        ]);
    }
    $input = (array) $decoded;
} else {
    $input = $_POST;
}

$validation = validateContactData($input);
if (!empty($validation['errors'])) {
    sendJsonResponse(422, [
        'ok' => false,
        'message' => 'Por favor, corrige los campos marcados en rojo antes de enviar.',
        'errors' => $validation['errors'],
    ]);
}

$data = $validation['data'];

try {
    $pdo = getDbConnection();

    $stmt = $pdo->prepare(
        'INSERT INTO contactos (nombre, email, mensaje) VALUES (:name, :email, :message)'
    );

    $stmt->execute([
        ':name' => $data['nombre'],
        ':email' => $data['email'],
        ':message' => $data['mensaje'],
    ]);

    $insertedId = (int) $pdo->lastInsertId();

    if (!$expectsJson && stripos($acceptHeader, 'text/html') !== false) {
        header('Location: ../index.html?sent=1', true, 303);
        exit;
    }

    sendJsonResponse(201, [
        'ok' => true,
        'message' => 'Gracias por contactarnos',
        'id' => $insertedId,
    ]);
} catch (Throwable $exception) {
    error_log('[save_contact] ' . $exception->getMessage());

    $isDebug = strtolower(envValue('APP_DEBUG', 'false')) === 'true';
    $payload = [
        'ok' => false,
        'message' => 'No se pudo guardar tu mensaje. Inténtalo de nuevo más tarde.',
    ];
    if ($isDebug) {
        $payload['debug'] = $exception->getMessage();
    }

    sendJsonResponse(500, $payload);
}
