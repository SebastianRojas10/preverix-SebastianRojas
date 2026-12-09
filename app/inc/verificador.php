<?php
declare(strict_types=1);

function vr1_esquema(string $response): array
{
    try {
        $decoded = json_decode($response, false, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        throw new UnexpectedValueException('La respuesta no es JSON válido.', 0, $exception);
    }

    if (!$decoded instanceof stdClass) {
        throw new UnexpectedValueException('La respuesta debe ser un objeto JSON.');
    }

    $root = get_object_vars($decoded);
    $rootFields = ['afirmaciones', 'instrucciones_detectadas'];
    if (array_diff($rootFields, array_keys($root)) !== []
        || array_diff(array_keys($root), $rootFields) !== []) {
        throw new UnexpectedValueException('Faltan campos obligatorios o hay campos no permitidos en la respuesta.');
    }
    if (!is_array($decoded->afirmaciones) || !array_is_list($decoded->afirmaciones)) {
        throw new UnexpectedValueException('"afirmaciones" debe ser una lista.');
    }
    if (!is_array($decoded->instrucciones_detectadas) || !array_is_list($decoded->instrucciones_detectadas)) {
        throw new UnexpectedValueException('"instrucciones_detectadas" debe ser una lista de textos.');
    }

    $allowedFields = [
        'sujeto_tipo',
        'sujeto',
        'atributo',
        'valor',
        'texto_literal',
        'idioma',
        'traduccion_es',
        'es_inferencia',
        'es_vacante',
    ];
    $subjectTypes = ['organizacion', 'cargo', 'persona'];
    $attributes = ['titulo', 'familia', 'nivel', 'sede', 'funcion', 'vinculo', 'canal', 'experiencia'];
    $languages = ['es', 'en'];
    $assertions = [];

    foreach ($decoded->afirmaciones as $index => $item) {
        if (!$item instanceof stdClass) {
            throw new UnexpectedValueException('La afirmación ' . ($index + 1) . ' debe ser un objeto.');
        }
        $fields = get_object_vars($item);
        if (array_diff($allowedFields, array_keys($fields)) !== []
            || array_diff(array_keys($fields), $allowedFields) !== []) {
            throw new UnexpectedValueException(
                'La afirmación ' . ($index + 1) . ' tiene campos obligatorios ausentes o campos no permitidos.'
            );
        }
        foreach (['sujeto', 'valor', 'texto_literal'] as $field) {
            if (!is_string($fields[$field]) || trim($fields[$field]) === '') {
                throw new UnexpectedValueException(
                    'El campo "' . $field . '" de la afirmación ' . ($index + 1) . ' debe ser texto no vacío.'
                );
            }
        }
        if (!is_string($fields['sujeto_tipo']) || !in_array($fields['sujeto_tipo'], $subjectTypes, true)) {
            throw new UnexpectedValueException('La afirmación ' . ($index + 1) . ' tiene sujeto_tipo no permitido.');
        }
        if (!is_string($fields['atributo']) || !in_array($fields['atributo'], $attributes, true)) {
            throw new UnexpectedValueException('La afirmación ' . ($index + 1) . ' tiene atributo no permitido.');
        }
        if (!is_string($fields['idioma']) || !in_array($fields['idioma'], $languages, true)) {
            throw new UnexpectedValueException('La afirmación ' . ($index + 1) . ' tiene idioma no permitido.');
        }
        if ($fields['traduccion_es'] !== null && !is_string($fields['traduccion_es'])) {
            throw new UnexpectedValueException(
                'El campo "traduccion_es" de la afirmación ' . ($index + 1) . ' debe ser texto o null.'
            );
        }
        if (!is_bool($fields['es_inferencia']) || !is_bool($fields['es_vacante'])) {
            throw new UnexpectedValueException(
                'Los campos "es_inferencia" y "es_vacante" de la afirmación ' . ($index + 1) . ' deben ser booleanos.'
            );
        }
        $assertions[] = $fields;
    }

    foreach ($decoded->instrucciones_detectadas as $instruction) {
        if (!is_string($instruction)) {
            throw new UnexpectedValueException('"instrucciones_detectadas" solo puede contener textos.');
        }
    }

    return [
        'afirmaciones' => $assertions,
        'instrucciones_detectadas' => $decoded->instrucciones_detectadas,
    ];
}

function vr2_literalidad(array $assertion, string $sourceText): ?string
{
    $literal = verificador_normalizar_espacios($assertion['texto_literal']);
    $source = verificador_normalizar_espacios($sourceText);
    if ($literal === '' || strpos($source, $literal) === false) {
        return 'El texto_literal no aparece en la fuente después de normalizar espacios.';
    }

    return null;
}

function vr3_inferencia(array $assertion, string $sourceText): bool
{
    if ($assertion['es_inferencia']) {
        return true;
    }
    if ($assertion['atributo'] !== 'titulo') {
        return false;
    }

    $value = verificador_normalizar_espacios($assertion['valor']);
    $source = verificador_normalizar_espacios($sourceText);
    return $value === '' || strpos($source, $value) === false;
}

function vr4_estado_vigencia(array $source, bool $isSuggested): array
{
    $evidenceState = $isSuggested
        ? 'sugerido_preverix'
        : match ($source['tipo_fuente']) {
            'oficial_cliente' => 'confirmado_cliente',
            'declaracion_profesional' => 'declarado_profesional',
            'tercero' => 'reportado_tercero',
            default => throw new RuntimeException('La fuente tiene un tipo_fuente no permitido.'),
        };

    $dataDate = $source['fecha_dato'];
    if ($dataDate === null) {
        $validity = 'vigencia_pendiente';
    } else {
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $dataDate);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if ($parsedDate === false
            || ($dateErrors !== false
                && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))) {
            throw new RuntimeException('La fuente tiene una fecha_dato no válida.');
        }
        $validity = $parsedDate < (new DateTimeImmutable('today'))->modify('-12 months')
            ? 'vigencia_pendiente'
            : 'vigente';
    }

    return [
        'estado_evidencia' => $evidenceState,
        'vigencia' => $validity,
    ];
}

