<?php

// Router script for PHP's built-in web server, used by FileGetHtmlTest.

$port = getenv('SHD_TEST_PORT') ?: '8099';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

switch ($path) {
    case '/ok':
        echo '<html><body><b id="v">hello</b></body></html>';
        break;
    case '/redirect':
        header('Location: http://' . $_SERVER['HTTP_HOST'] . '/ok', true, 302);
        break;
    case '/redirect-relative':
        header('Location: /ok', true, 302);
        break;
    case '/dir/redirect':
        header('Location: target', true, 302);
        break;
    case '/dir/target':
        echo '<b id="v">hello</b>';
        break;
    case '/loop':
        header('Location: /loop', true, 302);
        break;
    case '/gzip':
        $body = '<html><body><b id="v">hello</b></body></html>';
        if (isset($_SERVER['HTTP_ACCEPT_ENCODING']) && strpos($_SERVER['HTTP_ACCEPT_ENCODING'], 'gzip') !== false) {
            header('Content-Encoding: gzip');
            $body = gzencode($body);
        }
        echo $body;
        break;
    case '/empty':
        break;
    case '/error':
        http_response_code(500);
        echo '<b>error</b>';
        break;
    default:
        http_response_code(404);
        echo '<b>not found</b>';
}
