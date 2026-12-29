<?php
// Rafraichit les listes media depuis YouTube (oEmbed) : titre, miniature et statut.
// Lance par media-refresh.php ou directement en CLI :
//   php public/src/php/media-refresh-youtube.php
//
// Options :
//   --force              ignore la duree de validite (24 h)
//   --dry-run            affiche ce qui serait fait, sans ecrire ni notifier
//   --limit=N            ne traite que N entrees par fichier
//   --concurrency=N      nombre de requetes simultanees (defaut 15, max 30)
//
// Webhook Discord (optionnel) : DISCORD_WEBHOOK_MEDIA dans le .env du site.
// Un message est envoye quand des doublons ou des codes 400 (videoID invalide)
// sont detectes. Le meme message n'est pas renvoye a chaque passage.

require_once __DIR__ . '/media-refresh-common.php';

mediaRefreshCliGuard();

$root = dirname(__DIR__, 3);
mediaRefreshLoadEnv($root);

set_time_limit(0);

$dataDir = $root . '/public/src/data';          // fichiers music.json, video.json
$notifyStatePath = sys_get_temp_dir() . '/altherneum-media-refresh-notified.sha1';
$ttl = 24 * 60 * 60;                            // une entree est revue apres 24 h

$options = mediaRefreshParseOptions($argv);
$force = $options['force'];
$dryRun = $options['dryRun'];
$limit = $options['limit'];
$concurrency = $options['concurrency'];

$lockHandle = mediaRefreshLock('youtube');

// Construit l'URL oEmbed selon qu'il s'agit d'une video ou d'une playlist.
function refreshBuildUrl($entry) {
    $videoID = '';
    if (isset($entry['videoID'])) {
        $videoID = (string) $entry['videoID'];
    }

    if (isset($entry['playlist']) && $entry['playlist'] === true) {
        return 'https://www.youtube.com/oembed?url=https://www.youtube.com/playlist?list=' . rawurlencode($videoID) . '&format=json';
    }

    return 'https://www.youtube.com/oembed?url=' . rawurlencode('https://youtube.com/watch?v=' . $videoID) . '&format=json';
}

// Vrai si l'entree doit etre verifiee : --force, ou pas de date, ou date > 24 h.
function refreshIsExpired($entry, $ttl, $force) {
    if ($force === true) {
        return true;
    }

    if (!isset($entry['checkedAt'])) {
        return true;
    }

    $checkedAt = strtotime((string) $entry['checkedAt']);
    if ($checkedAt === false) {
        return true;
    }

    return (time() - $checkedAt) >= $ttl;
}

// Applique la reponse YouTube a une entree.
// 200 : titre + miniature + pas de statut. 400/401/403/404 : statut.
// Toute autre reponse (reseau, 429, 5xx) laisse l'entree intacte.
function refreshApplyResponse(&$entry, $code, $body, $now) {
    if ($code === 200) {
        $data = json_decode($body, true);
        if (!is_array($data)) {
            return false;
        }

        $onlineTitle = '';
        if (isset($data['title'])) {
            $onlineTitle = trim((string) $data['title']);
        }

        if ($onlineTitle !== '') {
            $entry['title'] = $onlineTitle;         // titre YouTube, jamais "text"
        }

        if (isset($data['thumbnail_url']) && (string) $data['thumbnail_url'] !== '') {
            $entry['thumbnail'] = (string) $data['thumbnail_url'];
        }

        unset($entry['status']);                     // la video remarche
        $entry['checkedAt'] = $now;
        return true;
    }

    if ($code === 400) {
        // Identifiant invalide (faute de frappe, mauvaise longueur).
        // On le marque pour ne pas le retenter a chaque passage.
        $entry['status'] = 400;
        $entry['checkedAt'] = $now;
        return true;
    }

    if ($code === 401 || $code === 403 || $code === 404) {
        $entry['status'] = $code;
        $entry['checkedAt'] = $now;
        return true;
    }

    return false;
}