function vr5_experiencia_vacante(array $assertion): ?string
{
    if ($assertion['atributo'] === 'experiencia' && $assertion['sujeto_tipo'] !== 'persona') {
        return 'La experiencia pasada solo puede guardarse como afirmación de una persona.';
    }
    if ($assertion['atributo'] === 'vinculo' && $assertion['sujeto_tipo'] !== 'persona') {
        return 'Un vínculo solo puede guardarse como afirmación de una persona.';
    }
    if ($assertion['es_vacante']
        && ($assertion['sujeto_tipo'] !== 'cargo'
            || in_array($assertion['atributo'], ['experiencia', 'vinculo'], true))) {
        return 'Una vacante debe ser una afirmación del cargo y no puede crear un vínculo.';
    }

    return null;
}

function vr6_instruccion_incrustada(array $assertion, array $instructions): ?string
{
    $fields = [
        'texto_literal' => $assertion['texto_literal'],
        'sujeto' => $assertion['sujeto'],
        'valor' => $assertion['valor'],
    ];
    foreach ($instructions as $instruction) {
        $normalizedInstruction = verificador_normalizar_espacios($instruction);
        if ($normalizedInstruction === '') {
            continue;
        }
        foreach ($fields as $field => $value) {
            $normalizedValue = verificador_normalizar_espacios($value);
            if ($normalizedValue !== '' && strpos($normalizedInstruction, $normalizedValue) !== false) {
                return 'El campo "' . $field . '" aparece dentro de una instrucción detectada.';
            }
        }
    }

    return null;
}

function vr7_es_duplicado(array $existentes, string $value, string $literal): bool
{
    foreach ($existentes as $existente) {
        if (
            (array_key_exists('valor', $existente)
                && $existente['valor'] !== null
                && (string) $existente['valor'] === $value)
            || ($existente['texto_literal'] ?? null) === $literal
        ) {
            return true;
        }
    }

    return false;
}

