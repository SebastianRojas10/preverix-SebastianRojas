<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/validador_plan.php';
require_once __DIR__ . '/inc/auditor.php';

$json = '';
$errors = [];
$validatedPlan = null;
$databaseError = '';
$successMessage = '';
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';

if ($requestMethod === 'POST') {
    $submittedJson = $_POST['plan_json'] ?? '';
    $json = is_string($submittedJson) ? $submittedJson : '';

    try {
        $pdo = db();
        $validation = validar_plan($pdo, $json);
        $errors = $validation['errores'];

        if ($validation['ok']) {
            $validatedPlan = $validation['plan'];

            if ($action === 'accept') {
                $expedienteStatement = $pdo->prepare(
                    'SELECT id FROM expediente ORDER BY id ASC LIMIT 1'
                );
                $expedienteStatement->execute();
                $expedienteId = $expedienteStatement->fetchColumn();
                if ($expedienteId === false) {
                    throw new RuntimeException('No hay un expediente registrado para asociar el plan.');
                }

                $cargoLookup = $pdo->prepare('SELECT id FROM cargo WHERE codigo = :codigo LIMIT 1');
                $afirmacionLookup = $pdo->prepare(
                    'SELECT id FROM afirmacion WHERE codigo = :codigo AND es_historico = 0 LIMIT 1'
                );
                $planInsert = $pdo->prepare(
                    'INSERT INTO plan_r01 (expediente_id, es_parcial, causa_parcial)
                     VALUES (:expediente_id, 0, NULL)'
                );
                $actionInsert = $pdo->prepare(
                    "INSERT INTO accion (
                        expediente_id, plan_id, orden, hito, paso, cargo_o_canal,
                        pertinencia, confianza, afirmaciones_citadas, es_verificacion,
                        simulado, cargo_id, afirmacion_id, estado
                    ) VALUES (
                        :expediente_id, :plan_id, :orden, :hito, :paso, :cargo_o_canal,
                        :pertinencia, :confianza, :afirmaciones_citadas, :es_verificacion,
                        :simulado, :cargo_id, :afirmacion_id, 'pendiente'
                    )"
                );

                $pdo->beginTransaction();
                try {
                    $planInsert->execute(['expediente_id' => (int) $expedienteId]);
                    $planId = (int) $pdo->lastInsertId();

                    foreach ($validatedPlan['plan_r01'] as $step) {
                        $cargoId = null;
                        if (preg_match('/^[A-Z][A-Z0-9]*(?:[-_][A-Z0-9]+)+$/iD', $step['cargo_o_canal']) === 1) {
                            $cargoLookup->execute(['codigo' => $step['cargo_o_canal']]);
                            $foundCargoId = $cargoLookup->fetchColumn();
                            if ($foundCargoId === false) {
                                throw new RuntimeException('El cargo dejó de existir durante la aceptación del plan.');
                            }
                            $cargoId = (int) $foundCargoId;
                        }

                        $firstCitation = $step['afirmaciones_citadas'][0];
                        $afirmacionLookup->execute(['codigo' => $firstCitation]);
                        $foundAssertionId = $afirmacionLookup->fetchColumn();
                        if ($foundAssertionId === false) {
                            throw new RuntimeException(
                                'La afirmación dejó de estar vigente durante la aceptación del plan.'
                            );
                        }

                        $actionInsert->execute([
                            'expediente_id' => (int) $expedienteId,
                            'plan_id' => $planId,
                            'orden' => $step['paso'],
                            'hito' => $step['hito'],
                            'paso' => $step['accion'],
                            'cargo_o_canal' => $step['cargo_o_canal'],
                            'pertinencia' => $step['pertinencia'],
                            'confianza' => $step['confianza'],
                            'afirmaciones_citadas' => implode(',', $step['afirmaciones_citadas']),
                            'es_verificacion' => (int) $step['es_verificacion'],
                            'simulado' => (int) $step['simulado'],
                            'cargo_id' => $cargoId,
                            'afirmacion_id' => (int) $foundAssertionId,
                        ]);
                    }

                    $pdo->commit();
                    $successMessage = 'El plan R01 se aceptó y guardó correctamente.';
                } catch (Throwable $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $exception;
                }
            }
        }
    } catch (Throwable $exception) {
        error_log('Importación del plan R01: ' . $exception->getMessage());
        http_response_code(503);
        $databaseError = 'No se pudo validar o guardar el plan. Revisa la conexión y el esquema de la base de datos.';
        $validatedPlan = null;
    }
}

render_header('Importar plan R01');
?>

<?php if ($successMessage !== ''): ?>
    <div class="notice notice-success" role="status"><?= h($successMessage) ?></div>
<?php endif; ?>

<?php if ($databaseError !== ''): ?>
    <div class="notice notice-error" role="alert"><?= h($databaseError) ?></div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="notice notice-error" role="alert">
        <p>El plan contiene errores y no se guardó.</p>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= h($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="importar_plan.php">
    <div class="field">
        <label for="plan_json">JSON del plan R01</label>
        <textarea id="plan_json" name="plan_json" rows="18" required><?= h($json) ?></textarea>
    </div>
    <button class="button" type="submit" name="action" value="validate">Validar</button>
</form>

<?php if ($validatedPlan !== null): ?>
    <section class="detail-section" aria-labelledby="validated-plan-heading">
        <h2 id="validated-plan-heading">Plan validado</h2>
        <div class="table-scroll">
            <table class="directory-table">
                <thead>
                <tr>
                    <th>Paso</th>
                    <th>Hito</th>
                    <th>Acción</th>
                    <th>Cargo o canal</th>
                    <th>Pertinencia</th>
                    <th>Confianza</th>
                    <th>Citas</th>
                    <th>Verificación</th>
                    <th>Simulación</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($validatedPlan['plan_r01'] as $step): ?>
                    <tr>
                        <td><?= (int) $step['paso'] ?></td>
                        <td><?= h($step['hito']) ?></td>
                        <td><?= h($step['accion']) ?></td>
                        <td><?= h($step['cargo_o_canal']) ?></td>
                        <td><?= h($step['pertinencia']) ?></td>
                        <td><?= h($step['confianza']) ?></td>
                        <td><?= h(implode(', ', $step['afirmaciones_citadas'])) ?></td>
                        <td><?= $step['es_verificacion'] ? 'Sí' : 'No' ?></td>
                        <td><?= $step['simulado'] ? '<span class="simulated-badge">Simulado</span>' : 'No' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h3>Vacíos que limitan el plan</h3>
        <?php if ($validatedPlan['vacios_que_limitan_el_plan'] === []): ?>
            <p class="empty-state">No se informaron vacíos.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($validatedPlan['vacios_que_limitan_el_plan'] as $void): ?>
                    <li><?= h(is_string($void) ? $void : (json_encode($void, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '')) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <p><strong>Advertencia:</strong> <?= h($validatedPlan['advertencia']) ?></p>
        <form method="post" action="importar_plan.php">
            <input type="hidden" name="plan_json" value="<?= h($json) ?>">
            <button class="button" type="submit" name="action" value="accept">Aceptar plan</button>
        </form>
    </section>
<?php endif; ?>

<?php render_footer(); ?>
