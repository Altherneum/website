<?php
// Notification Discord des visites du site.
// - public/index.php : un message par chargement de page HTML.
// - src/php/api/data.php : un message par empreinte (source = page_load).
// Une seule URL : DISCORD_WEBHOOK_VISIT. Vide = notifications désactivées.
// Un échec d'envoi ne doit jamais bloquer la page : timeouts courts et erreurs ignorées.

// Retourne l'URL du webhook, ou une chaîne vide si désactivé.
function discordHookWebhookUrl(): string
{
    $webhookUrl = getenv('DISCORD_WEBHOOK_VISIT');
    if ($webhookUrl === false) {
        return '';
    }

    $webhookUrl = trim($webhookUrl);
    if ($webhookUrl === '' || $webhookUrl === 'CHANGE_ME') {
        return '';
    }

    return $webhookUrl;
}

function discordHookIsConfigured(): bool
{
    if (discordHookWebhookUrl() === '') {
        return false;
    }

    return true;
}

// Tronque une valeur sans casser un caractère UTF-8 (limites Discord).
function discordHookCut(string $value, int $maxLength): string
{
    if ($maxLength < 1) {
        return '';
    }

    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($value, 'UTF-8') <= $maxLength) {
            return $value;
        }
        return mb_substr($value, 0, $maxLength - 1, 'UTF-8') . '…';
    }

    if (strlen($value) <= $maxLength) {
        return $value;
    }
    return substr($value, 0, $maxLength - 3) . '...';
}

// Lit une valeur de visite en la normalisant en chaîne.
function discordHookValue(array $visit, string $key): string
{
    if (!isset($visit[$key])) {
        return '';
    }

    $value = $visit[$key];

    if (is_array($value)) {
        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE);
        if ($encoded === false) {
            return '';
        }
        return trim($encoded);
    }

    if (is_bool($value)) {
        if ($value === true) {
            return 'oui';
        }
        return 'non';
    }

    return trim((string) $value);
}

// Lit un champ numérique 0/1 et le rend en oui/non.
function discordHookYesNo(array $visit, string $key): string
{
    $value = discordHookValue($visit, $key);
    if ($value === '') {
        return '';
    }

    if ((int) $value === 0) {
        return 'non';
    }

    return 'oui';
}

// Ajoute un champ seulement s'il contient une valeur.
function discordHookAddField(array &$fields, string $name, string $value, bool $inline = true): void
{
    $value = trim($value);
    if ($value === '') {
        return;
    }

    $fields[] = [
        'name' => discordHookCut($name, 256),
        'value' => discordHookCut($value, 1024),
        'inline' => $inline,
    ];
}

