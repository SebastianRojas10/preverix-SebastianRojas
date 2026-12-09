<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/auditor.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');
require_preverix_api_token();

try {
    $resultado = auditar(db());
    echo json_encode($resultado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    error_log('API de auditoría: ' . $exception->getMessage());
    http_response_code(503);
    echo json_encode(
        ['error' => 'No se pudo ejecutar el auditor. Revisa la conexión y la matriz del expediente.'],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
}
