<?php
    $renderStartTime = microtime(true);
    require_once __DIR__ . '/src/php/page_output.php';
    pageOutputStart();
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($path !== '/' && file_exists(__DIR__ . $path)) {
        return false;
    }

    // Fichiers statiques manquants sous /src/ ou /uploads/ : .htaccess réécrit
    // tout vers index.php. Un asset absent (image de film, photo de profil, ...)
    // ne doit pas passer par la session, la base ni le rate limit, sinon le simple
    // chargement d'une page riche en images peut épuiser le quota et donner des 429.
    if (is_string($path) && (str_starts_with($path, '/src/') || str_starts_with($path, '/uploads/'))) {
        http_response_code(404);
        exit;
    }

    $sessionPath = "";
    if (is_string($path)) {
        $sessionPath = rtrim($path, '/');
    }

    // SameSite Lax UNIQUEMENT sur les routes du flow Discord : un cookie Strict
    // n'est pas envoyé au retour cross-site depuis Discord (top-level GET),
    // ce qui perdrait la session (state OAuth + loggedin). Strict partout ailleurs.
    $sessionSameSite = 'Strict';
    if ($sessionPath === '/discord/login' || $sessionPath === '/discord/callback' || $sessionPath === '/discord/register') {
        $sessionSameSite = 'Lax';
    }

    session_set_cookie_params([
        'httponly' => true,
        'secure'   => true,
        'samesite' => $sessionSameSite,
    ]);

    session_start();
    require_once $_SERVER['DOCUMENT_ROOT'] . '/src/php/logging.php';
    require_once $_SERVER['DOCUMENT_ROOT'] . '/src/php/loadEnv.php';
    require_once $_SERVER['DOCUMENT_ROOT'] . '/src/php/PDO.php';
    require_once $_SERVER['DOCUMENT_ROOT'] . '/src/php/rate_limiter.php';
    require_once $_SERVER['DOCUMENT_ROOT'] . '/src/php/view_counter.php';
    require_once $_SERVER['DOCUMENT_ROOT'] . '/src/php/discord_hook.php';

    $uri = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

    //remove any ending in ".html"
    //Google index pages like "/abc/abc2.html" which break as this script wont find the file
    if (substr($uri, -5) === '.html') {
        $uri = substr($uri, 0, -5);
    }

    // Sitemap dynamique (avant le rate limit pour rester accessible aux crawlers)
    if ($uri === 'sitemap.xml') {
        require $_SERVER['DOCUMENT_ROOT'] . '/src/php/sitemap.php';
        header('Content-Type: application/xml; charset=UTF-8');
        echo renderSitemap(
            $_SERVER['DOCUMENT_ROOT'] . '/src/pages',
            $_SERVER['DOCUMENT_ROOT'] . '/src/index/index.php'
        );
        exit;
    }

    // URI en minuscules (utilisee pour le routage API et les exclusions de rate limit)
    $lowerUri = strtolower($uri);

    // Global rate limit per IP (DDoS protection)
    // /api/data est exclu du quota global : cet endpoint de collecte est appele
    // plusieurs fois par visite (chargement, envoi periodique, clics) et ne doit
    // pas consommer le quota des pages, sinon les visites normales finissent en 429.
    // Il possede sa propre limite dediee dans src/php/api/data.php.
    // /api/search est aussi exclu : il est appele a chaque frappe dans la barre de
    // recherche et n'ecrit rien en base.
    if ($lowerUri !== 'api/data' && $lowerUri !== 'api/search') {
        $clientIp = getClientIdentifier();
        $maxAttempts = 40;
        if(!empty($_SESSION['username']) || !empty($_SESSION['discord_id'])){ // Determine max attempts based on user authentication (classic or Discord)
            $maxAttempts = 100;
        };
        checkRateLimitByIP($pdo, 'global', $maxAttempts, 1);
    }

    // Route API (case-insensitive, file-based routing)
    if (str_starts_with($lowerUri, 'api')) {
        $userId = null;
        if(isset($_SESSION['id'])){
            $userId = (int)$_SESSION['id'];
        }

        // La recherche est appelee tres souvent : on evite de polluer les logs
        // et le compteur de vues pour chaque frappe clavier.
        if ($lowerUri !== 'api/search') {
            logSecurityEvent('api_visit', ['url' => $uri]);
            trackViewAPI($pdo, $uri, $userId); //Increment SQL view counter
        }

        $route = ltrim(str_replace('api', '', $lowerUri), '/');
        if ($route === '') {
            $route = 'index';
        }

        // Try to load the corresponding API file
        $apiFile = $_SERVER['DOCUMENT_ROOT'] . '/src/php/api/' . $route . '.php';
        if (file_exists($apiFile)) {
            require $apiFile;

            exit;
        }

        // Fichier introuvable : 404
        http_response_code(404);
        echo 'Route API inconnue';
        exit;
    }

    if($uri === 'health'){
        logSecurityEvent('health-scan', ['url' => $uri]);
        $now = new DateTimeImmutable('now', new DateTimeZone('Europe/Paris'));
        echo $now->format('Y-m-d H:i:s');
        exit;
    }
    else if($uri === 'v1/models'){
        logSecurityEvent('model-scan', ['url' => $uri]);
        exit;
    }
    else if($uri === 'discord/callback'){
        // Callback OAuth Discord : intercepté tôt (hors template HTML, pas de tracking)
        require $_SERVER['DOCUMENT_ROOT'] . '/src/pages/discord/callback/index.php';
        exit;
    }

    echo '<!DOCTYPE html>' . PHP_EOL;
    echo '<html lang="fr">' . PHP_EOL;
    $isRealPage = true;
    if ($uri === '' || $uri === 'accueil') {
        $pageFile = $_SERVER['DOCUMENT_ROOT'] . '/src/index/index.php';
        include $_SERVER['DOCUMENT_ROOT'] . '/src/index/head.php';
    }
    else {
        $filePath = $_SERVER['DOCUMENT_ROOT'] . '/src/pages/' . str_replace('/', DIRECTORY_SEPARATOR, $uri) . '/index.php';
        if (file_exists($filePath)) {
            $pageFile = $filePath;
            include $_SERVER['DOCUMENT_ROOT'] . '/src/pages/' . str_replace('/', DIRECTORY_SEPARATOR, $uri) . '/head.php';
        }
        else {
            http_response_code(404);
            $isRealPage = false;
            $pageFile = $_SERVER['DOCUMENT_ROOT'] . '/src/pages/404/404.html';
        }
    }

    $userId = null;
        if(isset($_SESSION['id'])){
            $userId = (int)$_SESSION['id'];
        }
    trackView($pdo, $uri, $userId); //Increment SQL view counter

    $viewStats = getViewStats($pdo, $uri, $userId); //used later in the footer to display stats

    $visitContext = ['url' => $uri];
    if(!empty($_SESSION['username'])) {
        $visitContext['username'] = $_SESSION['username'];
    }
    if(!empty($_SESSION['discord_username'])) {
        $visitContext['discord_username'] = $_SESSION['discord_username'];
    }
    logSecurityEvent('visit', $visitContext);

    // Notifie le webhook Discord uniquement pour une vraie page HTML.
    // Les fichiers statiques manquants (images, CSS, JS, favicon...) sont
    // réécrits vers index.php et finissent en 404 : ils ne doivent pas
    // générer de notification.
    if ($isRealPage) {
        $discordVisit = [
            'page_url' => discordHookCurrentPageUrl(),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'referrer' => $_SERVER['HTTP_REFERER'] ?? '',
            'username' => $_SESSION['username'] ?? '',
            'discord_username' => $_SESSION['discord_username'] ?? '',
        ];
        discordHookNotify($discordVisit);
    }