// Construit la liste des champs Discord à partir des données de visite.
function discordHookBuildFields(array $visit): array
{
    $fields = [];

    $account = discordHookValue($visit, 'username');
    $discordAccount = discordHookValue($visit, 'discord_username');
    if ($discordAccount !== '') {
        if ($account !== '') {
            $account = $account . ' (' . $discordAccount . ')';
        } else {
            $account = $discordAccount;
        }
    }
    if ($account === '') {
        $account = 'Anonyme';
    }
    discordHookAddField($fields, 'Compte', $account);

    discordHookAddField($fields, 'IP', discordHookValue($visit, 'ip'));

    $fingerprint = discordHookValue($visit, 'fingerprint');
    if ($fingerprint !== '') {
        discordHookAddField($fields, 'Fingerprint', '`' . $fingerprint . '`', false);
    }

    discordHookAddField($fields, 'Navigateur', discordHookValue($visit, 'user_agent'), false);
    discordHookAddField($fields, 'Référent', discordHookValue($visit, 'referrer'), false);

    $platform = discordHookValue($visit, 'platform');
    $oscpu = discordHookValue($visit, 'oscpu');
    if ($oscpu !== '') {
        if ($platform !== '') {
            $platform = $platform . ' / ' . $oscpu;
        } else {
            $platform = $oscpu;
        }
    }
    discordHookAddField($fields, 'Plateforme', $platform);

    $language = discordHookValue($visit, 'language');
    $languages = discordHookValue($visit, 'languages');
    if ($languages !== '') {
        if ($language !== '') {
            $language = $language . ' / ' . $languages;
        } else {
            $language = $languages;
        }
    }
    discordHookAddField($fields, 'Langues', $language);

    $screen = discordHookValue($visit, 'screen_resolution');
    $colorDepth = discordHookValue($visit, 'color_depth');
    $pixelDepth = discordHookValue($visit, 'pixel_depth');
    if ($colorDepth !== '') {
        $screen = $screen . ' · ' . $colorDepth . ' bits';
    }
    if ($pixelDepth !== '') {
        $screen = $screen . ' · pixel ' . $pixelDepth . ' bits';
    }
    discordHookAddField($fields, 'Écran', $screen);

    $timeZone = discordHookValue($visit, 'time_zone');
    $timezoneOffset = discordHookValue($visit, 'timezone_offset');
    if ($timezoneOffset !== '') {
        $timeZone = $timeZone . ' (UTC ' . $timezoneOffset . ' min)';
    }
    discordHookAddField($fields, 'Fuseau horaire', $timeZone);

    $gpu = discordHookValue($visit, 'gpu');
    $gpuAdapter = discordHookValue($visit, 'gpu_adapter');
    if ($gpuAdapter !== '') {
        if ($gpu !== '') {
            $gpu = $gpu . ' / ' . $gpuAdapter;
        } else {
            $gpu = $gpuAdapter;
        }
    }
    discordHookAddField($fields, 'GPU', $gpu);

    $deviceMemory = discordHookValue($visit, 'device_memory');
    $hardwareConcurrency = discordHookValue($visit, 'hardware_concurrency');
    $hardware = '';
    if ($deviceMemory !== '') {
        $hardware = $deviceMemory . ' Go';
    }
    if ($hardwareConcurrency !== '') {
        if ($hardware !== '') {
            $hardware = $hardware . ' · ';
        }
        $hardware = $hardware . $hardwareConcurrency . ' cœurs';
    }
    discordHookAddField($fields, 'Matériel', $hardware);

    $connectionType = discordHookValue($visit, 'connection_effective_type');
    $connectionDownlink = discordHookValue($visit, 'connection_downlink');
    $connectionSaveData = discordHookValue($visit, 'connection_save_data');
    $connection = $connectionType;
    if ($connectionDownlink !== '') {
        $connection = $connection . ' · ' . $connectionDownlink . ' Mb/s';
    }
    if ($connectionSaveData !== '') {
        $connection = $connection . ' · data saver ' . $connectionSaveData;
    }
    discordHookAddField($fields, 'Connexion', $connection);

    $batteryLevel = discordHookValue($visit, 'battery_level');
    $batteryCharging = discordHookYesNo($visit, 'battery_charging');
    $battery = '';
    if ($batteryLevel !== '') {
        $battery = $batteryLevel . ' %';
    }
    if ($batteryCharging !== '') {
        if ($battery !== '') {
            $battery = $battery . ' · ';
        }
        $battery = $battery . 'en charge : ' . $batteryCharging;
    }
    discordHookAddField($fields, 'Batterie', $battery);

    $mobile = discordHookYesNo($visit, 'is_mobile');
    if ($mobile !== '') {
        discordHookAddField($fields, 'Mobile', $mobile);
    }

    $webdriver = discordHookValue($visit, 'webdriver');
    $headlessScore = discordHookValue($visit, 'headless_score');
    $bot = '';
    if ($webdriver !== '') {
        $bot = 'webdriver : ' . $webdriver;
    }
    if ($headlessScore !== '') {
        if ($bot !== '') {
            $bot = $bot . ' · ';
        }
        $bot = $bot . 'headless : ' . $headlessScore;
    }
    discordHookAddField($fields, 'Détection bot', $bot);

    $cookies = discordHookYesNo($visit, 'cookies_enabled');
    $doNotTrack = discordHookYesNo($visit, 'do_not_track');
    $privacy = '';
    if ($cookies !== '') {
        $privacy = 'cookies : ' . $cookies;
    }
    if ($doNotTrack !== '') {
        if ($privacy !== '') {
            $privacy = $privacy . ' · ';
        }
        $privacy = $privacy . 'Do Not Track : ' . $doNotTrack;
    }
    discordHookAddField($fields, 'Confidentialité', $privacy);

    $appName = discordHookValue($visit, 'app_name');
    $appVersion = discordHookValue($visit, 'app_version');
    $application = '';
    if ($appName !== '') {
        $application = $appName;
    }
    if ($appVersion !== '') {
        if ($application !== '') {
            $application = $application . ' ';
        }
        $application = $application . $appVersion;
    }
    discordHookAddField($fields, 'Application', $application);

    $source = discordHookValue($visit, 'source');
    discordHookAddField($fields, 'Source', $source);

    $pageLoadTime = discordHookValue($visit, 'page_load_time');
    if ($pageLoadTime !== '') {
        discordHookAddField($fields, 'Chargement', $pageLoadTime . ' ms');
    }

    $timeSpent = discordHookValue($visit, 'time_spent');
    if ($timeSpent !== '') {
        discordHookAddField($fields, 'Temps passé', $timeSpent . ' s');
    }

    $scrollPercentage = discordHookValue($visit, 'scroll_percentage');
    if ($scrollPercentage !== '') {
        discordHookAddField($fields, 'Scroll', $scrollPercentage . ' %');
    }

    // Discord limite un embed à 25 champs.
    return array_slice($fields, 0, 25);
}