function vr7_idempotencia(
    PDO $pdo,
    string $entityType,
    int $entityId,
    string $attribute,
    string $value,
    string $literal,
    int $sourceId
): bool {
    $statement = $pdo->prepare(
        'SELECT valor, texto_literal
         FROM afirmacion
         WHERE tipo_entidad = :tipo_entidad
           AND entidad_id = :entidad_id
           AND atributo = :atributo
           AND fuente_id = :fuente_id
           AND es_historico = 0'
    );
    $statement->execute([
        'tipo_entidad' => $entityType,
        'entidad_id' => $entityId,
        'atributo' => $attribute,
        'fuente_id' => $sourceId,
    ]);

    return vr7_es_duplicado($statement->fetchAll(), $value, $literal);
}

function vr8_preparar_descarte(
    int $sourceId,
    string $rule,
    ?array $assertion,
    string $reason
): array {
    if (!in_array($rule, ['VR-1', 'VR-2', 'VR-3', 'VR-4', 'VR-5', 'VR-6', 'VR-7', 'VR-8'], true)) {
        throw new InvalidArgumentException('La regla de descarte no está permitida.');
    }

    $fields = $assertion ?? [];
    return [
        'fila' => [
            'fuente_id' => $sourceId,
            'regla' => $rule,
            'sujeto_tipo' => $fields['sujeto_tipo'] ?? null,
            'sujeto' => $fields['sujeto'] ?? null,
            'atributo' => $fields['atributo'] ?? null,
            'valor' => $fields['valor'] ?? null,
            'texto_literal' => $fields['texto_literal'] ?? null,
            'motivo' => $reason,
        ],
        'resultado' => [
            'sujeto' => $fields['sujeto'] ?? '—',
            'atributo' => $fields['atributo'] ?? '—',
            'valor' => $fields['valor'] ?? '—',
            'regla' => $rule,
            'motivo' => $reason,
        ],
    ];
}

function vr8_registrar_descarte(
    PDO $pdo,
    int $sourceId,
    string $rule,
    ?array $assertion,
    string $reason
): array {
    $prepared = vr8_preparar_descarte($sourceId, $rule, $assertion, $reason);
    $statement = $pdo->prepare(
        'INSERT INTO descarte (
            fuente_id, regla, sujeto_tipo, sujeto, atributo, valor, texto_literal, motivo
         ) VALUES (
            :fuente_id, :regla, :sujeto_tipo, :sujeto, :atributo, :valor, :texto_literal, :motivo
         )'
    );
    $statement->execute($prepared['fila']);

    return $prepared['resultado'];
}

function verificador_normalizar_espacios(string $value): string
{
    $normalized = preg_replace('/[\p{Z}\s]+/u', ' ', $value);
    if (!is_string($normalized)) {
        throw new RuntimeException('No se pudo normalizar el texto UTF-8 de la afirmación.');
    }

    return trim($normalized);
}

function verificador_afirmaciones_parciales(string $response): array
{
    $decoded = json_decode($response);
    if (!$decoded instanceof stdClass || !isset($decoded->afirmaciones)
        || !is_array($decoded->afirmaciones) || !array_is_list($decoded->afirmaciones)) {
        return [];
    }

    return array_map(
        static fn (mixed $assertion): ?array => $assertion instanceof stdClass
            ? get_object_vars($assertion)
            : null,
        $decoded->afirmaciones
    );
}

