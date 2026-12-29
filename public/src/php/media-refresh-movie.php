<?php
// Verifie films.json (films, animes, series, to-watch) :
//   - signale les filmID en double via le webhook Discord (DISCORD_WEBHOOK_MEDIA)
//   - telecharge les affiches manquantes depuis l'API de suggestion IMDb
//     (https://v3.sg.media-imdb.com/suggestion/x/<FILM_IMDB_ID>.json)
//
// Lance par media-refresh.php ou directement en CLI :
//   php public/src/php/media-refresh-movie.php
//
// Options :
//   --force              retelecharge les affiches deja presentes
//   --dry-run            affiche ce qui serait fait, sans ecrire ni notifier
//   --limit=N            ne verifie que N affiches
//   --concurrency=N      nombre de requetes simultanees (defaut 15, max 30)

require_once __DIR__ . '/media-refresh-common.php';

mediaRefreshCliGuard();

$root = dirname(__DIR__, 3);
mediaRefreshLoadEnv($root);

set_time_limit(0);

$filmsPath = $root . '/public/src/data/films.json';
$imageDir = $root . '/public/src/assets/image/film';
$notifyStatePath = sys_get_temp_dir() . '/altherneum-media-refresh-movie-notified.sha1';

$options = mediaRefreshParseOptions($argv);
$force = $options['force'];
$dryRun = $options['dryRun'];
$limit = $options['limit'];
$concurrency = $options['concurrency'];

$lockHandle = mediaRefreshLock('movie');

// Construit l'URL de suggestion IMDb a partir de l'identifiant du film.
function movieRefreshSuggestionUrl($filmID) {
    return 'https://v3.sg.media-imdb.com/suggestion/x/' . rawurlencode($filmID) . '.json';
}

// Extrait l'URL de l'affiche correspondant exactement au filmID.
function movieRefreshParseImageUrl($filmID, $body) {
    $data = json_decode($body, true);
    if (!is_array($data)) {
        return '';
    }
    if (!isset($data['d']) || !is_array($data['d'])) {
        return '';
    }

    foreach ($data['d'] as $item) {
        if (!isset($item['id']) || (string) $item['id'] !== $filmID) {
            continue;
        }
        if (!isset($item['i']['imageUrl'])) {
            return '';
        }
        return trim((string) $item['i']['imageUrl']);
    }

    return '';
}

// Execute un lot de requetes GET en parallele.
// $requests : cle => URL. Retourne cle => ['code' => HTTP, 'body' => contenu].
function movieRefreshMultiFetch($requests, $concurrency, $timeout) {
    $responses = [];
    $keys = array_keys($requests);
    $total = count($keys);
    $position = 0;

    while ($position < $total) {
        $batchKeys = array_slice($keys, $position, $concurrency);
        $position += count($batchKeys);

        $multi = curl_multi_init();
        $handles = [];
        foreach ($batchKeys as $key) {
            $handle = curl_init($requests[$key]);
            curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($handle, CURLOPT_TIMEOUT, $timeout);
            curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, 5);
            curl_setopt($handle, CURLOPT_USERAGENT, 'Altherneum-media-refresh/1.0');
            curl_multi_add_handle($multi, $handle);
            $handles[$key] = $handle;
        }

        $running = null;
        do {
            $status = curl_multi_exec($multi, $running);
            if ($running > 0) {
                curl_multi_select($multi, 1.0);
            }
        } while ($running > 0 && $status === CURLM_OK);

        foreach ($handles as $key => $handle) {
            $code = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
            $body = curl_multi_getcontent($handle);
            if ($body === null) {
                $body = '';
            }
            $responses[$key] = [
                'code' => $code,
                'body' => $body,
            ];
            curl_multi_remove_handle($multi, $handle);
            curl_close($handle);
        }
        curl_multi_close($multi);
    }

    return $responses;
}

// Ecrit une image de facon atomique (fichier temporaire puis rename).
function movieRefreshWriteImage($path, $body) {
    $temporaryPath = $path . '.tmp.' . getmypid();
    if (file_put_contents($temporaryPath, $body) === false) {
        return false;
    }

    @chmod($temporaryPath, 0644);
    if (rename($temporaryPath, $path) === false) {
        @unlink($temporaryPath);
        return false;
    }

    return true;
}

