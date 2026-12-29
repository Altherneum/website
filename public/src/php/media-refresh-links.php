<?php
// Verifie links.json : signale les URLs (href) en double via le webhook Discord
// (DISCORD_WEBHOOK_MEDIA).
//
// Lance par media-refresh.php ou directement en CLI :
//   php public/src/php/media-refresh-links.php
//
// Options :
//   --dry-run            affiche ce qui serait fait, sans notifier

require_once __DIR__ . '/media-refresh-common.php';

mediaRefreshCliGuard();

$root = dirname(__DIR__, 3);
mediaRefreshLoadEnv($root);

$dataDir = $root . '/public/src/data';
$notifyStatePath = sys_get_temp_dir() . '/altherneum-media-refresh-links-notified.sha1';

$options = mediaRefreshParseOptions($argv);
$dryRun = $options['dryRun'];

$lockHandle = mediaRefreshLock('links');

$content = @file_get_contents($dataDir . '/links.json');
$data = json_decode((string) $content, true);
if (!is_array($data) || !isset($data['links']) || !is_array($data['links'])) {
    fwrite(STDERR, 'links : JSON illisible' . PHP_EOL);
    flock($lockHandle, LOCK_UN);
    fclose($lockHandle);
    exit(1);
}

$report = [
    'duplicates' => [],
];
mediaRefreshFindDuplicates('links', $data['links'], 'href', $report);

echo 'links : ' . count($report['duplicates']) . ' doublon(s).' . PHP_EOL;

mediaRefreshNotify(
    'media-refresh-links',
    'media-refresh-links : anomalies',
    [
        ['name' => 'Doublons', 'lines' => $report['duplicates']],
    ],
    $dryRun,
    $notifyStatePath
);

flock($lockHandle, LOCK_UN);
fclose($lockHandle);

exit(0);
