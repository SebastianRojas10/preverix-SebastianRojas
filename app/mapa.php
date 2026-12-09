<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/auditor.php';

$databaseError = '';
$resultado = null;
$selectedCell = null;
$family = $_GET['familia'] ?? null;
$level = $_GET['nivel'] ?? null;

if (
    is_string($family)
    && is_string($level)
    && in_array($family, AUDITOR_FAMILIAS, true)
    && in_array($level, AUDITOR_NIVELES, true)
) {
    foreach (AUDITOR_FAMILIAS as $rowFamily) {
        foreach (AUDITOR_NIVELES as $columnLevel) {
            if ($rowFamily === $family && $columnLevel === $level) {
                $selectedCell = ['familia' => $family, 'nivel' => $level];
            }
        }
    }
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

try {
    $resultado = auditar(db());
    if ($selectedCell !== null) {
        foreach ($resultado['celdas'] as $cell) {
            if ($cell['familia'] === $family && $cell['nivel'] === $level) {
                $selectedCell = $cell;
                break;
            }
        }
    }
} catch (Throwable $exception) {
    error_log('Mapa de cobertura: ' . $exception->getMessage());
    http_response_code(503);
    $databaseError = 'No se pudo cargar el mapa. Revisa la conexión y la matriz del expediente.';
}

render_header('Mapa de cobertura');
?>

<?php if ($databaseError !== ''): ?>
    <div class="notice notice-error" role="alert"><?= h($databaseError) ?></div>
<?php elseif ($resultado !== null): ?>
    <div class="matrix-scroll">
        <table class="coverage-matrix">
            <thead>
            <tr>
                <th scope="col">Familia / nivel</th>
                <?php foreach (AUDITOR_NIVELES as $columnLevel): ?>
                    <th scope="col"><?= h($levelLabels[$columnLevel]) ?></th>
                <?php endforeach; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach (AUDITOR_FAMILIAS as $rowFamily): ?>
                <tr>
                    <th scope="row"><?= h($familyLabels[$rowFamily]) ?></th>
                    <?php foreach (AUDITOR_NIVELES as $columnLevel): ?>
                        <?php
                        $cell = null;
                        foreach ($resultado['celdas'] as $candidate) {
                            if ($candidate['familia'] === $rowFamily && $candidate['nivel'] === $columnLevel) {
                                $cell = $candidate;
                                break;
                            }
                        }
                        if ($cell === null) {
                            throw new RuntimeException('Falta una celda al renderizar el mapa.');
                        }
                        ?>
                        <td>
                            <a class="matrix-cell state-<?= h($cell['estado']) ?>"
                               href="mapa.php?<?= h(http_build_query(['familia' => $rowFamily, 'nivel' => $columnLevel])) ?>#cargos">
                                <strong><?= h($stateLabels[$cell['estado']] ?? $cell['estado']) ?></strong>
                                <span><?= (int) $cell['total_cargos'] ?> cargos</span>
                                <span><?= (int) $cell['total_afirmaciones'] ?> afirmaciones</span>
                            </a>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <ul class="matrix-legend" aria-label="Leyenda de estados">
        <?php foreach ($stateLabels as $state => $label): ?>
            <li><span class="legend-swatch state-<?= h($state) ?>" aria-hidden="true"></span><?= h($label) ?></li>
        <?php endforeach; ?>
    </ul>

    <?php if ($selectedCell !== null): ?>
        <section class="directory-section" id="cargos" aria-labelledby="cell-cargos-heading">
            <h2 id="cell-cargos-heading">
                Cargos: <?= h($familyLabels[$selectedCell['familia']]) ?> — <?= h($levelLabels[$selectedCell['nivel']]) ?>
            </h2>
            <?php if ($selectedCell['cargos'] === []): ?>
                <p class="empty-state">No hay cargos registrados en esta celda.</p>
            <?php else: ?>
                <ul class="cell-job-list">
                    <?php foreach ($selectedCell['cargos'] as $cargo): ?>
                        <li>
                            <a href="detalle.php?<?= h(http_build_query(['tipo' => 'cargo', 'id' => $cargo['id']])) ?>">
                                <?= h($cargo['titulo_original']) ?>
                            </a>
                            <?php if ($cargo['es_simulado']): ?>
                                <span class="simulated-badge">Simulado</span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endif; ?>
<?php endif; ?>

<?php render_footer(); ?>
