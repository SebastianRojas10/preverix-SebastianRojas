<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/db.php';

$families = [
    'compras_bienes' => 'Compras de bienes',
    'materiales_almacenes' => 'Materiales y almacenes',
    'usuario_tecnico' => 'Usuario técnico',
    'contratos' => 'Contratos',
];
$levels = [
    'gerencia' => 'Gerencia',
    'jefatura' => 'Jefatura',
    'profesional' => 'Profesional',
];
$evidenceStates = [
    'confirmado_cliente' => 'Confirmado por el cliente',
    'declarado_profesional' => 'Declarado por el profesional',
    'corroborado_independiente' => 'Corroborado por fuentes independientes',
    'reportado_tercero' => 'Reportado por tercero',
    'sugerido_preverix' => 'Sugerido por PREVERIX',
    'pendiente_conflicto' => 'Pendiente o en conflicto',
    'validado_usuario' => 'Validado por el usuario',
];
$validities = [
    'vigente' => 'Vigente',
    'vigencia_pendiente' => 'Vigencia pendiente',
    'historico' => 'Histórico',
];

$filters = [];
foreach ([
    'familia' => $families,
    'nivel' => $levels,
    'estado_evidencia' => $evidenceStates,
    'vigencia' => $validities,
] as $parameter => $options) {
    $value = $_GET[$parameter] ?? '';
    $filters[$parameter] = is_string($value) && isset($options[$value]) ? $value : '';
}
$onlyUnassigned = isset($_GET['solo_sin_titular'])
    && is_string($_GET['solo_sin_titular'])
    && $_GET['solo_sin_titular'] === '1';
$assertionHistoricalFilter = $filters['vigencia'] === 'historico' ? 1 : 0;

$cargoRows = [];
$personRows = [];
$databaseError = '';