// Envoie un payload a une URL de webhook donnee. Retourne true si Discord a accepte.
// Utilise par les visites (DISCORD_WEBHOOK_VISIT) et par media-refresh
// (DISCORD_WEBHOOK_MEDIA).
function discordHookSendPayloadTo(string $webhookUrl, array $payload): bool
{
    if (!function_exists('curl_init')) {
        return false;
    }

    $webhookUrl = trim($webhookUrl);
    if ($webhookUrl === '') {
        return false;
    }

    $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($jsonPayload === false) {
        return false;
    }

    $handle = curl_init($webhookUrl);
    curl_setopt_array($handle, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $jsonPayload,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT_MS => 1000,
        CURLOPT_TIMEOUT_MS => 2000,
        CURLOPT_USERAGENT => 'website-discord-hook/1.0',
        CURLOPT_FOLLOWLOCATION => false,
    ]);

    $response = curl_exec($handle);
    $httpCode = 0;
    if ($response !== false) {
        $httpCode = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
    }
    $curlError = curl_error($handle);
    // curl_close() est sans effet depuis PHP 8.0 et déprécié en 8.5 :
    // le handle est libéré automatiquement en fin de requête.

    if ($response !== false && $httpCode >= 200 && $httpCode < 300) {
        return true;
    }

    // Un webhook saturé (429) ou injoignable ne doit pas casser la visite.
    if (function_exists('logSecurityEvent')) {
        logSecurityEvent('discord_hook_failed', [
            'http_code' => $httpCode,
            'error' => $curlError,
        ]);
    }

    return false;
}

// Envoie le message de visite au webhook DISCORD_WEBHOOK_VISIT.
function discordHookSendPayload(array $payload): bool
{
    return discordHookSendPayloadTo(discordHookWebhookUrl(), $payload);
}

// Convertit une couleur RGB (0-255) en entier attendu par Discord.
// Discord veut un entier 24 bits ; on le calcule sans littéral hexadécimal.
function discordHookRgbColor(int $red, int $green, int $blue): int
{
    $red = max(0, min(255, $red));
    $green = max(0, min(255, $green));
    $blue = max(0, min(255, $blue));

    return ($red * 65536) + ($green * 256) + $blue;
}

// Construit et envoie la notification d'une visite.
// $kind : 'page' pour un chargement de page, 'fingerprint' pour /api/data.
function discordHookNotify(array $visit, string $kind = 'page'): bool
{
    if (!discordHookIsConfigured()) {
        return false;
    }

    $pageUrl = discordHookValue($visit, 'page_url');
    if ($pageUrl === '') {
        $pageUrl = discordHookValue($visit, 'path');
    }

    if ($kind === 'fingerprint') {
        $title = 'Empreinte visiteur';
        $color = discordHookRgbColor(0, 255, 255);
    } else {
        $title = 'Visite de page';
        $color = discordHookRgbColor(255, 255, 0);
    }

    if ($pageUrl !== '') {
        $title = $title . ' — ' . $pageUrl;
    }

    $embed = [
        'title' => discordHookCut($title, 256),
        'color' => $color,
        'timestamp' => date('c'),
        'fields' => discordHookBuildFields($visit),
        'footer' => [
            'text' => 'website · discord_hook',
        ],
    ];

    // Le champ url d'un embed doit être une URL absolue valide.
    if (filter_var($pageUrl, FILTER_VALIDATE_URL) !== false) {
        $embed['url'] = $pageUrl;
    }

    $payload = [
        'username' => 'Visiteur du site',
        'allowed_mentions' => [
            'parse' => [],
        ],
        'embeds' => [$embed],
    ];

    return discordHookSendPayload($payload);
}

// URL absolue de la page courante (utilisée par public/index.php).
function discordHookCurrentPageUrl(): string
{
    $scheme = 'http';
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        $scheme = 'https';
    }

    // Derrière Traefik, TLS est terminé en amont : le protocole réel est
    // transmis par X-Forwarded-Proto.
    if (isset($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $forwardedProto = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_PROTO']);
        $forwardedProto = strtolower(trim($forwardedProto[0]));
        if ($forwardedProto === 'https') {
            $scheme = 'https';
        }
    }

    $host = '';
    if (isset($_SERVER['HTTP_HOST'])) {
        $host = (string) $_SERVER['HTTP_HOST'];
    } elseif (isset($_SERVER['SERVER_NAME'])) {
        $host = (string) $_SERVER['SERVER_NAME'];
    }

    $requestUri = '/';
    if (isset($_SERVER['REQUEST_URI'])) {
        $requestUri = (string) $_SERVER['REQUEST_URI'];
    }

    return $scheme . '://' . $host . $requestUri;
}
