<?php
// Verifie links.json : signale les URLs (href) en double via le webhook Discord
// (DISCORD_WEBHOOK_MEDIA).
//
// Lance par media-refresh.php ou directement en CLI :
//   php public/src/php/media-refresh/media-refresh-links.php
//
// Options :
//   --dry-run            affiche ce qui serait fait, sans notifier

require_once __DIR__ . '/media-refresh-common.php';

mediaRefreshCliGuard();

$root = dirname(__DIR__, 4);
mediaRefreshLoadEnv($root);

$dataDir = $root . '/public/src/data';
$notifyStatePath = sys_get_temp_dir() . '/altherneum-media-refresh-links-notified.sha1';

$options = mediaRefreshParseOptions($argv);
$dryRun = $options['dryRun'];

$lockHandle = mediaRefreshLock('links');

// Normalise une URL pour detecter les doublons fonctionnels :
// casse du domaine, slash final et ordre des parametres.
function linksRefreshNormalizeUrl($url) {
    $url = trim($url);
    if ($url === '') {
        return '';
    }

    $parts = parse_url($url);
    if ($parts === false) {
        return $url;
    }

    $scheme = '';
    if (isset($parts['scheme'])) {
        $scheme = strtolower($parts['scheme']);
    }

    $host = '';
    if (isset($parts['host'])) {
        $host = strtolower($parts['host']);
    }

    $path = '';
    if (isset($parts['path'])) {
        $path = rtrim($parts['path'], '/');
    }

    $query = '';
    if (isset($parts['query']) && $parts['query'] !== '') {
        $parameters = explode('&', $parts['query']);
        $cleanParameters = [];
        foreach ($parameters as $parameter) {
            if ($parameter !== '') {
                $cleanParameters[] = $parameter;
            }
        }
        sort($cleanParameters);
        $query = implode('&', $cleanParameters);
    }

    $normalized = '';
    if ($host !== '') {
        if ($scheme !== '') {
            $normalized .= $scheme . '://';
        }
        $normalized .= $host;
    }
    else if ($scheme !== '') {
        $normalized .= $scheme . ':';
    }

    $normalized .= $path;
    if ($query !== '') {
        $normalized .= '?' . $query;
    }
    if (isset($parts['fragment']) && $parts['fragment'] !== '') {
        $normalized .= '#' . $parts['fragment'];
    }

    if ($normalized === '') {
        return $url;
    }
    return $normalized;
}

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
mediaRefreshFindDuplicates('links', $data['links'], 'href', $report, 'linksRefreshNormalizeUrl');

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
