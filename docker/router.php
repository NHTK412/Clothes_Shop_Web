<?php

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$publicFile = __DIR__.'/../public'.$uri;

if ($uri !== '/' && is_file($publicFile)) {
    return false;
}

require_once __DIR__.'/../public/index.php';
