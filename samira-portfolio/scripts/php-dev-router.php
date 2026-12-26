<?php
// Local preview of the PHP edition (npm run serve:host). Mimics the package's .htaccess rules
// on PHP's built-in web server, which ignores .htaccess. Not part of the upload package.
$root = $_SERVER['DOCUMENT_ROOT'];
$path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (preg_match('#^/(data|seed|inc)(/|$)|^/admin/_private(/|$)|^/admin/lib\.php$|\.md$|/\.#', $path)) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}
if (preg_match('#^/admin(/|/index\.php)?$#', $path)) {
    if ($path === '/admin') {
        header('Location: /admin/');
        return true;
    }
    $_SERVER['SCRIPT_NAME'] = '/admin/index.php';
    chdir($root . '/admin');
    require $root . '/admin/index.php';
    return true;
}
if ($path !== '/' && is_file($root . $path)) {
    return false; // static file
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $root . '/index.php';
return true;
