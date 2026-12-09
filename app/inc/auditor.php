<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

const AUDITOR_FAMILIAS = [
    'compras_bienes',
    'materiales_almacenes',
    'usuario_tecnico',
];

const AUDITOR_NIVELES = [
    'gerencia',
    'jefatura',
    'profesional',
];

const AUDITOR_MENSAJE_CIERRE = 'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos';

function estado_celda(array $celda, array $afirmaciones): string
{
    if ((int) $celda['aplica'] === 0) {
        return 'no_aplica';
    }

    foreach ($afirmaciones as $afirmacion) {
        if (
            in_array(
                $afirmacion['estado_evidencia'],
                ['confirmado_cliente', 'corroborado_independiente'],
                true
            )
            && $afirmacion['vigencia'] === 'vigente'
        ) {
            return 'con_evidencia_cliente';
        }
    }

    foreach ($afirmaciones as $afirmacion) {
        if (
            in_array(
                $afirmacion['estado_evidencia'],
                ['reportado_tercero', 'declarado_profesional', 'validado_usuario'],
                true
            )
            || (
                $afirmacion['estado_evidencia'] === 'confirmado_cliente'
                && $afirmacion['vigencia'] === 'vigencia_pendiente'
            )
        ) {
            return 'evidencia_parcial';
        }
    }

    if ($afirmaciones !== []) {
        foreach ($afirmaciones as $afirmacion) {
            if (!in_array($afirmacion['estado_evidencia'], ['sugerido_preverix', 'pendiente_conflicto'], true)) {
                return 'evidencia_parcial';
            }
        }

        return 'solo_sugerida';
    }

    return 'sin_evidencia';
}

function motivo_estado_celda(string $estado): string
{
    return match ($estado) {
        'no_aplica' => 'La celda no aplica para este expediente.',
        'con_evidencia_cliente' => 'Hay una afirmación vigente confirmada por el cliente o corroborada independientemente.',
        'evidencia_parcial' => 'Hay afirmaciones actuales, pero ninguna está vigente y confirmada por el cliente o corroborada independientemente.',
        'solo_sugerida' => 'Las afirmaciones actuales son sugerencias de PREVERIX o están en conflicto; falta respaldo verificable.',
        'sin_evidencia' => 'No hay afirmaciones actuales de cargos de esta familia y nivel ni de sus vínculos.',
        default => throw new InvalidArgumentException('Estado de celda no reconocido.'),
    };
}

function auditor_indexar_celdas(array $celdas): array
{
    $matrixByKey = [];
    foreach ($celdas as $cell) {
        $key = $cell['familia'] . '|' . $cell['nivel'];
        if (isset($matrixByKey[$key])) {
            throw new RuntimeException('La matriz contiene celdas duplicadas para una familia y nivel.');
        }
        $matrixByKey[$key] = $cell;
    }

    $expectedCellCount = count(AUDITOR_FAMILIAS) * count(AUDITOR_NIVELES);
    if (count($matrixByKey) !== $expectedCellCount) {
        throw new RuntimeException('La matriz debe contener exactamente las nueve celdas auditables.');
    }

    foreach (AUDITOR_FAMILIAS as $family) {
        foreach (AUDITOR_NIVELES as $level) {
            $key = $family . '|' . $level;
            if (!isset($matrixByKey[$key])) {
                throw new RuntimeException('Falta una celda requerida en la matriz: ' . $key);
            }
        }
    }

    return $matrixByKey;
}

