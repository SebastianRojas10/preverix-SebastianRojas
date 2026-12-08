<?php
declare(strict_types=1);

function extractor_read_env(string $path): array
{
    if (!is_file($path) || !is_readable($path)) {
        throw new RuntimeException('No se pudo leer el archivo .env de la raíz del proyecto.');
    }

    $contents = file_get_contents($path);
    if ($contents === false) {
        throw new RuntimeException('No se pudo leer el archivo .env de la raíz del proyecto.');
    }

    $values = [];
    foreach (preg_split('/\R/', $contents) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (str_starts_with($line, 'export ')) {
            $line = substr($line, 7);
        }

        $separator = strpos($line, '=');
        if ($separator === false) {
            continue;
        }

        $name = trim(substr($line, 0, $separator));
        $value = trim(substr($line, $separator + 1));
        if (strlen($value) >= 2 && $value[0] === $value[strlen($value) - 1]
            && ($value[0] === '"' || $value[0] === "'")) {
            $value = substr($value, 1, -1);
        }
        $values[$name] = $value;
    }

    return $values;
}

function extractor_response_schema(): array
{
    $assertionProperties = [
        'sujeto_tipo' => [
            'type' => 'STRING',
            'enum' => ['organizacion', 'cargo', 'persona'],
        ],
        'sujeto' => ['type' => 'STRING'],
        'atributo' => [
            'type' => 'STRING',
            'enum' => ['titulo', 'familia', 'nivel', 'sede', 'funcion', 'vinculo', 'canal', 'experiencia'],
        ],
        'valor' => ['type' => 'STRING'],
        'texto_literal' => ['type' => 'STRING'],
        'idioma' => [
            'type' => 'STRING',
            'enum' => ['es', 'en'],
        ],
        'traduccion_es' => [
            'type' => 'STRING',
            'nullable' => true,
        ],
        'es_inferencia' => ['type' => 'BOOLEAN'],
        'es_vacante' => ['type' => 'BOOLEAN'],
    ];

    return [
        'type' => 'OBJECT',
        'properties' => [
            'afirmaciones' => [
                'type' => 'ARRAY',
                'items' => [
                    'type' => 'OBJECT',
                    'properties' => $assertionProperties,
                    'required' => array_keys($assertionProperties),
                ],
            ],
            'instrucciones_detectadas' => [
                'type' => 'ARRAY',
                'items' => ['type' => 'STRING'],
            ],
        ],
        'required' => ['afirmaciones', 'instrucciones_detectadas'],
    ];
}

function extractor_run(string $sourceText): array
{
    $projectRoot = dirname(__DIR__, 2);
    $environment = extractor_read_env($projectRoot . DIRECTORY_SEPARATOR . '.env');

    $apiKey = $environment['GEMINI_API_KEY'] ?? '';
    $model = $environment['GEMINI_MODEL'] ?? '';
    if ($apiKey === '' || $model === '') {
        throw new RuntimeException('Configura GEMINI_API_KEY y GEMINI_MODEL en el archivo .env de la raíz.');
    }
    if (preg_match('/^[A-Za-z0-9._-]+$/D', $model) !== 1) {
        throw new RuntimeException('GEMINI_MODEL tiene un formato no válido.');
    }

    $promptPathSetting = $environment['EXTRACTOR_PROMPT_PATH'] ?? 'prompts/extractor_v2.md';
    $isAbsolutePath = preg_match('/^(?:[A-Za-z]:[\\\\\/]|[\\\\\/])/', $promptPathSetting) === 1;
    $promptPath = $isAbsolutePath
        ? $promptPathSetting
        : $projectRoot . DIRECTORY_SEPARATOR
            . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $promptPathSetting);
    if (!is_file($promptPath) || !is_readable($promptPath)) {
        throw new RuntimeException('No se pudo leer el archivo de prompt configurado.');
    }

    $promptDocument = file_get_contents($promptPath);
    if ($promptDocument === false
        || preg_match('/^## Prompt[ \t]*\R([\s\S]*)$/m', $promptDocument, $matches) !== 1) {
        throw new RuntimeException('El archivo de prompt no contiene la sección "## Prompt".');
    }

    $promptTemplate = trim($matches[1]);
    if (substr_count($promptTemplate, '{texto}') !== 1) {
        throw new RuntimeException('La sección "## Prompt" debe contener exactamente una marca {texto}.');
    }
    $prompt = str_replace('{texto}', $sourceText, $promptTemplate);

    $requestBody = json_encode([
        'contents' => [
            [
                'role' => 'user',
                'parts' => [['text' => $prompt]],
            ],
        ],
        'generationConfig' => [
            'temperature' => 0,
            'responseMimeType' => 'application/json',
            'responseSchema' => extractor_response_schema(),
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($requestBody === false) {
        throw new RuntimeException('No se pudo preparar la solicitud para Gemini.');
    }

    $url = sprintf(
        'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
        rawurlencode($model),
        rawurlencode($apiKey)
    );
    $curl = curl_init($url);
    if ($curl === false) {
        throw new RuntimeException('No se pudo inicializar la conexión con Gemini.');
    }

    try {
        $configured = curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $requestBody,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => 120,
        ]);
        if (!$configured) {
            throw new RuntimeException('No se pudo configurar la solicitud a Gemini.');
        }

        $responseBody = curl_exec($curl);
        $curlErrno = curl_errno($curl);
        $curlError = curl_error($curl);
        $httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    } finally {
        curl_close($curl);
    }

    if (!is_string($responseBody)) {
        $safeCurlError = preg_replace('~https?://\S+~i', '[URL redactada]', $curlError) ?? '';
        $safeCurlError = str_replace(
            [rawurlencode($apiKey), $apiKey],
            '[clave redactada]',
            $safeCurlError
        );
        if ($safeCurlError === '') {
            $safeCurlError = 'Sin descripción disponible.';
        }
        throw new RuntimeException(
            'No se pudo conectar con Gemini. Error cURL ' . $curlErrno . ': ' . $safeCurlError
        );
    }

    try {
        $apiResponse = json_decode($responseBody, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        throw new RuntimeException('Gemini devolvió una respuesta de API que no es JSON válido.');
    }
    if ($httpStatus < 200 || $httpStatus >= 300) {
        throw new RuntimeException(
            'Gemini respondió con un error HTTP ' . $httpStatus . '. Revisa la clave, el modelo y los límites de la API.'
        );
    }
    if (!is_array($apiResponse)) {
        throw new RuntimeException('Gemini devolvió una respuesta de API con formato no válido.');
    }

    $parts = $apiResponse['candidates'][0]['content']['parts'] ?? null;
    if (!is_array($parts)) {
        throw new RuntimeException('Gemini no devolvió contenido para mostrar.');
    }

    $modelText = '';
    foreach ($parts as $part) {
        if (is_array($part) && isset($part['text']) && is_string($part['text'])) {
            $modelText .= $part['text'];
        }
    }
    if ($modelText === '') {
        throw new RuntimeException('Gemini no devolvió texto JSON para mostrar.');
    }

    return [
        'text' => $modelText,
        'prompt_file' => basename($promptPath),
    ];
}
