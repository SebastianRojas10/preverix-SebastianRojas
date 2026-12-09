<?php
declare(strict_types=1);

function read_env_file(string $path): array
{
    if (!is_file($path) || !is_readable($path)) {
        throw new RuntimeException('No se pudo leer el archivo .env de la raíz del proyecto.');
    }

    $contents = file_get_contents($path);
    if ($contents === false) {
        throw new RuntimeException('No se pudo leer el archivo .env de la raíz del proyecto.');
    }

    $values = [];
    foreach (preg_split('/\R/', $contents) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (str_starts_with($line, 'export ')) {
            $line = substr($line, 7);
        }

        $separator = strpos($line, '=');
        if ($separator === false) {
            continue;
        }

        $name = trim(substr($line, 0, $separator));
        $value = trim(substr($line, $separator + 1));
        if (
            strlen($value) >= 2
            && $value[0] === $value[strlen($value) - 1]
            && ($value[0] === '"' || $value[0] === "'")
        ) {
            $value = substr($value, 1, -1);
        }
        $values[$name] = $value;
    }

    return $values;
}
