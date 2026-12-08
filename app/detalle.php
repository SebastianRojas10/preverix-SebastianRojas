<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/db.php';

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

$type = $_GET['tipo'] ?? null;
$rawId = $_GET['id'] ?? null;
$entityId = is_string($rawId) && preg_match('/^[1-9][0-9]*$/D', $rawId) === 1
    ? filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;
$requestError = '';

if (!is_string($type) || !in_array($type, ['cargo', 'persona'], true) || $entityId === false) {
    http_response_code(400);
    $requestError = 'Solicitud inválida. Indica un tipo y un identificador válidos.';
}

$entity = null;
$source = null;
$relatedPeople = [];
$relatedJobs = [];
$assertions = [];
$historyByAssertion = [];
$databaseError = '';

if ($requestError === '') {
    try {
        $pdo = db();

        if ($type === 'cargo') {
            $entityStatement = $pdo->prepare(
                'SELECT c.id, c.codigo, c.titulo_original, c.idioma, c.traduccion,
                        c.familia, c.nivel, c.es_simulado, s.nombre AS sede,
                        f.codigo AS fuente_codigo, f.url AS fuente_url,
                        f.es_simulada AS fuente_es_simulada,
                        f.fecha_dato AS fuente_fecha_dato,
                        f.fecha_consulta AS fuente_fecha_consulta
                 FROM cargo c
                 LEFT JOIN sede s ON s.id = c.sede_id
                 INNER JOIN fuente f ON f.id = c.fuente_id
                 WHERE c.id = :id
                 LIMIT 1'
            );
            $entityStatement->execute(['id' => $entityId]);
            $entity = $entityStatement->fetch();

            if ($entity !== false) {
                $peopleStatement = $pdo->prepare(
                    'SELECT DISTINCT p.id, p.nombre_completo
                     FROM vinculo v
                     INNER JOIN persona p ON p.id = v.persona_id
                     WHERE v.cargo_id = :cargo_id
                     ORDER BY p.nombre_completo'
                );
                $peopleStatement->execute(['cargo_id' => $entityId]);
                $relatedPeople = $peopleStatement->fetchAll();
            }
        } else {
            $entityStatement = $pdo->prepare(
                'SELECT id, codigo, nombre_completo, es_simulada
                 FROM persona
                 WHERE id = :id
                 LIMIT 1'
            );
            $entityStatement->execute(['id' => $entityId]);
            $entity = $entityStatement->fetch();

            if ($entity !== false) {
                $jobsStatement = $pdo->prepare(
                    'SELECT DISTINCT c.id, c.codigo, c.titulo_original
                     FROM vinculo v
                     INNER JOIN cargo c ON c.id = v.cargo_id
                     WHERE v.persona_id = :persona_id
                     ORDER BY c.titulo_original'
                );
                $jobsStatement->execute(['persona_id' => $entityId]);
                $relatedJobs = $jobsStatement->fetchAll();
            }
        }

        if ($entity === false) {
            http_response_code(404);
            $requestError = 'No se encontró el registro solicitado.';
            $entity = null;
        } else {
            $assertionStatement = $pdo->prepare(
                'SELECT a.id, a.atributo, a.valor, a.texto_literal, a.estado_evidencia,
                        a.vigencia, a.version, a.afirmacion_previa_id, a.creado_por,
                        a.creado_en, f.id AS fuente_id, f.codigo AS fuente_codigo,
                        f.url AS fuente_url, f.es_simulada AS fuente_es_simulada,
                        f.fecha_dato, f.fecha_consulta
                 FROM afirmacion a
                 INNER JOIN fuente f ON f.id = a.fuente_id
                 WHERE a.tipo_entidad = :tipo_entidad
                   AND a.entidad_id = :entidad_id
                   AND a.es_historico = 0
                 ORDER BY a.atributo, a.id'
            );
            $assertionStatement->execute([
                'tipo_entidad' => $type,
                'entidad_id' => $entityId,
            ]);
            $assertions = $assertionStatement->fetchAll();

            if ($type === 'cargo') {
                $source = [
                    'codigo' => $entity['fuente_codigo'],
                    'url' => $entity['fuente_url'],
                    'es_simulada' => $entity['fuente_es_simulada'],
                    'fecha_dato' => $entity['fuente_fecha_dato'],
                    'fecha_consulta' => $entity['fuente_fecha_consulta'],
                ];
            }

            $historyStatement = $pdo->prepare(
                'SELECT a.id, a.version, a.valor, a.estado_evidencia, a.vigencia,
                        a.afirmacion_previa_id, a.es_historico, a.creado_por, a.creado_en,
                        f.codigo AS fuente_codigo, f.url AS fuente_url
                 FROM afirmacion a
                 INNER JOIN fuente f ON f.id = a.fuente_id
                 WHERE a.id = :id
                 LIMIT 1'
            );

            foreach ($assertions as $assertion) {
                if ((int) $assertion['version'] <= 1) {
                    continue;
                }

                $versions = [];
                $previousId = $assertion['id'];
                $seenIds = [];
                while ($previousId !== null) {
                    $previousId = (int) $previousId;
                    if (isset($seenIds[$previousId])) {
                        throw new RuntimeException('Se detectó un ciclo en el historial de afirmaciones.');
                    }
                    $seenIds[$previousId] = true;

                    $historyStatement->execute(['id' => $previousId]);
                    $version = $historyStatement->fetch();
                    if ($version === false) {
                        throw new RuntimeException('No se encontró una versión previa de una afirmación.');
                    }

                    $versions[] = $version;
                    $previousId = $version['afirmacion_previa_id'];
                }

                $historyByAssertion[(int) $assertion['id']] = array_reverse($versions);
            }
        }
    } catch (RuntimeException $exception) {
        error_log('Detalle con evidencia: ' . $exception->getMessage());
        http_response_code(503);
        $databaseError = 'No se pudo cargar el detalle. Revisa la configuración y la conexión a MySQL.';
    }
}