$content = @file_get_contents($filmsPath);
$films = json_decode((string) $content, true);
if (!is_array($films)) {
    fwrite(STDERR, 'films : JSON illisible' . PHP_EOL);
    flock($lockHandle, LOCK_UN);
    fclose($lockHandle);
    exit(1);
}

$report = [
    'duplicates' => [],
];
mediaRefreshFindDuplicates('films', $films, 'filmID', $report);

// Liste les affiches a telecharger (une seule fois par filmID).
$seen = [];
$targets = [];
foreach ($films as $film) {
    if (!isset($film['filmID'])) {
        continue;
    }

    $filmID = trim((string) $film['filmID']);
    if ($filmID === '' || isset($seen[$filmID])) {
        continue;
    }
    $seen[$filmID] = true;

    if (preg_match('/^tt[0-9]+$/', $filmID) !== 1) {
        continue;
    }

    $imagePath = $imageDir . '/' . $filmID . '.jpg';
    if ($force === false && is_file($imagePath)) {
        continue;
    }

    $targets[] = $filmID;
    if ($limit > 0 && count($targets) >= $limit) {
        break;
    }
}

$stats = [
    'targets' => count($targets),
    'downloaded' => 0,
    'skipped' => 0,
    'failed' => 0,
];

if (count($targets) === 0) {
    echo 'films : aucune image a telecharger.' . PHP_EOL;
}
else {
    // Etape 1 : recupere les URLs d'affiches depuis l'API de suggestion IMDb.
    $requests = [];
    foreach ($targets as $filmID) {
        $requests[$filmID] = movieRefreshSuggestionUrl($filmID);
    }
    $suggestions = movieRefreshMultiFetch($requests, $concurrency, 10);

    $imageRequests = [];
    foreach ($targets as $filmID) {
        if (!isset($suggestions[$filmID]) || $suggestions[$filmID]['code'] !== 200) {
            $stats['failed']++;
            continue;
        }
        $imageUrl = movieRefreshParseImageUrl($filmID, $suggestions[$filmID]['body']);
        if ($imageUrl === '') {
            $stats['skipped']++;
            continue;
        }
        $imageRequests[$filmID] = $imageUrl;
    }

    if ($dryRun === true) {
        echo 'films : ' . $stats['targets'] . ' images a verifier, '
            . count($imageRequests) . ' a telecharger, '
            . $stats['skipped'] . ' sans image, '
            . $stats['failed'] . ' echecs (dry-run)' . PHP_EOL;
    }
    else {
        if (!is_dir($imageDir)) {
            mkdir($imageDir, 0755, true);
        }

        // Etape 2 : telecharge les affiches par paquets.
        $imageResponses = movieRefreshMultiFetch($imageRequests, $concurrency, 20);
        foreach ($imageRequests as $filmID => $imageUrl) {
            if (!isset($imageResponses[$filmID])) {
                $stats['failed']++;
                continue;
            }
            $response = $imageResponses[$filmID];
            if ($response['code'] !== 200 || $response['body'] === '') {
                $stats['failed']++;
                continue;
            }

            $imagePath = $imageDir . '/' . $filmID . '.jpg';
            if (movieRefreshWriteImage($imagePath, $response['body']) === false) {
                $stats['failed']++;
                continue;
            }
            $stats['downloaded']++;
        }

        echo 'films : ' . $stats['targets'] . ' images verifiees, '
            . $stats['downloaded'] . ' telechargees, '
            . $stats['skipped'] . ' sans image, '
            . $stats['failed'] . ' echecs' . PHP_EOL;
    }
}

mediaRefreshNotify(
    'media-refresh-movie',
    'media-refresh-movie : anomalies',
    [
        ['name' => 'Doublons', 'lines' => $report['duplicates']],
    ],
    $dryRun,
    $notifyStatePath
);

flock($lockHandle, LOCK_UN);
fclose($lockHandle);

exit(0);
