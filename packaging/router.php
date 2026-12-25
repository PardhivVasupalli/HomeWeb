<?php

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if ($path === '/') {
    header('Location: /HomeWeb/');
    exit;
}

if (preg_match('~^/HomeWeb/(?:css|js|vendor)/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_.-]+\.(css|js|woff2?|png|svg)$~', $path, $match)) {
    $asset = __DIR__ . $path;
    $types = ['css' => 'text/css', 'js' => 'text/javascript', 'woff' => 'font/woff',
        'woff2' => 'font/woff2', 'png' => 'image/png', 'svg' => 'image/svg+xml'];
    if (is_file($asset)) {
        header('Content-Type: ' . $types[$match[1]]);
        readfile($asset);
        exit;
    }
}

$route = $path === '/HomeWeb/' ? 'index.php' : substr($path, strlen('/HomeWeb/'));
if (!str_starts_with($path, '/HomeWeb/') ||
    !preg_match('~^(?:(?:index|login|logout|share)|(?:pages|api)/[A-Za-z0-9_-]+)\.php$~', $route)) {
    http_response_code(404);
    exit('Page not found.');
}
$script = __DIR__ . '/HomeWeb/' . $route;
if (!is_file($script)) {
    http_response_code(404);
    exit('Page not found.');
}
$_SERVER['SCRIPT_FILENAME'] = $script;
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/HomeWeb/' . $route;
$_SERVER['DOCUMENT_ROOT'] = __DIR__;
define('HOMEWEB_STANDALONE', true);
chdir(dirname($script));
if (str_starts_with($route, 'api/')) {
    require $script;
    exit;
}
ob_start(function ($output) {
    if (str_contains($output, 'cdn.jsdelivr.net') || str_contains($output, 'fonts.googleapis.com')) {
    $output = str_replace([
        'https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css',
        'https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js',
        'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css'
    ], [
        '/HomeWeb/vendor/bootstrap/bootstrap.min.css',
        '/HomeWeb/vendor/bootstrap/bootstrap.bundle.min.js',
        '/HomeWeb/vendor/bootstrap-icons/bootstrap-icons.min.css'
    ], $output);
    $output = preg_replace('~<link[^>]+(?:fonts\.googleapis\.com|fonts\.gstatic\.com)[^>]*>~i', '', $output);
    }
    return $output;
});
require $script;
ob_end_flush();
