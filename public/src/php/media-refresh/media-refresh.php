<?php
// Rafraichit les listes media : lance les scripts YouTube, films et liens.
// A lancer en CLI uniquement, par cron :
//   0 * * * * cd /chemin/du/repo && php public/src/php/media-refresh/media-refresh.php
//
// Options communes transmises aux trois scripts :
//   --force              ignore la duree de validite ou force les images
//   --dry-run            affiche ce qui serait fait, sans ecrire ni notifier
//   --limit=N            ne traite que N entrees par fichier
//   --concurrency=N      nombre de requetes simultanees (max 30)

require_once __DIR__ . '/media-refresh-common.php';

mediaRefreshCliGuard();

$scripts = [
    'media-refresh-youtube.php',
    'media-refresh-movie.php',
    'media-refresh-links.php',
];

$arguments = array_slice($argv, 1);
$ok = true;

foreach ($scripts as $script) {
    $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/' . $script);
    foreach ($arguments as $argument) {
        $command .= ' ' . escapeshellarg($argument);
    }

    passthru($command, $exitCode);
    if ($exitCode !== 0) {
        $ok = false;
    }
}

if ($ok === true) {
    exit(0);
}
exit(1);
