<?php
declare(strict_types=1);

const PLAN_R01_HITOS = [
    'registro',
    'categoria',
    'interlocutor',
    'presentacion',
    'evaluacion',
    'solicitud_cotizacion',
];

const PLAN_R01_ESTADOS_EVIDENCIA = [
    'confirmado_cliente',
    'declarado_profesional',
    'corroborado_independiente',
    'reportado_tercero',
    'sugerido_preverix',
    'pendiente_conflicto',
    'validado_usuario',
];

const PLAN_R01_ADVERTENCIA = 'El plan no garantiza una solicitud de cotización.';

function plan_r01_contiene_contacto(string $texto): bool
{
    if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $texto) === 1) {
        return true;
    }

    if (preg_match_all('/(?<![\p{L}\d])\+?\d(?:[\d\s().-]{5,}\d)(?![\p{L}\d])/u', $texto, $matches) > 0) {
        foreach ($matches[0] as $match) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', trim($match)) === 1) {
                continue;
            }
            if (preg_match_all('/\d/', $match) >= 7) {
                return true;
            }
        }
    }

    return false;
}

function plan_r01_revisar_textos(mixed $value, string $path, array &$errors): void
{
    if (is_string($value)) {
        if (plan_r01_contiene_contacto($value)) {
            preg_match('/plan_r01\]\[(\d+)\]/', $path, $stepMatch);
            $stepLabel = isset($stepMatch[1]) ? 'Paso ' . ((int) $stepMatch[1] + 1) : 'Plan';
            $errors[] = $stepLabel . ': el texto contiene un correo electrónico o un posible teléfono.';
        }
        return;
    }

    if (!is_array($value)) {
        return;
    }

    foreach ($value as $key => $child) {
        plan_r01_revisar_textos($child, $path . '[' . (string) $key . ']', $errors);
    }
}

