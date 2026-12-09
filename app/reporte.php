<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/auditor.php';
require_once __DIR__ . '/inc/validador_plan.php';

$databaseError = '';
$expediente = null;
$audit = null;
$acceptedPlan = null;
$planActions = [];

try {
    $pdo = db();
    $expedienteStatement = $pdo->prepare(
        'SELECT e.cliente_objetivo, e.pais, e.descripcion_oferta, e.objetivo,
                e.ruta_activa, e.hito_exito, o.razon_social, o.nombre_comercial,
                o.dominio_oficial
         FROM expediente e
         INNER JOIN organizacion o ON o.id = e.organizacion_id
         ORDER BY e.id ASC
         LIMIT 1'
    );
    $expedienteStatement->execute();
    $expediente = $expedienteStatement->fetch();
    $audit = auditar($pdo);

    $planStatement = $pdo->prepare(
        "SELECT p.id
         FROM plan_r01 p
         WHERE p.expediente_id = (SELECT id FROM expediente ORDER BY id ASC LIMIT 1)
           AND EXISTS (
               SELECT 1 FROM accion a
               WHERE a.plan_id = p.id AND a.afirmaciones_citadas IS NOT NULL
           )
         ORDER BY p.id DESC
         LIMIT 1"
    );
    $planStatement->execute();
    $planId = $planStatement->fetchColumn();

    if ($planId !== false) {
        $acceptedPlan = ['id' => (int) $planId];
        $actionsStatement = $pdo->prepare(
            'SELECT orden, hito, paso, cargo_o_canal, pertinencia, confianza,
                    afirmaciones_citadas, es_verificacion, simulado
             FROM accion
             WHERE plan_id = :plan_id
             ORDER BY orden, id'
        );
        $actionsStatement->execute(['plan_id' => (int) $planId]);
        $planActions = $actionsStatement->fetchAll();
    }
} catch (Throwable $exception) {
    error_log('Reporte R01: ' . $exception->getMessage());
    http_response_code(503);
    $databaseError = 'No se pudo cargar el reporte R01. Revisa la conexión y los datos de la matriz.';
}

$familyLabels = [
    'compras_bienes' => 'Compras de bienes',
    'materiales_almacenes' => 'Materiales y almacenes',
    'usuario_tecnico' => 'Usuario técnico',
];
$levelLabels = [
    'gerencia' => 'Gerencia',
    'jefatura' => 'Jefatura',
    'profesional' => 'Profesional',
];
$stateLabels = [
    'no_aplica' => 'No aplica',
    'sin_evidencia' => 'Sin evidencia',
    'solo_sugerida' => 'Solo sugerida',
    'evidencia_parcial' => 'Evidencia parcial',
    'con_evidencia_cliente' => 'Con evidencia del cliente',
];

render_header('Reporte R01');
?>

<?php if ($databaseError !== ''): ?>
    <div class="notice notice-error" role="alert"><?= h($databaseError) ?></div>
