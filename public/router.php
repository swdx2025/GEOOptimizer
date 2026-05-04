<?php

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($uri === '/' || $uri === '/index.html') {
    $html = file_get_contents(__DIR__ . '/index.html');
    header('Content-Type: text/html');
    echo $html;
    return;
}

require_once __DIR__ . '/../src/App.php';