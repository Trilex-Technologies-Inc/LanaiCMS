<?php
if (!isset($cfg['slugs'])) return;
$seoPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$seoBase = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/module.php'), '/');
$seoSlug = null;
if (preg_match('~^'.preg_quote($seoBase, '~').'/page/([a-z0-9-]+)/?$~D', $seoPath ?? '', $matches)) {
    $seoSlug = $matches[1];
    try {
        $seoId = LanaiRoutes::resolve($db, $cfg, $seoSlug);
    } catch (InvalidArgumentException $error) {
        $seoId = 0;
    }
    if (!$seoId) {
        http_response_code(404);
        exit('Page not found.');
    }
    $_REQUEST['modname'] = $_GET['modname'] = 'content';
    $_REQUEST['mf'] = $_GET['mf'] = '';
    $_REQUEST['cid'] = $_GET['cid'] = $seoId;
} elseif (($_GET['modname'] ?? '') === 'content' && in_array($_GET['mf'] ?? '', ['', 'index'], true)) {
    $seoId = (int)($_GET['cid'] ?? 0);
    if (!isset($cfg['slugs'][$seoId]) || !LanaiRoutes::resolve($db, $cfg, $cfg['slugs'][$seoId])) return;
} else {
    return;
}
if (in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET','HEAD'], true)) {
    $destination = LanaiRoutes::redirect($cfg, $seoId, $seoSlug, $_GET);
    if ($destination !== null) {
        header('Location: '.$destination, true, 301);
        exit;
    }
}
