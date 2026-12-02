<?php
require_once __DIR__ . '/../media.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

$query = '';
if (isset($_GET['q'])) {
    $query = (string) $_GET['q'];
}

if ($query === '') {
    echo '[]';
    exit;
}

if (strlen($query) > 200) {
    $query = substr($query, 0, 200);
}

$results = mediaSearch($query, 101);
echo json_encode($results, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
