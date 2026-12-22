<?php
require_once __DIR__ . '/modules/privacy/module.php';
ob_start('lanai_privacy_output');
// Public module routes must not include nested administrator files.
foreach (array('modname', 'mf') as $routeKey) {
    $routeValue = $_REQUEST[$routeKey] ?? '';
    if (!is_string($routeValue) || ($routeValue !== '' && !preg_match('/^[a-zA-Z0-9_]+$/D', $routeValue))) {
        http_response_code(400);
        exit('Invalid module route.');
    }
}

if (($_REQUEST['modname'] ?? '') === 'member') { header('Cache-Control: no-store, private'); header('Referrer-Policy: no-referrer'); }

// Some legacy includes close their PHP tags and emit whitespace. Buffer that
// output so the HTML5 doctype in header.inc.php remains the first response data.
ob_start();
include_once('setconfig.inc.php');
$bootstrapOutput = ob_get_clean();
if (in_array($_REQUEST['modname'] ?? '', ['shop','seo'],true) && !lanai_package_enabled($_REQUEST['modname'])) {
    http_response_code(404);
    exit;
}
// setconfig.inc.php may emit the permission-warning script. Suppress it here so
// bootstrap output cannot precede the document doctype or pollute the error log.
if (isset($cfg['slugs'])) {
    require __DIR__.'/include/lanai/dispatch.php';
}
include_once('include/header.inc.php');

$theme = new Theme();
$smarty->assign("getLogoHeader", $theme->getLogoHeader());
$smarty->assign ("siteName", $cfg['title']);
$smarty->assign("logo", $obMeta->mtaLogo);
$smarty->assign("showSiteName", $obMeta->mtaShowSiteName);
$smarty->assign("getFooter", $theme->getFooter());
$smarty->assign("setBlockLeft", $theme->setBlock("l"));
$smarty->assign("setBlockRight", $theme->setBlock("r"));
$modname = isset($_REQUEST['modname']) && !is_array($_REQUEST['modname']) ? trim((string)$_REQUEST['modname']) : '';
$mf      = isset($_REQUEST['mf']) && !is_array($_REQUEST['mf']) ? trim((string)$_REQUEST['mf']) : '';

$smarty->assign("setModule", $theme->getModule($modname, $mf));

$smarty->assign("nameModule", $modname);
$smarty->assign("mf", $mf);

//$smarty->assign ("setBlockCenter", $theme->setBlock("c"));
$smarty->assign("setBlockTop", $theme->setBlock("t"));
$smarty->assign("setBlockBottom", $theme->setBlock("b"));
$smarty->display('module.tpl');

include_once('include/footer.inc.php');
?>
