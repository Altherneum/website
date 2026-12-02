<?php
// Charge un fichier .env dans l'environnement du processus.
function loadEnv($path) {
    if (!file_exists($path)) {
        // En CLI (cron), on reste silencieux : pas de HTML dans les logs.
        if (PHP_SAPI !== 'cli') {
            echo "<p>.env file not found</p>";
        }
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Skip comments and empty lines
        if (trim($line) === '' || strpos(trim($line), '#') === 0) {
            continue;
        }

        // Split on first '=' only
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);

            // Remove surrounding quotes if present
            if ((substr($value, 0, 1) === '"' && substr($value, -1) === '"') ||
                (substr($value, 0, 1) === "'" && substr($value, -1) === "'")) {
                $value = substr($value, 1, -1);
            }

            // Set in environment
            putenv("$name=$value");
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}

// Le site charge son .env automatiquement a l'inclusion.
// En CLI, l'appelant fournit le chemin (voir media-refresh.php).
if (isset($_SERVER['DOCUMENT_ROOT']) && $_SERVER['DOCUMENT_ROOT'] !== '') {
    loadEnv($_SERVER['DOCUMENT_ROOT'] . '/../.env');
}