<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/db.php';

$formValues = [
    'cliente_objetivo' => '',
    'pais' => '',
    'descripcion_oferta' => '',
    'objetivo' => '',
    'ruta_activa' => '',
    'hito_exito' => '',
    'profundidad' => '',
    'justificacion_profundidad' => '',
    'modo' => '',
    'justificacion_modo' => '',
    'formato_reporte' => '',
    'justificacion_reporte' => '',
];
$errors = [];
$successMessage = '';
$databaseError = '';
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

if ($isPost) {
    foreach (array_keys($formValues) as $field) {
        $submittedValue = $_POST[$field] ?? '';
        $formValues[$field] = is_string($submittedValue) ? trim($submittedValue) : '';
    }

    $requiredTextFields = [
        'cliente_objetivo' => 'Cliente',
        'pais' => 'País',
        'descripcion_oferta' => 'Oferta',
        'objetivo' => 'Objetivo',
        'hito_exito' => 'Hito de éxito',
        'justificacion_profundidad' => 'Justificación de profundidad',
        'justificacion_modo' => 'Justificación de modo',
        'formato_reporte' => 'Formato del reporte',
        'justificacion_reporte' => 'Justificación del formato del reporte',
    ];

    foreach ($requiredTextFields as $field => $label) {
        if ($formValues[$field] === '') {
            $errors[$field] = 'El campo ' . $label . ' no puede estar vacío.';
        }
    }

    if (!in_array($formValues['ruta_activa'], ['R00', 'R01'], true)) {
        $errors['ruta_activa'] = 'Selecciona una ruta activa válida.';
    }

    if (!in_array($formValues['profundidad'], ['estandar', 'ampliada'], true)) {
        $errors['profundidad'] = 'Selecciona una profundidad válida.';
    }

    if (!in_array($formValues['modo'], ['desde_cero', 'continuidad'], true)) {
        $errors['modo'] = 'Selecciona un modo válido.';
    }

    if ($errors !== []) {
        http_response_code(422);
    }
}

if (!$isPost || $errors === []) {
    try {
        $pdo = db();

        if ($isPost) {
            $existingStatement = $pdo->prepare(
                'SELECT id, organizacion_id FROM expediente ORDER BY id ASC LIMIT 1'
            );
            $existingStatement->execute();
            $existing = $existingStatement->fetch();

            if ($existing !== false) {
                $organizationId = (int) $existing['organizacion_id'];
            } else {
                $organizationStatement = $pdo->prepare(
                    'SELECT id FROM organizacion ORDER BY id ASC LIMIT 1'
                );
                $organizationStatement->execute();
                $organizationId = $organizationStatement->fetchColumn();

                if ($organizationId === false) {
                    http_response_code(409);
                    $databaseError = 'No hay una organización registrada. Importa primero los datos iniciales.';
                } else {
                    $organizationId = (int) $organizationId;
                }
            }

            if ($databaseError === '') {
                $editableFields = [
                    'cliente_objetivo',
                    'pais',
                    'descripcion_oferta',
                    'objetivo',
                    'ruta_activa',
                    'hito_exito',
                    'profundidad',
                    'justificacion_profundidad',
                    'modo',
                    'justificacion_modo',
                    'formato_reporte',
                    'justificacion_reporte',
                ];
                $values = ['organizacion_id' => $organizationId];
                foreach ($editableFields as $field) {
                    $values[$field] = $formValues[$field];
                }

                $parameters = $values;
                foreach ($values as $field => $value) {
                    $parameters['update_' . $field] = $value;
                }

                $saveStatement = $pdo->prepare(
                    'INSERT INTO expediente (
                        unico, organizacion_id, cliente_objetivo, pais, descripcion_oferta,
                        objetivo, ruta_activa, hito_exito, profundidad,
                        justificacion_profundidad, modo, justificacion_modo,
                        formato_reporte, justificacion_reporte
                    ) VALUES (
                        1, :organizacion_id, :cliente_objetivo, :pais, :descripcion_oferta,
                        :objetivo, :ruta_activa, :hito_exito, :profundidad,
                        :justificacion_profundidad, :modo, :justificacion_modo,
                        :formato_reporte, :justificacion_reporte
                    )
                    ON DUPLICATE KEY UPDATE
                        organizacion_id = :update_organizacion_id,
                        cliente_objetivo = :update_cliente_objetivo,
                        pais = :update_pais,
                        descripcion_oferta = :update_descripcion_oferta,
                        objetivo = :update_objetivo,
                        ruta_activa = :update_ruta_activa,
                        hito_exito = :update_hito_exito,
                        profundidad = :update_profundidad,
                        justificacion_profundidad = :update_justificacion_profundidad,
                        modo = :update_modo,
                        justificacion_modo = :update_justificacion_modo,
                        formato_reporte = :update_formato_reporte,
                        justificacion_reporte = :update_justificacion_reporte'
                );
                $saveStatement->execute($parameters);
                $successMessage = 'La ficha del expediente se guardó correctamente.';
            }
        } else {
            $loadStatement = $pdo->prepare(
                'SELECT cliente_objetivo, pais, descripcion_oferta, objetivo, ruta_activa,
                        hito_exito, profundidad, justificacion_profundidad, modo,
                        justificacion_modo, formato_reporte, justificacion_reporte
                 FROM expediente
                 ORDER BY id ASC
                 LIMIT 1'
            );
            $loadStatement->execute();
            $existing = $loadStatement->fetch();

            if ($existing !== false) {
                foreach (array_keys($formValues) as $field) {
                    $formValues[$field] = (string) $existing[$field];
                }
            }
        }
    } catch (RuntimeException $exception) {
        error_log('Ficha de expediente: ' . $exception->getMessage());
        http_response_code(503);
        $databaseError = 'No se pudo acceder a la base de datos. Revisa app/config.php y la conexión a MySQL.';
    }
}

