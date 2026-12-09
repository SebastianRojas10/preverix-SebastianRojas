<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../inc/db.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    api_json_response(['error' => 'Solo se acepta el método POST.'], 405);
    exit;
}

require_preverix_api_token();

$requestBody = file_get_contents('php://input');
if ($requestBody === false) {
    api_json_response(['error' => 'No se pudo leer el cuerpo de la solicitud.'], 422);
    exit;
}

try {
    $payload = json_decode($requestBody, false, 512, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    api_json_response(['error' => 'El cuerpo debe contener JSON válido.'], 422);
    exit;
}

if (!$payload instanceof stdClass) {
    api_json_response(['error' => 'El cuerpo JSON debe ser un objeto.'], 422);
    exit;
}

if (!property_exists($payload, 'resumen') || !is_string($payload->resumen)) {
    api_json_response(['error' => 'resumen debe ser texto.'], 422);
    exit;
}

$summaryLength = preg_match_all('/./us', $payload->resumen);
if (
    preg_match('/[^\s\p{Z}]/u', $payload->resumen) !== 1
    || $summaryLength === false
    || $summaryLength > 1000
) {
    api_json_response(['error' => 'resumen debe tener entre 1 y 1000 caracteres.'], 422);
    exit;
}

if (
    !property_exists($payload, 'total_vacios')
    || !is_int($payload->total_vacios)
    || $payload->total_vacios < 0
) {
    api_json_response(['error' => 'total_vacios debe ser un entero mayor o igual a 0.'], 422);
    exit;
}

try {
    $pdo = db();
    $statement = $pdo->prepare(
        "INSERT INTO informe (resumen, total_vacios, origen)
         VALUES (:resumen, :total_vacios, 'n8n')"
    );
    $statement->execute([
        'resumen' => $payload->resumen,
        'total_vacios' => $payload->total_vacios,
    ]);

    api_json_response(['id' => (int) $pdo->lastInsertId()], 201);
} catch (Throwable $exception) {
    error_log('API de informes: ' . $exception->getMessage());
    api_json_response(['error' => 'No se pudo guardar el informe.'], 503);
}