function armar_resultado_auditoria(
    array $celdas,
    array $cargos,
    array $afirmaciones,
    bool $simularCoberturaCompleta = false
): array {
    $matrixByKey = auditor_indexar_celdas($celdas);
    $cellKeys = [];
    foreach (AUDITOR_FAMILIAS as $family) {
        foreach (AUDITOR_NIVELES as $level) {
            $cellKeys[$family . '|' . $level] = true;
        }
    }

    $cargosByCell = array_fill_keys(array_keys($cellKeys), []);
    foreach ($cargos as $cargo) {
        $key = $cargo['familia'] . '|' . $cargo['nivel'];
        if (isset($cargosByCell[$key])) {
            $cargo['id'] = (int) $cargo['id'];
            $cargo['es_simulado'] = (bool) $cargo['es_simulado'];
            $cargosByCell[$key][] = $cargo;
        }
    }

    $assertionsByCargo = [];
    foreach ($afirmaciones as $assertion) {
        $cargoId = (int) $assertion['cargo_id'];
        $assertionsByCargo[$cargoId][] = [
            'estado_evidencia' => $assertion['estado_evidencia'],
            'vigencia' => $assertion['vigencia'],
        ];
    }

    $resultCells = [];
    $voids = [];
    foreach (AUDITOR_FAMILIAS as $family) {
        foreach (AUDITOR_NIVELES as $level) {
            $key = $family . '|' . $level;
            $cell = $matrixByKey[$key];
            $cell['aplica'] = (int) $cell['aplica'];
            $cellCargos = $cargosByCell[$key];
            $cellAssertions = [];
            foreach ($cellCargos as $cargo) {
                foreach ($assertionsByCargo[$cargo['id']] ?? [] as $assertion) {
                    $cellAssertions[] = $assertion;
                }
            }

            $state = $simularCoberturaCompleta && $cell['aplica'] === 1
                ? 'con_evidencia_cliente'
                : estado_celda($cell, $cellAssertions);
            $reason = motivo_estado_celda($state);
            $resultCells[] = [
                'familia' => $family,
                'nivel' => $level,
                'aplica' => $cell['aplica'],
                'estado' => $state,
                'motivo' => $reason,
                'total_cargos' => count($cellCargos),
                'total_afirmaciones' => count($cellAssertions),
                'consulta_es' => $cell['consulta_es'],
                'consulta_en' => $cell['consulta_en'],
                'cargos' => $cellCargos,
            ];

            if (in_array($state, ['sin_evidencia', 'solo_sugerida', 'evidencia_parcial'], true)) {
                $task = 'Investigar cargos de ' . $family . ' (' . $level . ') y obtener evidencia actual verificable.';
                $queries = [];
                if ($cell['consulta_es'] !== null && $cell['consulta_es'] !== '') {
                    $queries[] = 'consulta_es: ' . $cell['consulta_es'];
                }
                if ($cell['consulta_en'] !== null && $cell['consulta_en'] !== '') {
                    $queries[] = 'consulta_en: ' . $cell['consulta_en'];
                }
                if ($queries !== []) {
                    $task .= ' Ejecutar ' . implode('; ', $queries) . '.';
                }

                $voids[] = [
                    'familia' => $family,
                    'nivel' => $level,
                    'estado' => $state,
                    'motivo' => $reason,
                    'tarea' => $task,
                    'consulta_es' => $cell['consulta_es'],
                    'consulta_en' => $cell['consulta_en'],
                ];
            }
        }
    }

    return [
        'celdas' => $resultCells,
        'vacios' => $voids,
        'mensaje_cierre' => $voids === [] ? AUDITOR_MENSAJE_CIERRE : null,
        'simulacion' => $simularCoberturaCompleta,
    ];
}

function auditar(PDO $pdo, bool $simularCoberturaCompleta = false): array
{
    $matrixStatement = $pdo->query(
        'SELECT id, expediente_id, familia, nivel, aplica, consulta_es, consulta_en
         FROM celda_matriz
         WHERE expediente_id = (SELECT id FROM expediente ORDER BY id ASC LIMIT 1)'
    );
    $matrixRows = $matrixStatement->fetchAll();
    auditor_indexar_celdas($matrixRows);

    $cargoStatement = $pdo->query(
        "SELECT id, codigo, titulo_original, familia, nivel, es_simulado
         FROM cargo
         WHERE familia IN ('compras_bienes', 'materiales_almacenes', 'usuario_tecnico')
           AND nivel IN ('gerencia', 'jefatura', 'profesional')
         ORDER BY familia, nivel, titulo_original, id"
    );
    $assertionStatement = $pdo->query(
        "SELECT a.id, a.estado_evidencia, a.vigencia, a.entidad_id AS cargo_id
         FROM afirmacion a
         INNER JOIN cargo c
           ON a.tipo_entidad = 'cargo'
          AND a.entidad_id = c.id
         WHERE a.es_historico = 0
           AND c.familia IN ('compras_bienes', 'materiales_almacenes', 'usuario_tecnico')
           AND c.nivel IN ('gerencia', 'jefatura', 'profesional')
         UNION ALL
         SELECT a.id, a.estado_evidencia, a.vigencia, v.cargo_id
         FROM afirmacion a
         INNER JOIN vinculo v
           ON a.tipo_entidad = 'vinculo'
          AND a.entidad_id = v.id
         INNER JOIN cargo c ON c.id = v.cargo_id
         WHERE a.es_historico = 0
           AND c.familia IN ('compras_bienes', 'materiales_almacenes', 'usuario_tecnico')
           AND c.nivel IN ('gerencia', 'jefatura', 'profesional')"
    );

    return armar_resultado_auditoria(
        $matrixRows,
        $cargoStatement->fetchAll(),
        $assertionStatement->fetchAll(),
        $simularCoberturaCompleta
    );
}
