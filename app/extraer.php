<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/extractor.php';
require_once __DIR__ . '/inc/verificador.php';

$sources = [];
$selectedSourceId = '';
$sourceText = '';
$summary = null;
$errorMessage = '';

try {
    $pdo = db();
    $sourceStatement = $pdo->query(
        'SELECT id, codigo, url FROM fuente ORDER BY codigo'
    );
    $sources = $sourceStatement->fetchAll();
} catch (RuntimeException $exception) {
    error_log('Extraer afirmaciones, consulta de fuentes: ' . $exception->getMessage());
    http_response_code(503);
    $errorMessage = 'No se pudieron cargar las fuentes. Revisa la conexión y la configuración de la base de datos.';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $errorMessage === '') {
    $rawSourceId = $_POST['fuente_id'] ?? '';
    $selectedSourceId = is_string($rawSourceId) ? $rawSourceId : '';
    $rawSourceText = $_POST['texto_fuente'] ?? '';
    $sourceText = is_string($rawSourceText) ? $rawSourceText : '';

    $sourceId = preg_match('/^[1-9][0-9]*$/D', $selectedSourceId) === 1
        ? filter_var($selectedSourceId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;
    $sourceIds = array_map(
        static fn (array $source): int => (int) $source['id'],
        $sources
    );
    $selectedSourceExists = $sourceId !== false
        && in_array((int) $sourceId, $sourceIds, true);

    if (!$selectedSourceExists) {
        http_response_code(400);
        $errorMessage = 'Selecciona una fuente registrada válida.';
    } elseif (trim($sourceText) === '') {
        http_response_code(400);
        $errorMessage = 'Pega el texto de la fuente antes de extraer afirmaciones.';
    } else {
        try {
            $validatedResponse = null;
            $lastInvalidResponse = '';
            $lastSchemaError = '';
            $promptFilename = '';
            for ($attempt = 0; $attempt < 2; $attempt++) {
                $extraction = extractor_run($sourceText);
                $lastInvalidResponse = $extraction['text'];
                $promptFilename = $extraction['prompt_file'];
                try {
                    $validatedResponse = vr1_esquema($lastInvalidResponse);
                    break;
                } catch (UnexpectedValueException $exception) {
                    $lastSchemaError = $exception->getMessage();
                }
            }

            if ($validatedResponse === null) {
                $summary = verificador_registrar_respuesta_invalida(
                    $pdo,
                    (int) $sourceId,
                    $lastInvalidResponse,
                    'La respuesta incumplió el esquema después de un reintento: ' . $lastSchemaError
                );
            } else {
                $summary = verificador_procesar(
                    $pdo,
                    (int) $sourceId,
                    $sourceText,
                    $validatedResponse,
                    $promptFilename
                );
            }
        } catch (RuntimeException $exception) {
            error_log('Extraer afirmaciones: ' . $exception->getMessage());
            http_response_code(502);
            $errorMessage = $exception->getMessage();
        }
    }
}

render_header('Extraer afirmaciones');
?>

<?php if ($errorMessage !== ''): ?>
    <div class="notice notice-error" role="alert"><?= h($errorMessage) ?></div>
<?php endif; ?>

<form class="assertion-form" method="post" action="extraer.php">
    <section class="form-section">
        <div class="field">
            <label for="fuente_id">Fuente registrada</label>
            <select id="fuente_id" name="fuente_id" required>
                <option value="">Selecciona una fuente</option>
                <?php foreach ($sources as $source): ?>
                    <?php $sourceId = (string) $source['id']; ?>
                    <option value="<?= h($sourceId) ?>" <?= $selectedSourceId === $sourceId ? 'selected' : '' ?>>
                        <?= h($source['codigo'] . ' — ' . $source['url']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="texto_fuente">Texto de la fuente</label>
            <textarea id="texto_fuente" name="texto_fuente" rows="12" required><?= h($sourceText) ?></textarea>
        </div>
    </section>
    <button class="button" type="submit">Extraer</button>
</form>

<?php if ($summary !== null): ?>
    <section class="directory-section" aria-labelledby="resumen-heading">
        <h2 id="resumen-heading">Resumen</h2>
        <?php if ($summary['respuesta_invalida'] ?? false): ?>
            <div class="notice notice-error" role="alert">
                La respuesta incumplió el esquema en dos intentos; no se guardaron afirmaciones.
            </div>
        <?php endif; ?>
        <ul>
            <li>Propuestas del modelo: <?= $summary['propuestas'] === null ? 'no determinable' : h((string) $summary['propuestas']) ?></li>
            <li>Aceptadas: <?= h((string) count($summary['aceptadas'])) ?></li>
            <li>Descartadas: <?= h((string) count($summary['descartadas'])) ?></li>
        </ul>
    </section>

    <section class="directory-section" aria-labelledby="aceptadas-heading">
        <h2 id="aceptadas-heading">Aceptadas</h2>
        <?php if ($summary['aceptadas'] === []): ?>
            <p class="empty-state">No se aceptaron afirmaciones.</p>
        <?php else: ?>
            <div class="table-scroll">
                <table class="directory-table">
                    <thead>
                    <tr>
                        <th scope="col">Sujeto</th>
                        <th scope="col">Atributo</th>
                        <th scope="col">Valor</th>
                        <th scope="col">Estado</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($summary['aceptadas'] as $assertion): ?>
                        <tr>
                            <td><?= h($assertion['sujeto']) ?></td>
                            <td><?= h($assertion['atributo']) ?></td>
                            <td><?= h($assertion['valor']) ?></td>
                            <td><?= h($assertion['estado_evidencia']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="directory-section" aria-labelledby="descartadas-heading">
        <h2 id="descartadas-heading">Descartadas</h2>
        <?php if ($summary['descartadas'] === []): ?>
            <p class="empty-state">No se descartaron afirmaciones.</p>
        <?php else: ?>
            <div class="table-scroll">
                <table class="directory-table">
                    <thead>
                    <tr>
                        <th scope="col">Sujeto</th>
                        <th scope="col">Atributo</th>
                        <th scope="col">Valor</th>
                        <th scope="col">Regla</th>
                        <th scope="col">Motivo</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($summary['descartadas'] as $assertion): ?>
                        <tr>
                            <td><?= h($assertion['sujeto']) ?></td>
                            <td><?= h($assertion['atributo']) ?></td>
                            <td><?= h($assertion['valor']) ?></td>
                            <td><?= h($assertion['regla']) ?></td>
                            <td><?= h($assertion['motivo']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($summary['instrucciones_detectadas'] !== []): ?>
        <section class="directory-section" aria-labelledby="instrucciones-heading">
            <h2 id="instrucciones-heading">Instrucciones detectadas</h2>
            <ul>
                <?php foreach ($summary['instrucciones_detectadas'] as $instruction): ?>
                    <li><?= h($instruction) ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
<?php endif; ?>

<?php render_footer(); ?>
