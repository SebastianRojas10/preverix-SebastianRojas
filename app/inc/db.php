<?php
declare(strict_types=1);

function db(): PDO
{
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    $configPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config.php';
    if (!is_file($configPath)) {
        throw new RuntimeException('Falta app/config.php. Cópialo desde app/config.example.php.');
    }

    $config = require $configPath;
    if (!is_array($config) || !isset($config['db']) || !is_array($config['db'])) {
        throw new RuntimeException('La configuración de base de datos no tiene el formato esperado.');
    }

    $dbConfig = $config['db'];
    foreach (['host', 'port', 'database', 'username', 'password'] as $key) {
        if (!array_key_exists($key, $dbConfig)) {
            throw new RuntimeException('Falta una opción en la configuración de base de datos: ' . $key);
        }
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        (string) $dbConfig['host'],
        (int) $dbConfig['port'],
        (string) $dbConfig['database']
    );

    $connection = new PDO(
        $dsn,
        (string) $dbConfig['username'],
        (string) $dbConfig['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $connection;
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function render_header(string $title): void
{
    ?>
    <!doctype html>
    <html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= h($title) ?> | PREVERIX</title>
        <link rel="stylesheet" href="assets/estilos.css">
    </head>
    <body>
    <header class="site-header">
        <a class="brand" href="index.php">PREVERIX</a>
        <nav aria-label="Menú principal">
            <a href="ficha.php">Ficha de expediente</a>
            <a href="directorio.php">Directorio</a>
            <a href="extraer.php">Extraer afirmaciones</a>
            <a href="auditor.php">Auditor</a>
            <a href="mapa.php">Mapa</a>
            <a href="importar_plan.php">Importar plan</a>
            <a href="reporte.php">Reporte R01</a>
            <a href="informes.php">Informes</a>
        </nav>
    </header>
    <main class="container">
        <h1><?= h($title) ?></h1>
    <?php
}

function render_footer(): void
{
    ?>
    </main>
    </body>
    </html>
    <?php
}