render_header('Ficha del expediente');
?>

<?php if ($successMessage !== ''): ?>
    <div class="notice notice-success" role="status"><?= h($successMessage) ?></div>
<?php endif; ?>

<?php if ($databaseError !== ''): ?>
    <div class="notice notice-error" role="alert"><?= h($databaseError) ?></div>
<?php endif; ?>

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

<form method="post" action="ficha.php">
    <section class="form-section" aria-labelledby="expediente-heading">
        <h2 id="expediente-heading">Datos del expediente</h2>
        <div class="form-grid">
            <div class="field">
                <label for="cliente_objetivo">Cliente objetivo</label>
                <input id="cliente_objetivo" name="cliente_objetivo" type="text"
                       value="<?= h($formValues['cliente_objetivo']) ?>"
                       aria-invalid="<?= isset($errors['cliente_objetivo']) ? 'true' : 'false' ?>">
                <?php if (isset($errors['cliente_objetivo'])): ?>
                    <span class="field-error"><?= h($errors['cliente_objetivo']) ?></span>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="pais">País</label>
                <input id="pais" name="pais" type="text"
                       value="<?= h($formValues['pais']) ?>"
                       aria-invalid="<?= isset($errors['pais']) ? 'true' : 'false' ?>">
                <?php if (isset($errors['pais'])): ?>
                    <span class="field-error"><?= h($errors['pais']) ?></span>
                <?php endif; ?>
            </div>

            <div class="field field-wide">
                <label for="descripcion_oferta">Oferta del proveedor</label>
                <textarea id="descripcion_oferta" name="descripcion_oferta"
                          aria-invalid="<?= isset($errors['descripcion_oferta']) ? 'true' : 'false' ?>"><?= h($formValues['descripcion_oferta']) ?></textarea>
                <?php if (isset($errors['descripcion_oferta'])): ?>
                    <span class="field-error"><?= h($errors['descripcion_oferta']) ?></span>
                <?php endif; ?>
            </div>

            <div class="field field-wide">
                <label for="objetivo">Objetivo</label>
                <textarea id="objetivo" name="objetivo"
                          aria-invalid="<?= isset($errors['objetivo']) ? 'true' : 'false' ?>"><?= h($formValues['objetivo']) ?></textarea>
                <?php if (isset($errors['objetivo'])): ?>
                    <span class="field-error"><?= h($errors['objetivo']) ?></span>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="ruta_activa">Ruta activa</label>
                <select id="ruta_activa" name="ruta_activa"
                        aria-invalid="<?= isset($errors['ruta_activa']) ? 'true' : 'false' ?>">
                    <option value="">Selecciona una ruta</option>
                    <option value="R00" <?= $formValues['ruta_activa'] === 'R00' ? 'selected' : '' ?>>R00</option>
                    <option value="R01" <?= $formValues['ruta_activa'] === 'R01' ? 'selected' : '' ?>>R01</option>
                </select>
                <?php if (isset($errors['ruta_activa'])): ?>
                    <span class="field-error"><?= h($errors['ruta_activa']) ?></span>
                <?php endif; ?>
            </div>

            <div class="field field-wide">
                <label for="hito_exito">Hito de éxito</label>
                <textarea id="hito_exito" name="hito_exito"
                          aria-invalid="<?= isset($errors['hito_exito']) ? 'true' : 'false' ?>"><?= h($formValues['hito_exito']) ?></textarea>
                <?php if (isset($errors['hito_exito'])): ?>
                    <span class="field-error"><?= h($errors['hito_exito']) ?></span>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="form-section" aria-labelledby="decisiones-heading">
        <h2 id="decisiones-heading">Decisiones del expediente</h2>
        <div class="form-grid">
            <div class="field">
                <label for="profundidad">Profundidad</label>
                <select id="profundidad" name="profundidad"
                        aria-invalid="<?= isset($errors['profundidad']) ? 'true' : 'false' ?>">
                    <option value="">Selecciona la profundidad</option>
                    <option value="estandar" <?= $formValues['profundidad'] === 'estandar' ? 'selected' : '' ?>>Estándar</option>
                    <option value="ampliada" <?= $formValues['profundidad'] === 'ampliada' ? 'selected' : '' ?>>Ampliada</option>
                </select>
                <?php if (isset($errors['profundidad'])): ?>
                    <span class="field-error"><?= h($errors['profundidad']) ?></span>
                <?php endif; ?>
            </div>

            <div class="field field-wide">
                <label for="justificacion_profundidad">Justificación de profundidad</label>
                <textarea id="justificacion_profundidad" name="justificacion_profundidad"
                          aria-invalid="<?= isset($errors['justificacion_profundidad']) ? 'true' : 'false' ?>"><?= h($formValues['justificacion_profundidad']) ?></textarea>
                <?php if (isset($errors['justificacion_profundidad'])): ?>
                    <span class="field-error"><?= h($errors['justificacion_profundidad']) ?></span>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="modo">Modo</label>
                <select id="modo" name="modo"
                        aria-invalid="<?= isset($errors['modo']) ? 'true' : 'false' ?>">
                    <option value="">Selecciona el modo</option>
                    <option value="desde_cero" <?= $formValues['modo'] === 'desde_cero' ? 'selected' : '' ?>>Desde cero</option>
                    <option value="continuidad" <?= $formValues['modo'] === 'continuidad' ? 'selected' : '' ?>>Continuidad</option>
                </select>
                <?php if (isset($errors['modo'])): ?>
                    <span class="field-error"><?= h($errors['modo']) ?></span>
                <?php endif; ?>
            </div>

            <div class="field field-wide">
                <label for="justificacion_modo">Justificación de modo</label>
                <textarea id="justificacion_modo" name="justificacion_modo"
                          aria-invalid="<?= isset($errors['justificacion_modo']) ? 'true' : 'false' ?>"><?= h($formValues['justificacion_modo']) ?></textarea>
                <?php if (isset($errors['justificacion_modo'])): ?>
                    <span class="field-error"><?= h($errors['justificacion_modo']) ?></span>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="formato_reporte">Formato de reporte</label>
                <input id="formato_reporte" name="formato_reporte" type="text"
                       value="<?= h($formValues['formato_reporte']) ?>"
                       aria-invalid="<?= isset($errors['formato_reporte']) ? 'true' : 'false' ?>">
                <?php if (isset($errors['formato_reporte'])): ?>
                    <span class="field-error"><?= h($errors['formato_reporte']) ?></span>
                <?php endif; ?>
            </div>

            <div class="field field-wide">
                <label for="justificacion_reporte">Justificación del formato de reporte</label>
                <textarea id="justificacion_reporte" name="justificacion_reporte"
                          aria-invalid="<?= isset($errors['justificacion_reporte']) ? 'true' : 'false' ?>"><?= h($formValues['justificacion_reporte']) ?></textarea>
                <?php if (isset($errors['justificacion_reporte'])): ?>
                    <span class="field-error"><?= h($errors['justificacion_reporte']) ?></span>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <button class="button" type="submit">Guardar ficha</button>
</form>

<?php render_footer(); ?>
