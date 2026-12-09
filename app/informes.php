<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/db.php';

$databaseError = '';
$reports = [];

try {
    $statement = db()->prepare(
        'SELECT creado_en, total_vacios, origen, resumen
         FROM informe
         ORDER BY creado_en DESC, id DESC'
    );
    $statement->execute();
    $reports = $statement->fetchAll();
} catch (Throwable $exception) {
    error_log('Lista de informes: ' . $exception->getMessage());
    http_response_code(503);
    $databaseError = 'No se pudieron cargar los informes. Revisa la conexión a la base de datos.';
}

render_header('Informes');
?>

<?php if ($databaseError !== ''): ?>
    <div class="notice notice-error" role="alert"><?= h($databaseError) ?></div>
<?php elseif ($reports === []): ?>
    <p class="empty-state">Todavía no hay informes guardados.</p>
<?php else: ?>
    <div class="table-scroll">
        <table class="directory-table">
            <thead>
            <tr>
                <th scope="col">Fecha</th>
                <th scope="col">Total de vacíos</th>
                <th scope="col">Origen</th>
                <th scope="col">Resumen</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($reports as $report): ?>
                <tr>
                    <td><time datetime="<?= h($report['creado_en']) ?>"><?= h($report['creado_en']) ?></time></td>
                    <td><?= (int) $report['total_vacios'] ?></td>
                    <td><?= h($report['origen']) ?></td>
                    <td><?= h($report['resumen']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php render_footer(); ?>