function validar_plan_con_datos(string $json, array $afirmaciones, array $cargos): array
{
    $object = json_decode($json);
    if (json_last_error() !== JSON_ERROR_NONE || !is_object($object)) {
        return [
            'ok' => false,
            'errores' => ['Plan: el JSON no es válido o la raíz no es un objeto.'],
            'plan' => null,
        ];
    }

    $plan = json_decode($json, true);
    if (!is_array($plan)) {
        return [
            'ok' => false,
            'errores' => ['Plan: el JSON no tiene una estructura válida.'],
            'plan' => null,
        ];
    }

    $errors = [];
    foreach (['plan_r01', 'vacios_que_limitan_el_plan', 'advertencia'] as $requiredKey) {
        if (!array_key_exists($requiredKey, $plan)) {
            $errors[] = 'Plan: falta la clave obligatoria ' . $requiredKey . '.';
        }
    }

    if (
        array_key_exists('advertencia', $plan)
        && (!is_string($plan['advertencia']) || $plan['advertencia'] !== PLAN_R01_ADVERTENCIA)
    ) {
        $errors[] = 'Plan: la advertencia no coincide exactamente con el texto requerido.';
    }
    if (
        array_key_exists('vacios_que_limitan_el_plan', $plan)
        && (!is_array($plan['vacios_que_limitan_el_plan']) || !array_is_list($plan['vacios_que_limitan_el_plan']))
    ) {
        $errors[] = 'Plan: vacios_que_limitan_el_plan debe ser una lista.';
    }

    $steps = $plan['plan_r01'] ?? null;
    if (!is_array($steps) || !array_is_list($steps)) {
        $errors[] = 'Plan: plan_r01 debe ser una lista de pasos.';
        $steps = [];
    }

    if (count($steps) < 5 || count($steps) > 8) {
        $errors[] = 'Plan: plan_r01 debe contener entre 5 y 8 pasos.';
    }

    $requiredFields = [
        'paso',
        'hito',
        'accion',
        'cargo_o_canal',
        'pertinencia',
        'confianza',
        'afirmaciones_citadas',
        'es_verificacion',
        'simulado',
    ];
    $coveredMilestones = [];
    $assertionsByCode = [];
    foreach ($afirmaciones as $assertion) {
        if (
            isset($assertion['codigo'])
            && (!array_key_exists('es_historico', $assertion) || (int) $assertion['es_historico'] === 0)
        ) {
            $assertionsByCode[$assertion['codigo']] ??= $assertion;
        }
    }
    $jobsByCode = [];
    foreach ($cargos as $job) {
        if (isset($job['codigo'])) {
            $jobsByCode[strtoupper($job['codigo'])] ??= $job;
        }
    }

    foreach ($steps as $index => $step) {
        $stepNumber = $index + 1;
        $label = 'Paso ' . $stepNumber;

        if (!is_array($step)) {
            $errors[] = $label . ': debe ser un objeto JSON.';
            continue;
        }

        foreach ($requiredFields as $field) {
            if (!array_key_exists($field, $step)) {
                $errors[] = $label . ': falta el campo ' . $field . '.';
            }
        }

        if (isset($step['paso']) && (!is_int($step['paso']) || $step['paso'] !== $stepNumber)) {
            $errors[] = $label . ': los números de paso deben ser consecutivos desde 1.';
        }

        $milestone = $step['hito'] ?? null;
        if (!is_string($milestone) || !in_array($milestone, PLAN_R01_HITOS, true)) {
            $errors[] = $label . ': hito no reconocido.';
        } else {
            $coveredMilestones[$milestone] = true;
        }

        foreach (['accion', 'cargo_o_canal', 'confianza'] as $textField) {
            if (array_key_exists($textField, $step) && !is_string($step[$textField])) {
                $errors[] = $label . ': ' . $textField . ' debe ser texto.';
            }
        }

        if (
            array_key_exists('confianza', $step)
            && (
                !is_string($step['confianza'])
                || !in_array($step['confianza'], PLAN_R01_ESTADOS_EVIDENCIA, true)
            )
        ) {
            $errors[] = $label . ': confianza debe ser un estado de evidencia reconocido.';
        }

        $relevance = $step['pertinencia'] ?? null;
        if (!is_string($relevance) || !in_array($relevance, ['alta', 'media', 'baja'], true)) {
            $message = is_string($relevance) && in_array($relevance, PLAN_R01_ESTADOS_EVIDENCIA, true)
                ? 'pertinencia no puede contener un estado de evidencia; use confianza.'
                : 'pertinencia debe ser alta, media o baja.';
            $errors[] = $label . ': ' . $message;
        }

        foreach (['es_verificacion', 'simulado'] as $booleanField) {
            if (array_key_exists($booleanField, $step) && !is_bool($step[$booleanField])) {
                $errors[] = $label . ': ' . $booleanField . ' debe ser booleano.';
            }
        }

        $citations = $step['afirmaciones_citadas'] ?? null;
        $firstAssertion = null;
        if (!is_array($citations) || !array_is_list($citations)) {
            $errors[] = $label . ': afirmaciones_citadas debe ser una lista no vacía.';
            $citations = [];
        } elseif ($citations === []) {
            $errors[] = $label . ': afirmaciones_citadas no puede estar vacía.';
        } else {
            foreach ($citations as $citationIndex => $citation) {
                if (!is_string($citation) || preg_match('/^AF-\d+$/D', $citation) !== 1) {
                    $errors[] = $label . ': cada cita debe ser un código AF válido.';
                    continue;
                }

                $assertion = $assertionsByCode[$citation] ?? false;
                if ($assertion === false) {
                    $errors[] = $label . ': la afirmación ' . $citation . ' no existe o no es actual.';
                    continue;
                }
                if ($citationIndex === 0) {
                    $firstAssertion = $assertion;
                }
            }
        }

        if ($firstAssertion !== null) {
            if (
                isset($step['confianza'])
                && (!is_string($step['confianza']) || $step['confianza'] !== $firstAssertion['estado_evidencia'])
            ) {
                $errors[] = $label . ': confianza debe coincidir con el estado de la primera afirmación citada.';
            }

            if (
                ($step['es_verificacion'] ?? null) === false
                && (
                    in_array(
                        $firstAssertion['estado_evidencia'],
                        ['sugerido_preverix', 'pendiente_conflicto'],
                        true
                    )
                    || $firstAssertion['vigencia'] !== 'vigente'
                )
            ) {
                $errors[] = $label . ': la primera afirmación requiere verificación.';
            }
        }

        $jobCode = $step['cargo_o_canal'] ?? null;
        if (is_string($jobCode) && preg_match('/^[A-Z][A-Z0-9]*(?:[-_][A-Z0-9]+)+$/iD', $jobCode) === 1) {
            $job = $jobsByCode[strtoupper($jobCode)] ?? false;
            if ($job === false) {
                $errors[] = $label . ': el código de cargo ' . $jobCode . ' no existe.';
            } elseif (($step['simulado'] ?? null) === false && (int) $job['es_simulado'] === 1) {
                $errors[] = $label . ': un cargo simulado no puede marcarse como no simulado.';
            }
        }
    }

    foreach (PLAN_R01_HITOS as $milestone) {
        if (!isset($coveredMilestones[$milestone])) {
            $errors[] = 'Plan: falta cubrir el hito ' . $milestone . '.';
        }
    }

    plan_r01_revisar_textos($plan, '', $errors);

    return [
        'ok' => $errors === [],
        'errores' => $errors,
        'plan' => $plan,
    ];
}

