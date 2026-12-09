<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/auditor.php';

$simular = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
    && ($_POST['simular_cobertura'] ?? '') === '1';
$databaseError = '';
$resultado = null;

try {
    $resultado = auditar(db(), $simular);
} catch (Throwable $exception) {
    error_log('Auditor de vacíos: ' . $exception->getMessage());
    http_response_code(503);
    $databaseError = 'No se pudo ejecutar el auditor. Revisa la conexión y la matriz del expediente.';
}

render_header('Auditor de vacíos');
?>

<?php if ($databaseError !== ''): ?>
    <div class="notice notice-error" role="alert"><?= h($databaseError) ?></div>
<?php elseif ($resultado !== null): ?>
    <?php if ($resultado['simulacion']): ?>
        <div class="notice notice-simulation" role="status">Simulación: no se modificó la base</div>
    <?php endif; ?>

    <?php if ($resultado['vacios'] === []): ?>
        <p class="empty-state" role="status"><?= h($resultado['mensaje_cierre']) ?></p>
    <?php else: ?>
        <section class="directory-section" aria-labelledby="vacios-heading">
            <h2 id="vacios-heading">Vacíos detectados (<?= count($resultado['vacios']) ?>)</h2>
            <div class="void-list">
                <?php foreach ($resultado['vacios'] as $vacio): ?>
                    <article class="void-card state-<?= h($vacio['estado']) ?>">
                        <h3><?= h($vacio['familia']) ?> — <?= h($vacio['nivel']) ?></h3>
                        <p><strong>Estado:</strong> <?= h($vacio['estado']) ?></p>
                        <p><strong>Motivo:</strong> <?= h($vacio['motivo']) ?></p>
                        <p><strong>Tarea correctiva:</strong> <?= h($vacio['tarea']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <form method="post" action="auditor.php">
        <input type="hidden" name="simular_cobertura" value="1">
        <button class="button" type="submit">Simular cobertura completa</button>
    </form>
<?php endif; ?>

<?php render_footer(); ?>
