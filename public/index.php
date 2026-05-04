<?php

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($uri === '/' || $uri === '/index.html') {
    echo file_get_contents(__DIR__ . '/index.html');
    exit;
}

if (strpos($uri, '/api/') === 0) {
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    require_once __DIR__ . '/../src/App.php';
    exit;
}

echo json_encode(['error' => 'Not found', 'uri' => $uri]);