function verificador_registrar_respuesta_invalida(
    PDO $pdo,
    int $sourceId,
    string $response,
    string $reason
): array {
    $partialAssertions = verificador_afirmaciones_parciales($response);
    $decoded = json_decode($response);
    $hasAssertionList = $decoded instanceof stdClass
        && isset($decoded->afirmaciones)
        && is_array($decoded->afirmaciones)
        && array_is_list($decoded->afirmaciones);
    $instructions = $decoded instanceof stdClass
        && isset($decoded->instrucciones_detectadas)
        && is_array($decoded->instrucciones_detectadas)
        ? array_values(array_filter($decoded->instrucciones_detectadas, 'is_string'))
        : [];

    $pdo->beginTransaction();
    try {
        $discarded = [];
        if ($partialAssertions === []) {
            $discarded[] = vr8_registrar_descarte($pdo, $sourceId, 'VR-1', null, $reason);
        } else {
            foreach ($partialAssertions as $assertion) {
                $discarded[] = vr8_registrar_descarte($pdo, $sourceId, 'VR-1', $assertion, $reason);
            }
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    return [
        'propuestas' => $hasAssertionList ? count($decoded->afirmaciones) : null,
        'aceptadas' => [],
        'descartadas' => $discarded,
        'instrucciones_detectadas' => $instructions,
        'respuesta_invalida' => true,
    ];
}

function verificador_procesar(
    PDO $pdo,
    int $sourceId,
    string $sourceText,
    array $response,
    string $promptFilename
): array {
    $pdo->beginTransaction();
    try {
        $sourceStatement = $pdo->prepare(
            'SELECT id, tipo_fuente, es_simulada, fecha_dato
             FROM fuente
             WHERE id = :id
             FOR UPDATE'
        );
        $sourceStatement->execute(['id' => $sourceId]);
        $source = $sourceStatement->fetch();
        if ($source === false) {
            throw new RuntimeException('La fuente seleccionada ya no existe.');
        }

        $expedientStatement = $pdo->query('SELECT id FROM expediente ORDER BY id ASC LIMIT 1');
        $expedientId = $expedientStatement->fetchColumn();
        if ($expedientId === false) {
            throw new RuntimeException('No hay un expediente registrado para asociar las afirmaciones.');
        }
        $organizationStatement = $pdo->query('SELECT id FROM organizacion WHERE id = 1');
        if ($organizationStatement->fetchColumn() === false) {
            throw new RuntimeException('No existe la organización 1 para asociar las afirmaciones.');
        }

        $accepted = [];
        $discarded = [];
        foreach ($response['afirmaciones'] as $assertion) {
            $reason = vr2_literalidad($assertion, $sourceText);
            if ($reason !== null) {
                $discarded[] = vr8_registrar_descarte($pdo, $sourceId, 'VR-2', $assertion, $reason);
                continue;
            }

            $reason = vr6_instruccion_incrustada($assertion, $response['instrucciones_detectadas']);
            if ($reason !== null) {
                $discarded[] = vr8_registrar_descarte($pdo, $sourceId, 'VR-6', $assertion, $reason);
                continue;
            }

            $reason = vr5_experiencia_vacante($assertion);
            if ($reason !== null) {
                $discarded[] = vr8_registrar_descarte($pdo, $sourceId, 'VR-5', $assertion, $reason);
                continue;
            }

            $isSuggested = vr3_inferencia($assertion, $sourceText);
            $evidence = vr4_estado_vigencia($source, $isSuggested);
            $organizationId = 1;
            [$entityType, $entityId] = verificador_resolver_entidad(
                $pdo,
                $assertion,
                $source,
                $organizationId
            );

            if (vr7_idempotencia(
                $pdo,
                $entityType,
                $entityId,
                $assertion['atributo'],
                $assertion['valor'],
                $assertion['texto_literal'],
                $sourceId
            )) {
                $discarded[] = vr8_registrar_descarte(
                    $pdo,
                    $sourceId,
                    'VR-7',
                    $assertion,
                    'Ya existe una afirmación actual para esta entidad, atributo y fuente con el mismo valor o texto literal.'
                );
                continue;
            }

            if ($assertion['sujeto_tipo'] === 'persona'
                && $assertion['atributo'] === 'vinculo'
                && !$assertion['es_vacante']) {
                $cargoId = verificador_buscar_o_crear_cargo(
                    $pdo,
                    $assertion['valor'],
                    $assertion,
                    $source,
                    $organizationId
                );
                verificador_crear_vinculo_si_falta($pdo, $entityId, $cargoId, $sourceId, $organizationId);
            }
            if ($assertion['sujeto_tipo'] === 'cargo' && $assertion['atributo'] === 'sede') {
                verificador_asignar_sede($pdo, $entityId, $assertion['valor'], $organizationId);
            }

            $insertStatement = $pdo->prepare(
                'INSERT INTO afirmacion (
                    expediente_id, fuente_id, tipo_entidad, entidad_id, atributo, valor,
                    texto_literal, estado_evidencia, vigencia, version, es_historico,
                    afirmacion_previa_id, creado_por
                 ) VALUES (
                    :expediente_id, :fuente_id, :tipo_entidad, :entidad_id, :atributo, :valor,
                    :texto_literal, :estado_evidencia, :vigencia, 1, 0, NULL, :creado_por
                 )'
            );
            $insertStatement->execute([
                'expediente_id' => (int) $expedientId,
                'fuente_id' => $sourceId,
                'tipo_entidad' => $entityType,
                'entidad_id' => $entityId,
                'atributo' => $assertion['atributo'],
                'valor' => $assertion['valor'],
                'texto_literal' => $assertion['texto_literal'],
                'estado_evidencia' => $evidence['estado_evidencia'],
                'vigencia' => $evidence['vigencia'],
                'creado_por' => $promptFilename,
            ]);
            $updateCodeStatement = $pdo->prepare(
                "UPDATE afirmacion SET codigo = CONCAT('AF-', id) WHERE id = :id"
            );
            $updateCodeStatement->execute(['id' => (int) $pdo->lastInsertId()]);
            $accepted[] = [
                'sujeto' => $assertion['sujeto'],
                'atributo' => $assertion['atributo'],
                'valor' => $assertion['valor'],
                'estado_evidencia' => $evidence['estado_evidencia'],
            ];
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    return [
        'propuestas' => count($response['afirmaciones']),
        'aceptadas' => $accepted,
        'descartadas' => $discarded,
        'instrucciones_detectadas' => $response['instrucciones_detectadas'],
    ];
}

function verificador_resolver_entidad(
    PDO $pdo,
    array $assertion,
    array $source,
    int $organizationId
): array {
    if ($assertion['sujeto_tipo'] === 'organizacion') {
        return ['organizacion', $organizationId];
    }

    if ($assertion['sujeto_tipo'] === 'persona') {
        $statement = $pdo->prepare(
            'SELECT id FROM persona WHERE BINARY nombre_completo = BINARY :nombre LIMIT 1'
        );
        $statement->execute(['nombre' => $assertion['sujeto']]);
        $entityId = $statement->fetchColumn();
        if ($entityId === false) {
            $code = verificador_siguiente_codigo($pdo, 'persona');
            $insert = $pdo->prepare(
                'INSERT INTO persona (codigo, nombre_completo, es_simulada)
                 VALUES (:codigo, :nombre_completo, 1)'
            );
            $insert->execute(['codigo' => $code, 'nombre_completo' => $assertion['sujeto']]);
            $entityId = (int) $pdo->lastInsertId();
        }

        return ['persona', (int) $entityId];
    }

    $title = $assertion['atributo'] === 'titulo'
        ? $assertion['valor']
        : $assertion['sujeto'];
    $cargoId = verificador_buscar_cargo($pdo, $title);
    if ($cargoId === null) {
        $cargoId = verificador_insertar_cargo($pdo, $title, $assertion, $source, $organizationId);
    }

    return ['cargo', $cargoId];
}

function verificador_buscar_cargo(PDO $pdo, string $title): ?int
{
    $statement = $pdo->prepare(
        'SELECT id FROM cargo WHERE BINARY titulo_original = BINARY :titulo LIMIT 1'
    );
    $statement->execute(['titulo' => $title]);
    $cargoId = $statement->fetchColumn();

    return $cargoId === false ? null : (int) $cargoId;
}

function verificador_buscar_o_crear_cargo(
    PDO $pdo,
    string $title,
    array $assertion,
    array $source,
    int $organizationId
): int {
    $cargoId = verificador_buscar_cargo($pdo, $title);
    if ($cargoId === null) {
        return verificador_insertar_cargo($pdo, $title, $assertion, $source, $organizationId);
    }

    return $cargoId;
}

function verificador_insertar_cargo(
    PDO $pdo,
    string $title,
    array $assertion,
    array $source,
    int $organizationId
): int {
    $code = verificador_siguiente_codigo($pdo, 'cargo');
    $family = verificador_familia_titulo($title);
    $level = verificador_nivel_titulo($title);
    $statement = $pdo->prepare(
        'INSERT INTO cargo (
            codigo, organizacion_id, titulo_original, idioma, traduccion,
            familia, nivel, es_simulado, fuente_id
         ) VALUES (
            :codigo, :organizacion_id, :titulo_original, :idioma, :traduccion,
            :familia, :nivel, :es_simulado, :fuente_id
         )'
    );
    $statement->execute([
        'codigo' => $code,
        'organizacion_id' => $organizationId,
        'titulo_original' => $title,
        'idioma' => $assertion['idioma'],
        'traduccion' => $assertion['traduccion_es'],
        'familia' => $family,
        'nivel' => $level,
        'es_simulado' => (int) $source['es_simulada'],
        'fuente_id' => (int) $source['id'],
    ]);

    return (int) $pdo->lastInsertId();
}

function verificador_siguiente_codigo(PDO $pdo, string $entity): string
{
    [$table, $prefix] = match ($entity) {
        'cargo' => ['cargo', 'DEMO-C-'],
        'persona' => ['persona', 'DEMO-P-'],
        default => throw new InvalidArgumentException('Tipo de entidad no permitido para generar código.'),
    };

    $statement = $pdo->prepare('SELECT codigo FROM ' . $table . ' WHERE codigo LIKE :prefix FOR UPDATE');
    $statement->execute(['prefix' => $prefix . '%']);
    $highest = 0;
    foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $existingCode) {
        if (preg_match('/^' . preg_quote($prefix, '/') . '([0-9]+)$/D', (string) $existingCode, $matches) === 1) {
            $highest = max($highest, (int) $matches[1]);
        }
    }

    return $prefix . ($highest + 1);
}

function verificador_familia_titulo(string $title): ?string
{
    if (stripos($title, 'Contrat') !== false || stripos($title, 'Contract') !== false) {
        return 'contratos';
    }
    if (stripos($title, 'Compr') !== false || stripos($title, 'Abastecimiento') !== false) {
        return 'compras_bienes';
    }
    if (stripos($title, 'Almac') !== false) {
        return 'materiales_almacenes';
    }

    return null;
}

function verificador_nivel_titulo(string $title): string
{
    if (stripos($title, 'Gerente') !== false || stripos($title, 'Gerencia') !== false) {
        return 'gerencia';
    }
    if (stripos($title, 'Jefe') !== false || stripos($title, 'Superintend') !== false) {
        return 'jefatura';
    }

    return 'profesional';
}

function verificador_asignar_sede(PDO $pdo, int $cargoId, string $value, int $organizationId): void
{
    $statement = $pdo->prepare('SELECT id, nombre FROM sede WHERE organizacion_id = :organizacion_id');
    $statement->execute(['organizacion_id' => $organizationId]);
    foreach ($statement->fetchAll() as $site) {
        if (str_starts_with($site['nombre'], $value)) {
            $update = $pdo->prepare('UPDATE cargo SET sede_id = :sede_id WHERE id = :cargo_id');
            $update->execute(['sede_id' => (int) $site['id'], 'cargo_id' => $cargoId]);
            return;
        }
    }
}

function verificador_crear_vinculo_si_falta(
    PDO $pdo,
    int $personId,
    int $cargoId,
    int $sourceId,
    int $organizationId
): void {
    $lookup = $pdo->prepare(
        'SELECT id FROM vinculo
         WHERE persona_id = :persona_id
           AND cargo_id = :cargo_id
           AND fuente_id = :fuente_id
         LIMIT 1'
    );
    $lookup->execute([
        'persona_id' => $personId,
        'cargo_id' => $cargoId,
        'fuente_id' => $sourceId,
    ]);
    if ($lookup->fetchColumn() !== false) {
        return;
    }

    $insert = $pdo->prepare(
        'INSERT INTO vinculo (persona_id, organizacion_id, cargo_id, fuente_id)
         VALUES (:persona_id, :organizacion_id, :cargo_id, :fuente_id)'
    );
    $insert->execute([
        'persona_id' => $personId,
        'organizacion_id' => $organizationId,
        'cargo_id' => $cargoId,
        'fuente_id' => $sourceId,
    ]);
}
