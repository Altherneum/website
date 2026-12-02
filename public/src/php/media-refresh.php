<?php
// Rafraichit les listes media depuis YouTube (oEmbed) : titre, miniature et statut.
// A lancer en CLI uniquement, par cron :
//   0 * * * * cd /chemin/du/repo && php public/src/php/media-refresh.php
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

// Securite : ce fichier est dans public/, il ne doit jamais s'executer via le web.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Ce script ne peut etre lance qu en ligne de commande.');
}

// Charge le .env du site pour recuperer DISCORD_WEBHOOK_MEDIA.
// loadEnv.php ne charge rien tout seul en CLI : on lui donne le chemin.
require_once __DIR__ . '/loadEnv.php';
loadEnv(dirname(__DIR__, 3) . '/.env');

// Reutilise l'envoi de webhook deja utilise par les visites.
require_once __DIR__ . '/discord_hook.php';

set_time_limit(0);

$root = dirname(__DIR__, 3);                    // racine du depot
$dataDir = $root . '/public/src/data';          // fichiers music.json, video.json
$lockPath = sys_get_temp_dir() . '/altherneum-media-refresh.lock';
$notifyStatePath = sys_get_temp_dir() . '/altherneum-media-refresh-notified.sha1';
$ttl = 24 * 60 * 60;                            // une entree est revue apres 24 h
$concurrency = 15;                              // requetes YouTube en parallele
$force = false;
$dryRun = false;
$limit = 0;

// Lecture des options de la ligne de commande.
foreach ($argv as $argument) {
    if ($argument === '--force') {
        $force = true;
    }
    else if ($argument === '--dry-run') {
        $dryRun = true;
    }
    else if (strpos($argument, '--limit=') === 0) {
        $limit = (int) substr($argument, 8);
    }
    else if (strpos($argument, '--concurrency=') === 0) {
        $concurrency = (int) substr($argument, 14);
    }
}

// Bornes de securite : au moins 1 requete, au plus 30 pour ne pas saturer YouTube.
if ($concurrency < 1) {
    $concurrency = 1;
}
if ($concurrency > 30) {
    $concurrency = 30;
}

// Verrou : empeche deux rafraichissements simultanes (cron + lancement manuel).
// LOCK_NB = ne pas attendre, on abandonne tout de suite si un run est en cours.
$lockHandle = fopen($lockPath, 'c');
if ($lockHandle === false) {
    fwrite(STDERR, 'Impossible d ouvrir le verrou ' . $lockPath . PHP_EOL);
    exit(1);
}
if (flock($lockHandle, LOCK_EX | LOCK_NB) === false) {
    echo 'Un rafraichissement est deja en cours, abandon.' . PHP_EOL;
    exit(0);
}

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

// Ecriture atomique : fichier temporaire puis rename, pour ne jamais laisser
// un JSON a moitie ecrit si le script est interrompu.
function refreshWriteJson($path, $entries) {
    $json = json_encode($entries, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        return false;
    }

    $temporaryPath = $path . '.tmp.' . getmypid();
    if (file_put_contents($temporaryPath, $json . "\n") === false) {
        return false;
    }

    @chmod($temporaryPath, 0644);
    if (rename($temporaryPath, $path) === false) {
        @unlink($temporaryPath);
        return false;
    }

    return true;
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

// Detecte les videoID presents plusieurs fois dans un fichier.
// Ajoute une ligne lisible par doublon dans $report['duplicates'].
function refreshFindDuplicates($name, $entries, &$report) {
    $counts = [];
    $categories = [];

    foreach ($entries as $entry) {
        if (!isset($entry['videoID'])) {
            continue;
        }
        $videoID = (string) $entry['videoID'];
        if ($videoID === '') {
            continue;
        }

        if (!isset($counts[$videoID])) {
            $counts[$videoID] = 0;
            $categories[$videoID] = '';
            if (isset($entry['category'])) {
                $categories[$videoID] = (string) $entry['category'];
            }
        }
        $counts[$videoID]++;                        // +1 occurrence
    }

    foreach ($counts as $videoID => $count) {
        if ($count < 2) {
            continue;
        }

        $line = $name . ' : ' . $videoID . ' (x' . $count . ')';
        if ($categories[$videoID] !== '') {
            $line .= ' ' . $categories[$videoID];
        }
        $report['duplicates'][] = $line;
    }
}

// Envoie un message Discord si des anomalies ont ete trouvees.
// Le meme jeu d'anomalies n'est notifie qu'une fois (fichier de signature).
function refreshNotifyIssues($report, $dryRun, $notifyStatePath) {
    $duplicates = $report['duplicates'];
    $invalid = $report['invalid'];

    if (count($duplicates) === 0 && count($invalid) === 0) {
        // Plus rien a signaler : on oublie l'ancienne signature.
        @unlink($notifyStatePath);
        return;
    }

    if ($dryRun === true) {
        echo 'dry-run : webhook non envoye (' . count($duplicates) . ' doublons, ' . count($invalid) . ' codes 400).' . PHP_EOL;
        return;
    }

    // Meme signature = deja notifie, on evite le spam horaire.
    $signature = sha1(json_encode([$duplicates, $invalid]));
    $lastSignature = @file_get_contents($notifyStatePath);
    if ($lastSignature === $signature) {
        echo 'webhook : anomalies deja notifiees.' . PHP_EOL;
        return;
    }

    $webhookUrl = getenv('DISCORD_WEBHOOK_MEDIA');
    if ($webhookUrl === false) {
        return;
    }
    $webhookUrl = trim($webhookUrl);
    if ($webhookUrl === '' || $webhookUrl === 'CHANGE_ME') {
        return;                                      // notifications desactivees
    }

    // Un embed Discord accepte au maximum 25 champs et 1024 caracteres par champ.
    $fields = [];
    if (count($duplicates) > 0) {
        $fields[] = [
            'name' => 'Doublons (' . count($duplicates) . ')',
            'value' => discordHookCut(implode("\n", $duplicates), 1024),
            'inline' => false,
        ];
    }
    if (count($invalid) > 0) {
        $fields[] = [
            'name' => 'Codes 400 (' . count($invalid) . ')',
            'value' => discordHookCut(implode("\n", $invalid), 1024),
            'inline' => false,
        ];
    }

    $payload = [
        'username' => 'media-refresh',
        'allowed_mentions' => ['parse' => []],
        'embeds' => [[
            'title' => 'media-refresh : anomalies',
            'color' => discordHookRgbColor(255, 165, 0),   // orange
            'timestamp' => date('c'),
            'fields' => $fields,
            'footer' => ['text' => 'website · media-refresh'],
        ]],
    ];

    if (discordHookSendPayloadTo($webhookUrl, $payload) === true) {
        @file_put_contents($notifyStatePath, $signature);
        echo 'webhook : anomalies envoyees.' . PHP_EOL;
    }
    else {
        echo 'webhook : envoi impossible.' . PHP_EOL;
    }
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
    refreshFindDuplicates($name, $entries, $report);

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
            refreshWriteJson($path, $entries);
        }
    }

    if ($stop === true) {
        echo $name . ' : reponse 429 (limite YouTube), arret et reprise au prochain passage.' . PHP_EOL;
    }

    if ($dryRun === false) {
        if (refreshWriteJson($path, $entries) === false) {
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

refreshNotifyIssues($report, $dryRun, $notifyStatePath);

flock($lockHandle, LOCK_UN);
fclose($lockHandle);

if ($ok === true) {
    exit(0);
}
exit(1);