$renderEvidenceState = static function (string $state) use ($evidenceStates): string {
    if (!isset($evidenceStates[$state])) {
        return h($state);
    }
    $class = $state === 'sugerido_preverix'
        ? 'evidence-state evidence-suggested'
        : ($state === 'confirmado_cliente' ? 'evidence-state evidence-confirmed' : 'evidence-state');

    return '<span class="' . $class . '">' . h($evidenceStates[$state]) . '</span>';
};

$renderValidity = static function (string $validity) use ($validities): string {
    return h($validities[$validity] ?? $validity);
};

$renderSource = static function (string $code, string $url): string {
    $output = '<a href="' . h($url) . '" target="_blank" rel="noopener noreferrer">' . h($code) . '</a>';
    if (str_starts_with($code, 'DEMO-')) {
        $output .= ' <span class="simulated-badge">Simulado</span>';
    }

    return $output;
};

$title = $requestError !== '' ? 'Detalle' : ($type === 'cargo' ? 'Detalle del cargo' : 'Detalle de la persona');
render_header($title);
?>

<?php if ($requestError !== ''): ?>
    <div class="notice notice-error" role="alert"><?= h($requestError) ?></div>
<?php elseif ($databaseError !== ''): ?>
    <div class="notice notice-error" role="alert"><?= h($databaseError) ?></div>
