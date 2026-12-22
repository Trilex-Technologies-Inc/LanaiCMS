<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="<?= htmlspecialchars(lanai_language_locale($cfg['lang'] ?? 'english'), ENT_QUOTES, 'UTF-8') ?>">
<head>
<?php
$timer = new phpTimer();
$timer->start('main');

$modname = isset($_REQUEST['modname']) && !is_array($_REQUEST['modname']) ? trim((string)$_REQUEST['modname']) : null;


function safeMeta($field) {
    if (!isset($field)) return '';
    if (is_array($field)) {

        $flat = array();
        array_walk_recursive($field, function($val) use (&$flat) {
            $flat[] = (string)$val;
        });
        return implode(', ', $flat);
    }
    return (string)$field;
}
require_once __DIR__.'/../include/lanai/metadata.php';
$seoHome = basename($_SERVER['SCRIPT_NAME'] ?? '') === 'index.php';
$seoPage = null;
if (!$seoHome && $modname === 'content' && in_array($_REQUEST['mf'] ?? '', ['', 'index'], true)) {
    $seoId = (int)($_REQUEST['cid'] ?? 0);
    $seoPage = $db->GetRow("SELECT * FROM ".$cfg['tablepre']."content WHERE conId=? AND conActive='y'", [$seoId]) ?: [];
}
$seoMeta = LanaiMetadata::metadata($cfg, LanaiMetadata::decode($obMeta->mtaSeo ?? null),
    safeMeta($obMeta->mtaDescription), $seoHome, $seoPage);
$description = $seoMeta['description'];
$abstract     = safeMeta($obMeta->mtaAbstract);
$author       = safeMeta($obMeta->mtaAuthor);
$distribution = safeMeta($obMeta->mtaDistribution);
$keywords     = safeMeta($obMeta->mtaKeywords);

$favicon = !empty($obMeta->mtaFavicon)
    ? $obMeta->mtaFavicon
    : 'favicon.ico';

$logo = !empty($obMeta->mtaLogo)
    ? $obMeta->mtaLogo
    : '';


$sys_lanai->loadAjaxFunction($modname);
?>
    <meta http-equiv="Content-Type" content="text/html; charset=<?= _CHARSET; ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?= htmlspecialchars(rtrim($cfg['url'], '/') . '/', ENT_QUOTES, 'UTF-8'); ?>">
    <meta http-equiv="expires" content="0">
    <meta name="description" content="<?= htmlspecialchars($description, ENT_QUOTES) ?>" />
    <meta name="abstract" content="<?= htmlspecialchars($abstract, ENT_QUOTES) ?>" />
    <meta name="author" content="<?= htmlspecialchars($author, ENT_QUOTES) ?>" />
    <meta name="distribution" content="<?= htmlspecialchars($distribution, ENT_QUOTES) ?>" />
    <meta name="keywords" content="<?= htmlspecialchars($keywords, ENT_QUOTES) ?>" />
    <meta name="copyright" content="Copyright 2007 redline software">
    <meta name="generator" content="Lanai Core - Copyright 2006 Lanai Core Content Management Framework. All rights reserved." />
    <meta name="robots" content="<?= $seoMeta['index'] ? 'index,follow' : 'noindex,follow' ?>">

    <?php if ($seoMeta['canonical'] !== ''): ?>
    <link rel="canonical" href="<?= htmlspecialchars($seoMeta['canonical'], ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <?= LanaiMetadata::sharingTags($cfg, $seoMeta, lanai_language_locale($cfg['lang'] ?? 'english')) ?>
    <link rel="shortcut icon" href="<?= $favicon ?>">
    <link rel="alternate" type="application/rss+xml" title="<?= htmlspecialchars($cfg['title'], ENT_QUOTES); ?> - RSS Feed" href="<?= $cfg['url']; ?>/feed.php" />
    <link rel="alternate" type="application/atom+xml" title="<?= htmlspecialchars($cfg['title'], ENT_QUOTES); ?> - Atom" href="<?= $cfg['url']; ?>/feed.php?feed=ATOM"  />
    <title><?= htmlspecialchars($seoMeta['title'], ENT_QUOTES); ?></title>
    <link href="theme/<?= htmlspecialchars($cfg_theme, ENT_QUOTES); ?>/style/style.css" rel="stylesheet" type="text/css" />
    <?php if ($cfg_theme === 'bootstrap'): ?>
    <meta name="theme-color" content="#712cf9">
    <link rel="preload" href="assets/vendor/fonts/pxiEyp8kv8JHgFVrFJA.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="assets/vendor/bootstrap-icons/font/bootstrap-icons.css">
    <?php endif; ?>
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <link href="assets/vendor/fonts/poppins.css" rel="stylesheet">
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">

    <?php if ($cfg_theme === 'bootstrap'): ?>
    <?php if (!$seoHome): ?><link rel="stylesheet" href="theme/bootstrap/style/dhtml-horiz.css"><?php endif; ?>
    <link rel="stylesheet" href="assets/bootstrap-<?= $seoHome ? 'index' : 'module' ?>.css">
    <?php endif; ?>
    <?php
    $sys_lanai->loadAjaxCode($modname);
    include_once("include/mmscript/mm_script.js");
    ?>

    <?php if ($cfg_theme !== 'bootstrap' || !empty($cfg['public_calendar'])): ?>
    <link rel="stylesheet" type="text/css" media="all" href="include/jscalendar/calendar-brown.css" title="win2k-cold-1" />
    <script type="text/javascript" src="include/jscalendar/calendar.js"></script>
    <script type="text/javascript" src="include/jscalendar/lang/calendar-en.js"></script>
    <script type="text/javascript" src="include/jscalendar/calendar-setup.js"></script>
    <?php endif; ?>
    <?php if (lanai_package_enabled('seo') && ($_GET['lanaiVitals'] ?? '') === '1' && !empty($_SESSION['uid'])):
        require_once __DIR__.'/../administrator/access.php';
        $vitalsUser = $db->GetRow('SELECT userId,userActive,userPrivilege FROM '.$cfg['tablepre'].'user WHERE userId='.(int)$_SESSION['uid']);
        if (lanai_admin_allowed($vitalsUser)): ?>
    <script defer src="assets/vendor/web-vitals/web-vitals.iife.js"></script>
    <script defer src="assets/js/vitals.js"></script>
    <?php endif; endif; ?>
</head>
<body>