?>

<body>
    <link rel="stylesheet" href="/src/css/font.css">
    <link rel="stylesheet" href="/src/css/style.css">
    <link rel="stylesheet" href="/src/css/scrollbar.css">
    <link rel="stylesheet" href="/src/css/theme.css">
    <link rel="stylesheet" href="/src/css/article.css">
    <script src="/src/js/theme.js"></script>
    <script src="/src/js/visitor.js"></script>
    <script src="/src/js/visitor-function.js"></script>
    <script src="/src/js/visitor-event.js"></script>

    <?php include $_SERVER['DOCUMENT_ROOT'] . '/src/includes/header/header.php'; ?>
    <?php
        // Envoie le header et la barre de recherche au navigateur avant le contenu.
        // Sur /admin/music et /admin/video (milliers de cartes), la recherche est
        // ainsi utilisable sans attendre la fin du rendu de l'article.
        pageOutputFlush();
    ?>

    <div id="content">
        <div id="content-left" style="display: none;">
        </div>

        <article id="contentArticle">
            <?php include $pageFile; ?>
        </article>

        <div id="content-right">
            <?php include $_SERVER['DOCUMENT_ROOT'] . '/src/includes/anchor.php'; ?>
        </div>
    </div>

<?php include $_SERVER['DOCUMENT_ROOT'] . '/src/includes/footer/footer.php'; ?>
</body>
</html>