<?php elseif ($entity !== null): ?>
    <?php if (isset($_GET['guardado']) && $_GET['guardado'] === '1'): ?>
        <div class="notice notice-success" role="status">La afirmación se guardó correctamente.</div>
    <?php endif; ?>
    <?php if ($type === 'cargo'): ?>
        <section class="detail-section" aria-labelledby="entity-heading">
            <h2 id="entity-heading">Datos del cargo</h2>
            <dl class="detail-grid">
                <div><dt>Código</dt><dd>
                    <?= h($entity['codigo']) ?>
                    <?php if (str_starts_with($entity['codigo'], 'DEMO-')): ?>
                        <span class="simulated-badge">Simulado</span>
                    <?php endif; ?>
                </dd></div>
                <div><dt>Título original</dt><dd><?= h($entity['titulo_original']) ?></dd></div>
                <div><dt>Idioma del título</dt><dd><?= h($entity['idioma']) ?></dd></div>
                <div><dt>Traducción</dt><dd><?= $entity['traduccion'] === null ? 'No requiere traducción' : h($entity['traduccion']) ?></dd></div>
                <div><dt>Familia</dt><dd><?= $entity['familia'] === null ? 'Sin clasificar' : h($families[$entity['familia']] ?? $entity['familia']) ?></dd></div>
                <div><dt>Nivel</dt><dd><?= $entity['nivel'] === null ? 'Sin clasificar' : h($levels[$entity['nivel']] ?? $entity['nivel']) ?></dd></div>
                <div><dt>Sede</dt><dd><?= $entity['sede'] === null ? '—' : h($entity['sede']) ?></dd></div>
                <div><dt>Fuente del cargo</dt><dd>
                    <?= $renderSource($source['codigo'], $source['url']) ?>
                </dd></div>
                <div class="detail-wide"><dt>Titulares</dt><dd>
                    <?php if ($relatedPeople === []): ?>
                        Sin titular
                    <?php else: ?>
                        <?= h(implode(', ', array_column($relatedPeople, 'nombre_completo'))) ?>
                    <?php endif; ?>
                </dd></div>
            </dl>
        </section>
    <?php else: ?>
        <section class="detail-section" aria-labelledby="entity-heading">
            <h2 id="entity-heading">Datos de la persona</h2>
            <dl class="detail-grid">
                <div><dt>Código</dt><dd>
                    <?= h($entity['codigo']) ?>
                    <?php if (str_starts_with($entity['codigo'], 'DEMO-')): ?>
                        <span class="simulated-badge">Simulado</span>
                    <?php endif; ?>
                </dd></div>
                <div><dt>Nombre</dt><dd><?= h($entity['nombre_completo']) ?></dd></div>
                <div class="detail-wide"><dt>Cargos conocidos</dt><dd>
                    <?php if ($relatedJobs === []): ?>
                        Sin cargo conocido
                    <?php else: ?>
                        <?= h(implode(', ', array_column($relatedJobs, 'titulo_original'))) ?>
                    <?php endif; ?>
                </dd></div>
            </dl>
        </section>
    <?php endif; ?>

    <p>
        <a class="button button-link" href="<?= h('afirmacion.php?' . http_build_query(['tipo' => $type, 'id' => $entityId])) ?>">
            Registrar afirmación
        </a>
    </p>

    <section class="detail-section" aria-labelledby="assertions-heading">
        <h2 id="assertions-heading">Afirmaciones actuales</h2>
        <?php if ($assertions === []): ?>
            <p class="empty-state">Este registro todavía no tiene afirmaciones</p>
        <?php else: ?>
            <div class="table-scroll">
                <table class="directory-table">
                    <thead>
                    <tr>
                        <th scope="col">Atributo</th>
                        <th scope="col">Valor</th>
                        <th scope="col">Texto literal</th>
                        <th scope="col">Estado de evidencia</th>
                        <th scope="col">Vigencia</th>
                        <th scope="col">Fuente</th>
                        <th scope="col">Fecha del dato</th>
                        <th scope="col">Fecha de consulta</th>
                        <th scope="col">Versión</th>
                        <th scope="col">Acción</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($assertions as $assertion): ?>
                        <tr>
                            <td><?= h($assertion['atributo']) ?></td>
                            <td><?= h($assertion['valor']) ?></td>
                            <td><?= $assertion['texto_literal'] === null ? '—' : h($assertion['texto_literal']) ?></td>
                            <td><?= $renderEvidenceState($assertion['estado_evidencia']) ?></td>
                            <td><?= $renderValidity($assertion['vigencia']) ?></td>
                            <td><?= $renderSource($assertion['fuente_codigo'], $assertion['fuente_url']) ?></td>
                            <td><?= $assertion['fecha_dato'] === null ? 'Sin fecha' : h($assertion['fecha_dato']) ?></td>
                            <td><?= h($assertion['fecha_consulta']) ?></td>
                            <td><?= h((string) $assertion['version']) ?></td>
                            <td><a href="<?= h('afirmacion.php?' . http_build_query(['corregir' => (int) $assertion['id']])) ?>">Corregir</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="detail-section" aria-labelledby="history-heading">
        <h2 id="history-heading">Historial de versiones</h2>
        <?php if ($historyByAssertion === []): ?>
            <p class="empty-state">No hay afirmaciones con versiones anteriores.</p>
        <?php else: ?>
            <?php foreach ($assertions as $assertion): ?>
                <?php $versions = $historyByAssertion[(int) $assertion['id']] ?? []; ?>
                <?php if ($versions !== []): ?>
                    <div class="history-group">
                        <h3><?= h($assertion['atributo']) ?> — <?= h($assertion['valor']) ?></h3>
                        <div class="table-scroll">
                            <table class="directory-table history-table">
                                <thead>
                                <tr>
                                    <th scope="col">Versión</th>
                                    <th scope="col">Valor</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col">Vigencia</th>
                                    <th scope="col">Fuente</th>
                                    <th scope="col">Creado por</th>
                                    <th scope="col">Creado en</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($versions as $version): ?>
                                    <tr class="<?= (int) $version['es_historico'] === 1 ? 'history-row historical' : 'history-row current' ?>">
                                        <td><?= h((string) $version['version']) ?></td>
                                        <td><?= h($version['valor']) ?></td>
                                        <td><?= $renderEvidenceState($version['estado_evidencia']) ?></td>
                                        <td><?= $renderValidity($version['vigencia']) ?></td>
                                        <td><?= $renderSource($version['fuente_codigo'], $version['fuente_url']) ?></td>
                                        <td><?= h($version['creado_por']) ?></td>
                                        <td><?= h($version['creado_en']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php render_footer(); ?>