<?php else: ?>
    <button class="button print-button" type="button" onclick="window.print()">Imprimir / Guardar como PDF</button>

    <section class="detail-section" aria-labelledby="report-dossier-heading">
        <h2 id="report-dossier-heading">Ficha del expediente</h2>
        <?php if ($expediente === false): ?>
            <p class="empty-state">No hay un expediente registrado.</p>
        <?php else: ?>
            <dl class="detail-grid">
                <div><dt>Organización</dt><dd><?= h((string) $expediente['razon_social']) ?></dd></div>
                <div><dt>Cliente objetivo</dt><dd><?= h((string) $expediente['cliente_objetivo']) ?></dd></div>
                <div><dt>País</dt><dd><?= h((string) $expediente['pais']) ?></dd></div>
                <div><dt>Dominio oficial</dt><dd><?= h((string) $expediente['dominio_oficial']) ?></dd></div>
                <div class="detail-wide"><dt>Oferta</dt><dd><?= h((string) $expediente['descripcion_oferta']) ?></dd></div>
                <div class="detail-wide"><dt>Objetivo</dt><dd><?= h((string) $expediente['objetivo']) ?></dd></div>
                <div><dt>Ruta activa</dt><dd><?= h((string) $expediente['ruta_activa']) ?></dd></div>
                <div class="detail-wide"><dt>Hito de éxito</dt><dd><?= h((string) $expediente['hito_exito']) ?></dd></div>
            </dl>
        <?php endif; ?>
    </section>

    <?php if ($audit !== null): ?>
        <section class="detail-section" aria-labelledby="report-map-heading">
            <h2 id="report-map-heading">Mapa de cobertura 3 × 3</h2>
            <div class="matrix-scroll">
                <table class="coverage-matrix">
                    <thead>
                    <tr>
                        <th>Familia / nivel</th>
                        <?php foreach (AUDITOR_NIVELES as $level): ?>
                            <th><?= h($levelLabels[$level]) ?></th>
                        <?php endforeach; ?>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach (AUDITOR_FAMILIAS as $family): ?>
                        <tr>
                            <th><?= h($familyLabels[$family]) ?></th>
                            <?php foreach (AUDITOR_NIVELES as $level): ?>
                                <?php
                                $cell = null;
                                foreach ($audit['celdas'] as $candidate) {
                                    if ($candidate['familia'] === $family && $candidate['nivel'] === $level) {
                                        $cell = $candidate;
                                        break;
                                    }
                                }
                                if ($cell === null) {
                                    throw new RuntimeException('Falta una celda al generar el reporte.');
                                }
                                ?>
                                <td class="state-<?= h($cell['estado']) ?>">
                                    <strong><?= h($stateLabels[$cell['estado']] ?? $cell['estado']) ?></strong><br>
                                    <?= (int) $cell['total_cargos'] ?> cargos ·
                                    <?= (int) $cell['total_afirmaciones'] ?> afirmaciones
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="detail-section" aria-labelledby="report-voids-heading">
            <h2 id="report-voids-heading">Vacíos</h2>
            <?php if ($audit['vacios'] === []): ?>
                <p><?= h($audit['mensaje_cierre'] ?? '') ?></p>
            <?php else: ?>
                <ul>
                    <?php foreach ($audit['vacios'] as $void): ?>
                        <li>
                            <strong><?= h($familyLabels[$void['familia']] ?? $void['familia']) ?> —
                                <?= h($levelLabels[$void['nivel']] ?? $void['nivel']) ?>:</strong>
                            <?= h($void['motivo']) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <section class="detail-section" aria-labelledby="report-plan-heading">
        <h2 id="report-plan-heading">Plan R01 aceptado más reciente</h2>
        <?php if ($acceptedPlan === null): ?>
            <p class="empty-state">Todavía no hay un plan R01 aceptado mediante la importación validada.</p>
        <?php else: ?>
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
                    <?php foreach ($planActions as $step): ?>
                        <tr>
                            <td><?= (int) $step['orden'] ?></td>
                            <td><?= h($step['hito']) ?></td>
                            <td><?= h($step['paso']) ?></td>
                            <td><?= h((string) $step['cargo_o_canal']) ?></td>
                            <td><?= h((string) $step['pertinencia']) ?></td>
                            <td><?= h((string) $step['confianza']) ?></td>
                            <td><?= h(str_replace(',', ', ', (string) $step['afirmaciones_citadas'])) ?></td>
                            <td><?= (int) $step['es_verificacion'] === 1 ? 'Sí' : 'No' ?></td>
                            <td><?= (int) $step['simulado'] === 1 ? '<span class="simulated-badge">Simulado</span>' : 'No' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p><strong>Advertencia:</strong> <?= h(PLAN_R01_ADVERTENCIA) ?></p>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php render_footer(); ?>