try {
    $pdo = db();

    $cargoConditions = [];
    $cargoParameters = [];
    if ($filters['familia'] !== '') {
        $cargoConditions[] = 'c.familia = :cargo_familia';
        $cargoParameters['cargo_familia'] = $filters['familia'];
    }
    if ($filters['nivel'] !== '') {
        $cargoConditions[] = 'c.nivel = :cargo_nivel';
        $cargoParameters['cargo_nivel'] = $filters['nivel'];
    }
    if ($filters['estado_evidencia'] !== '' || $filters['vigencia'] !== '') {
        $assertionConditions = [
            'a.tipo_entidad = \'cargo\'',
            'a.entidad_id = c.id',
            'a.es_historico = ' . $assertionHistoricalFilter,
        ];
        if ($filters['estado_evidencia'] !== '') {
            $assertionConditions[] = 'a.estado_evidencia = :cargo_estado_evidencia';
            $cargoParameters['cargo_estado_evidencia'] = $filters['estado_evidencia'];
        }
        if ($filters['vigencia'] !== '') {
            $assertionConditions[] = 'a.vigencia = :cargo_vigencia';
            $cargoParameters['cargo_vigencia'] = $filters['vigencia'];
        }
        $cargoConditions[] = 'EXISTS (
            SELECT 1
            FROM afirmacion a
            WHERE ' . implode(' AND ', $assertionConditions) . '
        )';
    }
    if ($onlyUnassigned) {
        $cargoConditions[] = 'NOT EXISTS (
            SELECT 1 FROM vinculo v WHERE v.cargo_id = c.id
        )';
    }

    $cargoSql = '
        SELECT
            c.id,
            c.codigo,
            c.titulo_original,
            c.idioma,
            c.traduccion,
            c.familia,
            c.nivel,
            c.es_simulado,
            s.nombre AS sede,
            (
                SELECT GROUP_CONCAT(DISTINCT p.nombre_completo ORDER BY p.nombre_completo SEPARATOR \'||\')
                FROM vinculo v
                INNER JOIN persona p ON p.id = v.persona_id
                WHERE v.cargo_id = c.id
            ) AS titulares,
            (
                SELECT GROUP_CONCAT(DISTINCT a.estado_evidencia ORDER BY a.estado_evidencia SEPARATOR \',\')
                FROM afirmacion a
                WHERE a.tipo_entidad = \'cargo\'
                  AND a.entidad_id = c.id
                  AND a.es_historico = ' . $assertionHistoricalFilter . '
            ) AS estados_evidencia,
            (
                SELECT GROUP_CONCAT(DISTINCT a.vigencia ORDER BY a.vigencia SEPARATOR \',\')
                FROM afirmacion a
                WHERE a.tipo_entidad = \'cargo\'
                  AND a.entidad_id = c.id
                  AND a.es_historico = ' . $assertionHistoricalFilter . '
            ) AS vigencias
        FROM cargo c
        LEFT JOIN sede s ON s.id = c.sede_id
    ';
    if ($cargoConditions !== []) {
        $cargoSql .= ' WHERE ' . implode(' AND ', $cargoConditions);
    }
    $cargoSql .= ' ORDER BY c.familia, c.nivel, c.titulo_original';

    $cargoStatement = $pdo->prepare($cargoSql);
    $cargoStatement->execute($cargoParameters);
    $cargoRows = $cargoStatement->fetchAll();

    $personConditions = [];
    $personParameters = [];
    if ($filters['familia'] !== '' || $filters['nivel'] !== '') {
        $linkedJobConditions = ['v.persona_id = p.id', 'v.cargo_id = c.id'];
        if ($filters['familia'] !== '') {
            $linkedJobConditions[] = 'c.familia = :persona_familia';
            $personParameters['persona_familia'] = $filters['familia'];
        }
        if ($filters['nivel'] !== '') {
            $linkedJobConditions[] = 'c.nivel = :persona_nivel';
            $personParameters['persona_nivel'] = $filters['nivel'];
        }
        $personConditions[] = 'EXISTS (
            SELECT 1
            FROM vinculo v
            INNER JOIN cargo c ON c.id = v.cargo_id
            WHERE ' . implode(' AND ', $linkedJobConditions) . '
        )';
    }
    if ($filters['estado_evidencia'] !== '' || $filters['vigencia'] !== '') {
        $assertionConditions = [
            'a.tipo_entidad = \'persona\'',
            'a.entidad_id = p.id',
            'a.es_historico = ' . $assertionHistoricalFilter,
        ];
        if ($filters['estado_evidencia'] !== '') {
            $assertionConditions[] = 'a.estado_evidencia = :persona_estado_evidencia';
            $personParameters['persona_estado_evidencia'] = $filters['estado_evidencia'];
        }
        if ($filters['vigencia'] !== '') {
            $assertionConditions[] = 'a.vigencia = :persona_vigencia';
            $personParameters['persona_vigencia'] = $filters['vigencia'];
        }
        $personConditions[] = 'EXISTS (
            SELECT 1
            FROM afirmacion a
            WHERE ' . implode(' AND ', $assertionConditions) . '
        )';
    }
    if ($onlyUnassigned) {
        $personConditions[] = 'NOT EXISTS (
            SELECT 1 FROM vinculo v
            WHERE v.persona_id = p.id AND v.cargo_id IS NOT NULL
        )';
    }

    $personSql = '
        SELECT
            p.id,
            p.codigo,
            p.nombre_completo,
            p.es_simulada,
            (
                SELECT GROUP_CONCAT(DISTINCT c.titulo_original ORDER BY c.titulo_original SEPARATOR \'||\')
                FROM vinculo v
                INNER JOIN cargo c ON c.id = v.cargo_id
                WHERE v.persona_id = p.id
            ) AS cargos_conocidos,
            (
                SELECT GROUP_CONCAT(DISTINCT a.estado_evidencia ORDER BY a.estado_evidencia SEPARATOR \',\')
                FROM afirmacion a
                WHERE a.tipo_entidad = \'persona\'
                  AND a.entidad_id = p.id
                  AND a.es_historico = ' . $assertionHistoricalFilter . '
            ) AS estados_evidencia,
            (
                SELECT GROUP_CONCAT(DISTINCT a.vigencia ORDER BY a.vigencia SEPARATOR \',\')
                FROM afirmacion a
                WHERE a.tipo_entidad = \'persona\'
                  AND a.entidad_id = p.id
                  AND a.es_historico = ' . $assertionHistoricalFilter . '
            ) AS vigencias
        FROM persona p
    ';
    if ($personConditions !== []) {
        $personSql .= ' WHERE ' . implode(' AND ', $personConditions);
    }
    $personSql .= ' ORDER BY p.nombre_completo';

    $personStatement = $pdo->prepare($personSql);
    $personStatement->execute($personParameters);
    $personRows = $personStatement->fetchAll();
} catch (RuntimeException $exception) {
    error_log('Directorio: ' . $exception->getMessage());
    http_response_code(503);
    $databaseError = 'No se pudo acceder a la base de datos. Revisa la configuración y la conexión a MySQL.';
}

$renderStates = static function (?string $states) use ($evidenceStates): string {
    if ($states === null || $states === '') {
        return '<span class="muted">Sin afirmaciones actuales</span>';
    }

    $html = [];
    foreach (explode(',', $states) as $state) {
        if (!isset($evidenceStates[$state])) {
            continue;
        }
        $class = $state === 'sugerido_preverix'
            ? 'evidence-state evidence-suggested'
            : ($state === 'confirmado_cliente' ? 'evidence-state evidence-confirmed' : 'evidence-state');
        $html[] = '<span class="' . $class . '">' . h($evidenceStates[$state]) . '</span>';
    }

    return $html === [] ? '<span class="muted">Sin afirmaciones actuales</span>' : implode(' ', $html);
};

$renderValidities = static function (?string $values) use ($validities): string {
    if ($values === null || $values === '') {
        return '<span class="muted">Sin afirmaciones actuales</span>';
    }

    $labels = [];
    foreach (explode(',', $values) as $value) {
        if (isset($validities[$value])) {
            $labels[] = $validities[$value];
        }
    }

    return $labels === [] ? '<span class="muted">Sin afirmaciones actuales</span>' : h(implode(', ', $labels));
};

$withQuery = static function (string $type, int $id): string {
    return 'detalle.php?' . http_build_query(['tipo' => $type, 'id' => $id]);
};

render_header('Directorio');
?>

<?php if ($databaseError !== ''): ?>
    <div class="notice notice-error" role="alert"><?= h($databaseError) ?></div>
<?php endif; ?>

<form class="directory-filters" method="get" action="directorio.php">
    <div class="field">
        <label for="familia">Familia</label>
        <select id="familia" name="familia">
            <option value="">Todas</option>
            <?php foreach ($families as $value => $label): ?>
                <option value="<?= h($value) ?>" <?= $filters['familia'] === $value ? 'selected' : '' ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="nivel">Nivel</label>
        <select id="nivel" name="nivel">
            <option value="">Todos</option>
            <?php foreach ($levels as $value => $label): ?>
                <option value="<?= h($value) ?>" <?= $filters['nivel'] === $value ? 'selected' : '' ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="estado_evidencia">Estado de evidencia</label>
        <select id="estado_evidencia" name="estado_evidencia">
            <option value="">Todos</option>
            <?php foreach ($evidenceStates as $value => $label): ?>
                <option value="<?= h($value) ?>" <?= $filters['estado_evidencia'] === $value ? 'selected' : '' ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="vigencia">Vigencia</label>
        <select id="vigencia" name="vigencia">
            <option value="">Todas</option>
            <?php foreach ($validities as $value => $label): ?>
                <option value="<?= h($value) ?>" <?= $filters['vigencia'] === $value ? 'selected' : '' ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <label class="checkbox-field" for="solo_sin_titular">
        <input id="solo_sin_titular" name="solo_sin_titular" type="checkbox" value="1"
               <?= $onlyUnassigned ? 'checked' : '' ?>>
        Solo cargos sin titular y personas sin cargo
    </label>
    <button class="button" type="submit">Aplicar filtros</button>
    <a class="clear-filters" href="directorio.php">Limpiar</a>
</form>

<section class="directory-section" aria-labelledby="cargos-heading">
    <h2 id="cargos-heading">Cargos</h2>
    <?php if ($cargoRows === []): ?>
        <p class="empty-state">Sin registros todavía para este filtro</p>
    <?php else: ?>
        <div class="table-scroll">
            <table class="directory-table">
                <thead>
                <tr>
                    <th scope="col">Código</th>
                    <th scope="col">Título original</th>
                    <th scope="col">Idioma</th>
                    <th scope="col">Traducción</th>
                    <th scope="col">Familia</th>
                    <th scope="col">Nivel</th>
                    <th scope="col">Sede</th>
                    <th scope="col">Titular</th>
                    <th scope="col">Estados de evidencia</th>
                    <th scope="col">Vigencias</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($cargoRows as $row): ?>
                    <?php $holders = $row['titulares'] === null ? [] : explode('||', $row['titulares']); ?>
                    <?php $siteName = $row['sede'] === null ? null : explode(' — ', $row['sede'], 2)[0]; ?>
                    <tr>
                        <td>
                            <?= h($row['codigo']) ?>
                            <?php if (str_starts_with($row['codigo'], 'DEMO-')): ?>
                                <span class="simulated-badge">Simulado</span>
                            <?php endif; ?>
                        </td>
                        <td><a href="<?= h($withQuery('cargo', (int) $row['id'])) ?>"><?= h($row['titulo_original']) ?></a></td>
                        <td><?= h($row['idioma']) ?></td>
                        <td><?= $row['traduccion'] === null ? '—' : h($row['traduccion']) ?></td>
                        <td><?= $row['familia'] === null ? 'Sin clasificar' : h($families[$row['familia']] ?? $row['familia']) ?></td>
                        <td><?= $row['nivel'] === null ? 'Sin clasificar' : h($levels[$row['nivel']] ?? $row['nivel']) ?></td>
                        <td><?= $siteName === null ? '—' : '<span title="' . h($row['sede']) . '">' . h($siteName) . '</span>' ?></td>
                        <td>
                            <?php if ($holders === []): ?>
                                <span class="muted">Sin titular</span>
                            <?php else: ?>
                                <?= h(implode(', ', $holders)) ?>
                            <?php endif; ?>
                        </td>
                        <td><?= $renderStates($row['estados_evidencia']) ?></td>
                        <td><?= $renderValidities($row['vigencias']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="directory-section" aria-labelledby="personas-heading">
    <h2 id="personas-heading">Personas</h2>
    <?php if ($personRows === []): ?>
        <p class="empty-state">Sin registros todavía para este filtro</p>
    <?php else: ?>
        <div class="table-scroll">
            <table class="directory-table">
                <thead>
                <tr>
                    <th scope="col">Código</th>
                    <th scope="col">Nombre</th>
                    <th scope="col">Cargo conocido</th>
                    <th scope="col">Estados de evidencia</th>
                    <th scope="col">Vigencias</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($personRows as $row): ?>
                    <?php $knownJobs = $row['cargos_conocidos'] === null ? [] : explode('||', $row['cargos_conocidos']); ?>
                    <tr>
                        <td>
                            <?= h($row['codigo']) ?>
                            <?php if (str_starts_with($row['codigo'], 'DEMO-')): ?>
                                <span class="simulated-badge">Simulado</span>
                            <?php endif; ?>
                        </td>
                        <td><a href="<?= h($withQuery('persona', (int) $row['id'])) ?>"><?= h($row['nombre_completo']) ?></a></td>
                        <td>
                            <?php if ($knownJobs === []): ?>
                                <span class="muted">Sin cargo conocido</span>
                            <?php else: ?>
                                <?= h(implode(', ', $knownJobs)) ?>
                            <?php endif; ?>
                        </td>
                        <td><?= $renderStates($row['estados_evidencia']) ?></td>
                        <td><?= $renderValidities($row['vigencias']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php render_footer(); ?>
