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

$correctionParameter = $_GET['corregir'] ?? null;
$rawType = $_GET['tipo'] ?? null;
$rawEntityId = $_GET['id'] ?? null;
$isCorrection = $correctionParameter !== null;
$requestError = '';
$correctionId = is_string($correctionParameter)
    && preg_match('/^[1-9][0-9]*$/D', $correctionParameter) === 1
    ? filter_var($correctionParameter, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;
$entityId = is_string($rawEntityId)
    && preg_match('/^[1-9][0-9]*$/D', $rawEntityId) === 1
    ? filter_var($rawEntityId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;
$type = is_string($rawType) ? $rawType : '';

if ($isCorrection) {
    if ($correctionId === false || $rawType !== null || $rawEntityId !== null) {
        $requestError = 'Solicitud inválida. Indica un identificador de afirmación válido.';
    }
} elseif (!in_array($type, ['cargo', 'persona'], true) || $entityId === false) {
    $requestError = 'Solicitud inválida. Indica un tipo y un identificador válidos.';
}
if ($requestError !== '') {
    http_response_code(400);
}

$formValues = [
    'atributo' => '',
    'valor' => '',
    'texto_literal' => '',
    'fuente_id' => '',
    'estado_evidencia' => '',
    'creado_por' => '',
];
$errors = [];
$databaseError = '';
$entity = null;
$currentAssertion = null;
$sources = [];
$expedienteId = null;

if ($requestError === '') {
    try {
        $pdo = db();

        if ($isCorrection) {
            $currentStatement = $pdo->prepare(
                'SELECT id, expediente_id, tipo_entidad, entidad_id, atributo, valor,
                        texto_literal, estado_evidencia, vigencia, version,
                        afirmacion_previa_id, es_historico, creado_por
                 FROM afirmacion
                 WHERE id = :id AND es_historico = 0
                 LIMIT 1'
            );
            $currentStatement->execute(['id' => $correctionId]);
            $currentAssertion = $currentStatement->fetch();

            if ($currentAssertion === false) {
                http_response_code(404);
                $requestError = 'No se encontró una afirmación actual con ese identificador.';
                $currentAssertion = null;
            } elseif (!in_array($currentAssertion['tipo_entidad'], ['cargo', 'persona'], true)) {
                http_response_code(400);
                $requestError = 'Solo se pueden corregir afirmaciones de cargos o personas.';
                $currentAssertion = null;
            } else {
                $type = $currentAssertion['tipo_entidad'];
                $entityId = (int) $currentAssertion['entidad_id'];
                $entityStatement = $pdo->prepare(
                    $type === 'cargo'
                        ? 'SELECT id, codigo, titulo_original AS nombre, es_simulado
                           FROM cargo WHERE id = :id LIMIT 1'
                        : 'SELECT id, codigo, nombre_completo AS nombre, es_simulada
                           FROM persona WHERE id = :id LIMIT 1'
                );
                $entityStatement->execute(['id' => $entityId]);
                $entity = $entityStatement->fetch();
                if ($entity === false) {
                    http_response_code(404);
                    $requestError = 'No se encontró el registro asociado a la afirmación.';
                    $entity = null;
                    $currentAssertion = null;
                }
            }
        } else {
            $entityStatement = $pdo->prepare(
                $type === 'cargo'
                    ? 'SELECT id, codigo, titulo_original AS nombre, es_simulado
                       FROM cargo WHERE id = :id LIMIT 1'
                    : 'SELECT id, codigo, nombre_completo AS nombre, es_simulada
                       FROM persona WHERE id = :id LIMIT 1'
            );
            $entityStatement->execute(['id' => $entityId]);
            $entity = $entityStatement->fetch();
            if ($entity === false) {
                http_response_code(404);
                $requestError = 'No se encontró el registro solicitado.';
                $entity = null;
            }
        }

        if ($requestError === '') {
            $expedienteStatement = $pdo->prepare(
                'SELECT id FROM expediente ORDER BY id ASC LIMIT 1'
            );
            $expedienteStatement->execute();
            $expedienteId = $expedienteStatement->fetchColumn();
            if ($isCorrection) {
                $expedienteId = (int) $currentAssertion['expediente_id'];
            } elseif ($expedienteId === false) {
                http_response_code(409);
                $requestError = 'No hay un expediente registrado. Completa primero la ficha.';
            } else {
                $expedienteId = (int) $expedienteId;
            }
        }

        if ($requestError === '') {
            $sourceStatement = $pdo->prepare(
                'SELECT id, codigo, url, es_oficial_cliente, es_simulada,
                        fecha_dato, fecha_consulta
                 FROM fuente
                 ORDER BY codigo'
            );
            $sourceStatement->execute();
            $sources = $sourceStatement->fetchAll();

            if ($currentAssertion !== null) {
                $formValues = [
                    'atributo' => (string) $currentAssertion['atributo'],
                    'valor' => (string) $currentAssertion['valor'],
                    'texto_literal' => (string) ($currentAssertion['texto_literal'] ?? ''),
                    'fuente_id' => '',
                    'estado_evidencia' => (string) $currentAssertion['estado_evidencia'],
                    'creado_por' => '',
                ];
            }

            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                if (!$isCorrection) {
                    $formValues['atributo'] = is_string($_POST['atributo'] ?? null)
                        ? trim($_POST['atributo'])
                        : '';
                }
                foreach (['valor', 'texto_literal', 'creado_por'] as $field) {
                    $submitted = $_POST[$field] ?? '';
                    $formValues[$field] = is_string($submitted) ? trim($submitted) : '';
                }
                $rawSourceId = $_POST['fuente_id'] ?? '';
                $formValues['fuente_id'] = is_string($rawSourceId) ? $rawSourceId : '';
                $rawEvidenceState = $_POST['estado_evidencia'] ?? '';
                $formValues['estado_evidencia'] = is_string($rawEvidenceState)
                    ? $rawEvidenceState
                    : '';

                $sourceId = is_string($rawSourceId)
                    && preg_match('/^[1-9][0-9]*$/D', $rawSourceId) === 1
                    ? filter_var($rawSourceId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                    : false;
                $selectedSource = null;
                if ($sourceId !== false) {
                    $selectedSourceStatement = $pdo->prepare(
                        'SELECT id, codigo, url, es_oficial_cliente, es_simulada, fecha_dato
                         FROM fuente
                         WHERE id = :id
                         LIMIT 1'
                    );
                    $selectedSourceStatement->execute(['id' => $sourceId]);
                    $selectedSource = $selectedSourceStatement->fetch();
                }

                if ($selectedSource === false || $sourceId === false) {
                    $errors['fuente_id'] = 'No se puede guardar una afirmación sin fuente';
                    http_response_code(422);
                    $context = json_encode([
                        'tipo_entidad' => $type,
                        'entidad_id' => $entityId,
                        'afirmacion_id' => $isCorrection ? $correctionId : null,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    $logStatement = $pdo->prepare(
                        'INSERT INTO log_rechazo (tipo_rechazo, motivo, contexto)
                         VALUES (:tipo_rechazo, :motivo, :contexto)'
                    );
                    $logStatement->execute([
                        'tipo_rechazo' => 'fuente_obligatoria',
                        'motivo' => 'Intento de guardar una afirmación sin una fuente válida.',
                        'contexto' => $context,
                    ]);
                } else {
                    if ($type === 'persona' && (int) $selectedSource['es_simulada'] !== 1) {
                        $errors['fuente_id'] = 'Las afirmaciones de personas deben usar una fuente simulada.';
                    }
                    if (
                        $formValues['estado_evidencia'] === 'confirmado_cliente'
                        && (int) $selectedSource['es_oficial_cliente'] !== 1
                    ) {
                        $errors['estado_evidencia'] = '“Confirmado por el cliente” requiere una fuente oficial del cliente.';
                    }
                }

                if ($formValues['atributo'] === '') {
                    $errors['atributo'] = 'El atributo no puede estar vacío.';
                }
                if ($formValues['valor'] === '') {
                    $errors['valor'] = 'El valor no puede estar vacío.';
                }
                if (!isset($evidenceStates[$formValues['estado_evidencia']])) {
                    $errors['estado_evidencia'] = 'Selecciona un estado de evidencia válido.';
                }
                if ($formValues['creado_por'] === '') {
                    $errors['creado_por'] = 'Indica quién registra la afirmación.';
                }
                if ($errors !== []) {
                    http_response_code(422);
                }

                if ($errors === []) {
                    $fechaDato = $selectedSource['fecha_dato'];
                    $vigencia = 'vigencia_pendiente';
                    if ($fechaDato !== null) {
                        $fechaLimite = (new DateTimeImmutable('today'))->modify('-12 months');
                        $fechaDatoObjeto = new DateTimeImmutable($fechaDato);
                        if ($fechaDatoObjeto >= $fechaLimite) {
                            $vigencia = 'vigente';
                        }
                    }

                    try {
                        $pdo->beginTransaction();

                        if ($isCorrection) {
                            $lockedAssertionStatement = $pdo->prepare(
                                'SELECT id, expediente_id, tipo_entidad, entidad_id, atributo,
                                        version, es_historico
                                 FROM afirmacion
                                 WHERE id = :id
                                 FOR UPDATE'
                            );
                            $lockedAssertionStatement->execute(['id' => $correctionId]);
                            $lockedAssertion = $lockedAssertionStatement->fetch();
                            if (
                                $lockedAssertion === false
                                || (int) $lockedAssertion['es_historico'] !== 0
                                || $lockedAssertion['tipo_entidad'] !== $type
                                || (int) $lockedAssertion['entidad_id'] !== $entityId
                            ) {
                                throw new RuntimeException('La afirmación ya no es la versión actual y no se puede corregir.');
                            }

                            $newVersion = (int) $lockedAssertion['version'] + 1;
                            $insertStatement = $pdo->prepare(
                                'INSERT INTO afirmacion (
                                    expediente_id, fuente_id, tipo_entidad, entidad_id,
                                    atributo, valor, texto_literal, estado_evidencia,
                                    vigencia, version, es_historico,
                                    afirmacion_previa_id, creado_por
                                ) VALUES (
                                    :expediente_id, :fuente_id, :tipo_entidad, :entidad_id,
                                    :atributo, :valor, :texto_literal, :estado_evidencia,
                                    :vigencia, :version, 0, :afirmacion_previa_id, :creado_por
                                )'
                            );
                            $insertStatement->execute([
                                'expediente_id' => $lockedAssertion['expediente_id'],
                                'fuente_id' => $selectedSource['id'],
                                'tipo_entidad' => $lockedAssertion['tipo_entidad'],
                                'entidad_id' => $lockedAssertion['entidad_id'],
                                'atributo' => $lockedAssertion['atributo'],
                                'valor' => $formValues['valor'],
                                'texto_literal' => $formValues['texto_literal'] === ''
                                    ? null
                                    : $formValues['texto_literal'],
                                'estado_evidencia' => $formValues['estado_evidencia'],
                                'vigencia' => $vigencia,
                                'version' => $newVersion,
                                'afirmacion_previa_id' => $correctionId,
                                'creado_por' => $formValues['creado_por'],
                            ]);

                            $markHistoricalStatement = $pdo->prepare(
                                'UPDATE afirmacion
                                 SET es_historico = 1, vigencia = \'historico\'
                                 WHERE id = :id AND es_historico = 0'
                            );
                            $markHistoricalStatement->execute(['id' => $correctionId]);
                            if ($markHistoricalStatement->rowCount() !== 1) {
                                throw new RuntimeException('No se pudo marcar la versión anterior como histórica.');
                            }
                        } else {
                            $insertStatement = $pdo->prepare(
                                'INSERT INTO afirmacion (
                                    expediente_id, fuente_id, tipo_entidad, entidad_id,
                                    atributo, valor, texto_literal, estado_evidencia,
                                    vigencia, version, es_historico, afirmacion_previa_id,
                                    creado_por
                                ) VALUES (
                                    :expediente_id, :fuente_id, :tipo_entidad, :entidad_id,
                                    :atributo, :valor, :texto_literal, :estado_evidencia,
                                    :vigencia, 1, 0, NULL, :creado_por
                                )'
                            );
                            $insertStatement->execute([
                                'expediente_id' => $expedienteId,
                                'fuente_id' => $selectedSource['id'],
                                'tipo_entidad' => $type,
                                'entidad_id' => $entityId,
                                'atributo' => $formValues['atributo'],
                                'valor' => $formValues['valor'],
                                'texto_literal' => $formValues['texto_literal'] === ''
                                    ? null
                                    : $formValues['texto_literal'],
                                'estado_evidencia' => $formValues['estado_evidencia'],
                                'vigencia' => $vigencia,
                                'creado_por' => $formValues['creado_por'],
                            ]);
                        }

                        $pdo->commit();
                        header(
                            'Location: detalle.php?' . http_build_query([
                                'tipo' => $type,
                                'id' => $entityId,
                                'guardado' => '1',
                            ]),
                            true,
                            303
                        );
                        exit;
                    } catch (PDOException | RuntimeException $exception) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        error_log('Guardar afirmación: ' . $exception->getMessage());
                        http_response_code($exception instanceof PDOException ? 422 : 409);
                        $databaseError = 'No se guardó la afirmación: ' . $exception->getMessage();
                    }
                }
            }
        }
    } catch (PDOException | RuntimeException $exception) {
        error_log('Pantalla de afirmación: ' . $exception->getMessage());
        http_response_code(503);
        $databaseError = 'No se pudo acceder a los datos necesarios. Revisa la configuración y la conexión a MySQL.';
    }
}

$pageTitle = $isCorrection ? 'Corregir afirmación' : 'Registrar afirmación';
$formAction = $isCorrection
    ? 'afirmacion.php?' . http_build_query(['corregir' => $correctionId])
    : 'afirmacion.php?' . http_build_query(['tipo' => $type, 'id' => $entityId]);

render_header($pageTitle);
?>

<?php if ($requestError !== ''): ?>
    <div class="notice notice-error" role="alert"><?= h($requestError) ?></div>
<?php endif; ?>

<?php if ($databaseError !== ''): ?>
    <div class="notice notice-error" role="alert"><?= h($databaseError) ?></div>
<?php endif; ?>

<?php if ($requestError === '' && $entity !== null): ?>
    <p>
        Registro: <strong><?= h($entity['nombre']) ?></strong>
        (<?= h($entity['codigo']) ?>)
    </p>

    <?php if ($errors !== []): ?>
        <div class="notice notice-error" role="alert">
            <p>Revisa los campos indicados. No se guardaron los cambios.</p>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= h($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form class="assertion-form" method="post" action="<?= h($formAction) ?>">
        <section class="form-section" aria-labelledby="assertion-fields">
            <h2 id="assertion-fields">Datos de la afirmación</h2>
            <div class="form-grid">
                <div class="field field-wide">
                    <label for="atributo">Atributo</label>
                    <?php if ($isCorrection): ?>
                        <input id="atributo" type="text" value="<?= h($formValues['atributo']) ?>" readonly>
                    <?php else: ?>
                        <input id="atributo" name="atributo" type="text"
                               value="<?= h($formValues['atributo']) ?>"
                               aria-invalid="<?= isset($errors['atributo']) ? 'true' : 'false' ?>">
                    <?php endif; ?>
                    <?php if (isset($errors['atributo'])): ?>
                        <span class="field-error"><?= h($errors['atributo']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field field-wide">
                    <label for="valor">Valor</label>
                    <textarea id="valor" name="valor"
                              aria-invalid="<?= isset($errors['valor']) ? 'true' : 'false' ?>"><?= h($formValues['valor']) ?></textarea>
                    <?php if (isset($errors['valor'])): ?>
                        <span class="field-error"><?= h($errors['valor']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field field-wide">
                    <label for="texto_literal">Texto literal (opcional)</label>
                    <textarea id="texto_literal" name="texto_literal"><?= h($formValues['texto_literal']) ?></textarea>
                </div>

                <div class="field">
                    <label for="fuente_id">Fuente</label>
                    <select id="fuente_id" name="fuente_id"
                            aria-invalid="<?= isset($errors['fuente_id']) ? 'true' : 'false' ?>">
                        <option value="">Selecciona la fuente</option>
                        <?php foreach ($sources as $sourceOption): ?>
                            <?php $sourceCode = (string) $sourceOption['codigo']; ?>
                            <option value="<?= h((string) $sourceOption['id']) ?>"
                                <?= $formValues['fuente_id'] === (string) $sourceOption['id'] ? 'selected' : '' ?>>
                                <?= h($sourceCode) ?><?= str_starts_with($sourceCode, 'DEMO-') ? ' — Simulada' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['fuente_id'])): ?>
                        <span class="field-error"><?= h($errors['fuente_id']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="estado_evidencia">Estado de evidencia</label>
                    <select id="estado_evidencia" name="estado_evidencia"
                            aria-invalid="<?= isset($errors['estado_evidencia']) ? 'true' : 'false' ?>">
                        <option value="">Selecciona un estado</option>
                        <?php foreach ($evidenceStates as $value => $label): ?>
                            <option value="<?= h($value) ?>"
                                <?= $formValues['estado_evidencia'] === $value ? 'selected' : '' ?>>
                                <?= h($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['estado_evidencia'])): ?>
                        <span class="field-error"><?= h($errors['estado_evidencia']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="creado_por">Registrado por</label>
                    <input id="creado_por" name="creado_por" type="text"
                           value="<?= h($formValues['creado_por']) ?>"
                           aria-invalid="<?= isset($errors['creado_por']) ? 'true' : 'false' ?>">
                    <?php if (isset($errors['creado_por'])): ?>
                        <span class="field-error"><?= h($errors['creado_por']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <button class="button" type="submit">
            <?= $isCorrection ? 'Guardar corrección' : 'Registrar afirmación' ?>
        </button>
    </form>
<?php endif; ?>

<?php render_footer(); ?>
