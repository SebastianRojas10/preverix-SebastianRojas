<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/env.php';

function api_json_response(array $payload, int $status): void
{
    http_response_code($status);
    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
}

function require_preverix_api_token(): void
{
    $projectRoot = dirname(__DIR__, 2);

    try {
        $environment = read_env_file($projectRoot . DIRECTORY_SEPARATOR . '.env');
    } catch (Throwable $exception) {
        error_log('Autenticación de API PREVERIX: ' . $exception->getMessage());
        api_json_response(['error' => 'No se pudo leer la configuración del servidor.'], 503);
        exit;
    }

    $expectedToken = $environment['INFORME_TOKEN'] ?? '';
    $providedToken = $_SERVER['HTTP_X_PREVERIX_TOKEN'] ?? null;
    if (
        $expectedToken === ''
        || !is_string($providedToken)
        || !hash_equals($expectedToken, $providedToken)
    ) {
        api_json_response(['error' => 'No autorizado.'], 401);
        exit;
    }
}
