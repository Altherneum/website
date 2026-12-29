<?php
// Fonctions communes aux scripts de rafraichissement media.

// Securite : ces scripts doivent uniquement etre lances en ligne de commande.
function mediaRefreshCliGuard() {
    if (PHP_SAPI !== 'cli') {
        http_response_code(403);
        exit('Ce script ne peut etre lance qu en ligne de commande.');
    }
}

// Charge le .env du site et l'utilitaire d'envoi de webhook Discord.
function mediaRefreshLoadEnv($root) {
    require_once dirname(__DIR__) . '/loadEnv.php';
    loadEnv($root . '/.env');
    require_once dirname(__DIR__) . '/discord_hook.php';
}

// Lit les options communes : --force, --dry-run, --limit=N, --concurrency=N.
function mediaRefreshParseOptions($argv) {
    $options = [
        'force' => false,
        'dryRun' => false,
        'limit' => 0,
        'concurrency' => 15,
    ];

    foreach ($argv as $argument) {
        if ($argument === '--force') {
            $options['force'] = true;
        }
        else if ($argument === '--dry-run') {
            $options['dryRun'] = true;
        }
        else if (strpos($argument, '--limit=') === 0) {
            $options['limit'] = (int) substr($argument, 8);
        }
        else if (strpos($argument, '--concurrency=') === 0) {
            $options['concurrency'] = (int) substr($argument, 14);
        }
    }

    if ($options['limit'] < 0) {
        $options['limit'] = 0;
    }

    if ($options['concurrency'] < 1) {
        $options['concurrency'] = 1;
    }
    else if ($options['concurrency'] > 30) {
        $options['concurrency'] = 30;
    }

    return $options;
}

// Verrou : empeche deux rafraichissements du meme type en meme temps.
// LOCK_NB = ne pas attendre, on abandonne tout de suite si un run est en cours.
function mediaRefreshLock($name) {
    $path = sys_get_temp_dir() . '/altherneum-media-refresh-' . $name . '.lock';
    $handle = fopen($path, 'c');
    if ($handle === false) {
        fwrite(STDERR, 'Impossible d ouvrir le verrou ' . $path . PHP_EOL);
        exit(1);
    }

    if (flock($handle, LOCK_EX | LOCK_NB) === false) {
        echo 'Un rafraichissement ' . $name . ' est deja en cours, abandon.' . PHP_EOL;
        exit(0);
    }

    return $handle;
}

// Ecriture atomique : fichier temporaire puis rename, pour ne jamais laisser
// un JSON a moitie ecrit si le script est interrompu.
function mediaRefreshWriteJson($path, $entries) {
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

// Detecte les identifiants presents plusieurs fois dans un fichier.
// Ajoute une ligne lisible par doublon dans $report['duplicates'].
// $normalizer : fonction optionnelle qui transforme l'identifiant avant comparaison.
function mediaRefreshFindDuplicates($name, $entries, $idField, &$report, $normalizer = null) {
    $counts = [];
    $categories = [];
    $displayValues = [];

    foreach ($entries as $entry) {
        if (!isset($entry[$idField])) {
            continue;
        }

        $identifier = trim((string) $entry[$idField]);
        if ($identifier === '') {
            continue;
        }

        $key = $identifier;
        if ($normalizer !== null) {
            $normalized = call_user_func($normalizer, $identifier);
            if ($normalized !== '') {
                $key = $normalized;
            }
        }

        if (!isset($counts[$key])) {
            $counts[$key] = 0;
            $categories[$key] = '';
            $displayValues[$key] = $identifier;
            if (isset($entry['category'])) {
                $categories[$key] = (string) $entry['category'];
            }
        }
        $counts[$key]++;
    }

    foreach ($counts as $key => $count) {
        if ($count < 2) {
            continue;
        }

        $line = $name . ' : ' . $displayValues[$key] . ' (x' . $count . ')';
        if ($categories[$key] !== '') {
            $line .= ' ' . $categories[$key];
        }
        $report['duplicates'][] = $line;
    }
}

// Envoie un message Discord si des anomalies ont ete trouvees.
// $fields : liste de champs ['name' => titre, 'lines' => lignes].
// Le meme jeu d'anomalies n'est notifie qu'une fois (fichier de signature).
function mediaRefreshNotify($username, $title, $fields, $dryRun, $statePath) {
    $activeFields = [];
    $signatureData = [];

    foreach ($fields as $field) {
        if (count($field['lines']) === 0) {
            continue;
        }
        $activeFields[] = $field;
        $signatureData[] = $field['lines'];
    }

    if (count($activeFields) === 0) {
        // Plus rien a signaler : on oublie l'ancienne signature.
        @unlink($statePath);
        return;
    }

    if ($dryRun === true) {
        $counts = [];
        foreach ($activeFields as $field) {
            $counts[] = count($field['lines']) . ' ' . strtolower($field['name']);
        }
        echo 'dry-run : webhook non envoye (' . implode(', ', $counts) . ').' . PHP_EOL;
        return;
    }

    // Meme signature = deja notifie, on evite le spam horaire.
    $signature = sha1(json_encode($signatureData));
    $lastSignature = @file_get_contents($statePath);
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
        return;
    }

    // Un embed Discord accepte au maximum 25 champs et 1024 caracteres par champ.
    $embedFields = [];
    foreach ($activeFields as $field) {
        $embedFields[] = [
            'name' => $field['name'] . ' (' . count($field['lines']) . ')',
            'value' => discordHookCut(implode("\n", $field['lines']), 1024),
            'inline' => false,
        ];
    }

    $payload = [
        'username' => $username,
        'allowed_mentions' => ['parse' => []],
        'embeds' => [[
            'title' => $title,
            'color' => discordHookRgbColor(255, 165, 0),   // orange
            'timestamp' => date('c'),
            'fields' => $embedFields,
            'footer' => ['text' => 'website · ' . $username],
        ]],
    ];

    if (discordHookSendPayloadTo($webhookUrl, $payload) === true) {
        @file_put_contents($statePath, $signature);
        echo 'webhook : anomalies envoyees.' . PHP_EOL;
    }
    else {
        echo 'webhook : envoi impossible.' . PHP_EOL;
    }
}