function validar_plan(PDO $pdo, string $json): array
{
    $decodedObject = json_decode($json);
    if (json_last_error() !== JSON_ERROR_NONE || !is_object($decodedObject)) {
        return validar_plan_con_datos($json, [], []);
    }

    $plan = json_decode($json, true);
    if (!is_array($plan)) {
        return validar_plan_con_datos($json, [], []);
    }

    $assertionCodes = [];
    $jobCodes = [];
    $steps = $plan['plan_r01'] ?? null;
    if (is_array($steps) && array_is_list($steps)) {
        foreach ($steps as $step) {
            if (!is_array($step)) {
                continue;
            }

            $citations = $step['afirmaciones_citadas'] ?? null;
            if (is_array($citations) && array_is_list($citations)) {
                foreach ($citations as $citation) {
                    if (is_string($citation) && preg_match('/^AF-\d+$/D', $citation) === 1) {
                        $assertionCodes[$citation] = true;
                    }
                }
            }

            $jobCode = $step['cargo_o_canal'] ?? null;
            if (is_string($jobCode) && preg_match('/^[A-Z][A-Z0-9]*(?:[-_][A-Z0-9]+)+$/iD', $jobCode) === 1) {
                $jobCodes[$jobCode] = true;
            }
        }
    }

    $assertions = [];
    if ($assertionCodes !== []) {
        $assertionQuery = $pdo->prepare(
            'SELECT codigo, estado_evidencia, vigencia, es_historico
             FROM afirmacion
             WHERE codigo = :codigo AND es_historico = 0
             LIMIT 1'
        );
        foreach (array_keys($assertionCodes) as $code) {
            $assertionQuery->execute(['codigo' => $code]);
            $assertion = $assertionQuery->fetch();
            if ($assertion !== false) {
                $assertions[] = $assertion;
            }
        }
    }

    $jobs = [];
    if ($jobCodes !== []) {
        $jobQuery = $pdo->prepare('SELECT codigo, es_simulado FROM cargo WHERE codigo = :codigo LIMIT 1');
        foreach (array_keys($jobCodes) as $code) {
            $jobQuery->execute(['codigo' => $code]);
            $job = $jobQuery->fetch();
            if ($job !== false) {
                $jobs[] = $job;
            }
        }
    }

    return validar_plan_con_datos(
        $json,
        $assertions,
        $jobs
    );
}