// Rafraichit un fichier (music.json ou video.json).
// $report est complete avec les doublons et les codes 400 rencontres.
function refreshFile($name, $path, $ttl, $force, $limit, $concurrency, $dryRun, &$report) {
    $content = file_get_contents($path);
    $entries = json_decode($content, true);
    if (!is_array($entries)) {
        fwrite(STDERR, $name . ' : JSON illisible' . PHP_EOL);
        return false;
    }

    // Migration : ancien champ "unavailable" -> "status".
    foreach ($entries as $index => $entry) {
        if (isset($entry['unavailable'])) {
            $entries[$index]['status'] = (int) $entry['unavailable'];
            unset($entries[$index]['unavailable']);
        }
    }

    // Les doublons se detectent sur la liste complete, pas seulement sur
    // les entrees expirees.
    mediaRefreshFindDuplicates($name, $entries, 'videoID', $report);

    // Selection des entrees a verifier (TTL + limite optionnelle).
    $targets = [];
    foreach ($entries as $index => $entry) {
        if (!isset($entry['videoID'])) {
            continue;                                // entree de test sans ID
        }
        if (refreshIsExpired($entry, $ttl, $force) === false) {
            continue;
        }
        $targets[] = $index;
        if ($limit > 0 && count($targets) >= $limit) {
            break;
        }
    }

    $stats = [
        'targets' => count($targets),
        'ok' => 0,
        'dead' => 0,
        'failed' => 0,
    ];

    if (count($targets) === 0) {
        echo $name . ' : rien a rafraichir.' . PHP_EOL;
        return true;
    }

    $now = date('c');
    $position = 0;
    $total = count($targets);
    $stop = false;

    // Traitement par paquets de $concurrency requetes.
    while ($position < $total && $stop === false) {
        $batch = array_slice($targets, $position, $concurrency);
        $position += count($batch);

        $multi = curl_multi_init();
        $handles = [];
        foreach ($batch as $key => $index) {
            $handle = curl_init(refreshBuildUrl($entries[$index]));
            curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($handle, CURLOPT_TIMEOUT, 15);
            curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, 5);
            curl_setopt($handle, CURLOPT_USERAGENT, 'Altherneum-media-refresh/1.0');
            curl_multi_add_handle($multi, $handle);
            $handles[$key] = $handle;
        }

        // Attend la fin de toutes les requetes du paquet.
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
            $index = $batch[$key];

            // 429 : YouTube demande de ralentir. On arrete ce fichier et on
            // reprendra au prochain passage (les entrees deja traitees sont gardees).
            if ($code === 429) {
                $stop = true;
                curl_multi_remove_handle($multi, $handle);
                curl_close($handle);
                continue;
            }

            // Code 400 : identifiant invalide, on le signale au webhook.
            if ($code === 400) {
                $videoID = '';
                if (isset($entries[$index]['videoID'])) {
                    $videoID = (string) $entries[$index]['videoID'];
                }
                $report['invalid'][] = $name . ' : ' . $videoID;
            }

            if (refreshApplyResponse($entries[$index], $code, $body, $now) === true) {
                if ($code === 200) {
                    $stats['ok']++;
                }
                else {
                    $stats['dead']++;
                }
            }
            else {
                $stats['failed']++;
            }

            curl_multi_remove_handle($multi, $handle);
            curl_close($handle);
        }
        curl_multi_close($multi);

        // Ecriture intermediaire tous les 500 environ, pour ne pas tout perdre
        // si le script est coupe au milieu d'une grosse liste.
        if ($dryRun === false && $position % 500 < $concurrency) {
            mediaRefreshWriteJson($path, $entries);
        }
    }

    if ($stop === true) {
        echo $name . ' : reponse 429 (limite YouTube), arret et reprise au prochain passage.' . PHP_EOL;
    }

    if ($dryRun === false) {
        if (mediaRefreshWriteJson($path, $entries) === false) {
            fwrite(STDERR, $name . ' : ecriture impossible' . PHP_EOL);
            return false;
        }
    }

    $dryRunLabel = '';
    if ($dryRun === true) {
        $dryRunLabel = ' (dry-run)';
    }

    echo $name . ' : ' . $stats['targets'] . ' a verifier, ' . $stats['ok'] . ' ok, '
        . $stats['dead'] . ' mortes, ' . $stats['failed'] . ' echecs'
        . $dryRunLabel . PHP_EOL;

    return true;
}

$report = [
    'duplicates' => [],
    'invalid' => [],
];

$ok = true;
foreach (['music', 'video'] as $name) {
    if (refreshFile($name, $dataDir . '/' . $name . '.json', $ttl, $force, $limit, $concurrency, $dryRun, $report) === false) {
        $ok = false;
    }
}

mediaRefreshNotify(
    'media-refresh',
    'media-refresh : anomalies',
    [
        ['name' => 'Doublons', 'lines' => $report['duplicates']],
        ['name' => 'Codes 400', 'lines' => $report['invalid']],
    ],
    $dryRun,
    $notifyStatePath
);

flock($lockHandle, LOCK_UN);
fclose($lockHandle);

if ($ok === true) {
    exit(0);
}
exit(1);
